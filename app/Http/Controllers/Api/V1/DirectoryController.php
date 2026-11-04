<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EstablishmentResource;
use App\Models\ArtistProfile;
use App\Models\Artwork;
use App\Models\ProviderCategory;
use App\Support\HomeSectorShowcase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Annuaire de l'application : les 7 secteurs (catégories racine de l'annuaire) et leurs établissements, dans
 * l'ordre et avec les données des pages de liste du site (HomeSectorShowcase). Le secteur « Art & Créations »
 * liste les artistes (profils des prestataires actifs).
 */
class DirectoryController extends Controller
{
    public const ART = 'art-creations';

    /** Pictogramme de chaque secteur (nom stable, l'application choisit l'icône). */
    private const ICONS = [
        'hotels' => 'stay', 'restaurants' => 'food', 'sites-touristiques' => 'site', 'agences-voyages' => 'agency',
        'loisirs-culture' => 'leisure', 'transports' => 'transport', self::ART => 'art',
    ];

    /** GET /api/v1/sectors — les secteurs, avec leur nombre d'établissements. */
    public function sectors(): JsonResponse
    {
        $en = app()->getLocale() === 'en';
        $sectors = ProviderCategory::where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->get()
            ->filter(fn (ProviderCategory $c) => $this->listing($c->slug) !== null)
            ->map(fn (ProviderCategory $c) => [
                'slug' => $c->slug,
                'name' => $en && $c->name_en ? $c->name_en : $c->name_fr,
                'icon' => self::ICONS[$c->slug] ?? 'directory',
                'count' => $this->listing($c->slug)->count(),
            ])
            ->values();

        return response()->json(['data' => $sectors]);
    }

    /** GET /api/v1/sectors/{slug}/establishments?page=&per_page= — établissements du secteur, page par page. */
    public function establishments(Request $request, string $slug): AnonymousResourceCollection
    {
        $data = $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50'], 'page' => ['nullable', 'integer', 'min:1']]);
        $active = ProviderCategory::where('is_active', true)->whereNull('parent_id')->where('slug', $slug)->exists();
        $query = $active ? $this->listing($slug) : null;
        abort_if($query === null, 404);

        return EstablishmentResource::collection($query->paginate($data['per_page'] ?? 20)->withQueryString())
            ->additional(['sector' => $slug]);
    }

    /** Requête de la liste d'un secteur, ou null si le secteur n'a pas de liste dans l'application. */
    private function listing(string $slug): ?Builder
    {
        if ($slug === self::ART) {
            return ArtistProfile::query()
                ->select('artist_profiles.*')
                ->whereHas('provider', fn ($q) => $q->where('status', 'active'))
                ->with('provider')
                ->addSelect(['works_count' => Artwork::selectRaw('count(*)')
                    ->whereColumn('artworks.provider_id', 'artist_profiles.provider_id')
                    ->whereIn('status', [Artwork::STATUS_PUBLISHED, Artwork::STATUS_SOLD])])
                ->orderByDesc('works_count')
                ->orderBy('id');
        }

        return HomeSectorShowcase::query($slug);
    }
}
