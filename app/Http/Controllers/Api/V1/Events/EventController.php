<?php

namespace App\Http\Controllers\Api\V1\Events;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EventDetailResource;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Événements publiés : mêmes règles que la page /evenements du site (filtres du modèle Event). */
class EventController extends Controller
{
    /**
     * GET /api/v1/events?periode=upcoming|past|all&categorie=slug&ville=Abidjan&q=texte&du=2026-12-01&au=2026-12-31&per_page=20&page=1
     * du / au : événements qui ont lieu, au moins en partie, entre ces deux jours (« ce week-end »…).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'periode' => ['nullable', 'in:upcoming,past,all'],
            'categorie' => ['nullable', 'string', 'max:120'],
            'ville' => ['nullable', 'string', 'max:150'],
            'q' => ['nullable', 'string', 'max:100'],
            'du' => ['nullable', 'date_format:Y-m-d'],
            'au' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:du'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Event::query()
            ->with('category')
            ->where('status', 'published')
            ->forPeriod($filters['periode'] ?? 'upcoming');

        if (! empty($filters['q'])) {
            $query->search($filters['q']);
        }
        if (! empty($filters['categorie'])) {
            $query->whereIn('category_id', EventCategory::where('slug', $filters['categorie'])->select('id'));
        }
        if (! empty($filters['ville'])) {
            $query->where('city', $filters['ville']);
        }
        if (! empty($filters['du']) || ! empty($filters['au'])) {
            $query->overlapping(
                ! empty($filters['du']) ? Carbon::parse($filters['du']) : null,
                ! empty($filters['au']) ? Carbon::parse($filters['au']) : null,
            );
        }

        return EventResource::collection($query->paginate($filters['per_page'] ?? 20)->withQueryString());
    }

    /**
     * GET /api/v1/event-cities?periode=upcoming|past|all — villes des événements publiés de la période, avec leur
     * nombre (filtre « Ville » de la liste, comme la page /evenements du site).
     */
    public function cities(Request $request): JsonResponse
    {
        $v = $request->validate(['periode' => ['nullable', 'in:upcoming,past,all']]);
        $period = $v['periode'] ?? 'upcoming';
        $cities = Event::query()->where('status', 'published')->whereNotNull('city')->where('city', '!=', '')
            ->when($period === 'upcoming', fn ($q) => $q->notFinished())
            ->when($period === 'past', fn ($q) => $q->finished())
            ->selectRaw('city as name, count(*) as count')->groupBy('city')->orderBy('city')->get()
            ->map(fn ($r) => ['name' => $r->name, 'count' => (int) $r->count]);

        return response()->json(['data' => $cities]);
    }

    /**
     * GET /api/v1/events/{slug} — fiche d'un événement publié, et aussi d'un événement annulé ou archivé (un lien
     * partagé ou un favori montre alors « Annulé » / « Terminé » au lieu d'une page introuvable). Brouillon : 404.
     */
    public function show(string $slug): EventDetailResource
    {
        $event = Event::query()
            ->with(['category', 'provider', 'media'])
            ->where('slug', $slug)
            ->whereIn('status', ['published', 'cancelled', 'past'])
            ->firstOrFail();

        return EventDetailResource::make($event);
    }
}
