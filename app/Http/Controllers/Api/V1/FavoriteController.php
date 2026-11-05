<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\VisitorFavoriteController;
use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\ArtistProfile;
use App\Models\Article;
use App\Models\Event;
use App\Models\Provider;
use App\Models\VisitorFavorite;
use App\Support\HomeSectorShowcase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Favoris du membre depuis l'application : établissements (prestataires), articles et événements — les mêmes favoris
 * que le cœur des cartes et « Mes favoris » du site (VisitorFavorite).
 */
class FavoriteController extends Controller
{
    use FormatsValues;

    /** GET /api/v1/favorites/ids — clés des favoris par type, pour afficher les cœurs sans charger toute la liste. */
    public function ids(Request $request): JsonResponse
    {
        $all = VisitorFavorite::where('user_id', $request->user()->id)->get(['favoritable_type', 'favoritable_id']);
        $ids = fn (string $class) => $all->where('favoritable_type', $class)->pluck('favoritable_id')->map(fn ($id) => (int) $id)->values()->all();

        return response()->json(['data' => [
            'provider' => $ids(Provider::class),
            'article' => $ids(Article::class),
            'event' => $ids(Event::class),
        ]]);
    }

    /**
     * GET /api/v1/favorites?type= — favoris du membre, les plus récents d'abord, avec de quoi les afficher et les
     * ouvrir (chemin dans l'application, page du site). Un contenu retiré du site entre-temps n'est pas listé.
     */
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate(['type' => ['nullable', 'in:provider,article,event']]);
        $favorites = VisitorFavorite::where('user_id', $request->user()->id)
            ->when($v['type'] ?? null, fn ($q, $t) => $q->where('favoritable_type', VisitorFavoriteController::modelFor($t)))
            ->with('favoritable')->latest()->latest('id')->get();

        $items = $favorites->map(fn (VisitorFavorite $f) => $this->item($f))->filter()->values();

        return response()->json(['data' => $items]);
    }

    /** POST /api/v1/favorites {type, id} — ajoute aux favoris (sans effet s'il y est déjà). */
    public function store(Request $request): JsonResponse
    {
        [$class, $id] = $this->target($request);
        VisitorFavorite::firstOrCreate(['user_id' => $request->user()->id, 'favoritable_type' => $class, 'favoritable_id' => $id]);

        return response()->json(['favorited' => true, 'message' => __('Ajouté à vos favoris.')], 201);
    }

    /** DELETE /api/v1/favorites/{type}/{id} — retire des favoris (sans effet s'il n'y est pas). */
    public function destroy(Request $request, string $type, int $id): JsonResponse
    {
        abort_unless(in_array($type, ['provider', 'article', 'event'], true), 404);
        VisitorFavorite::where('user_id', $request->user()->id)->where('favoritable_type', VisitorFavoriteController::modelFor($type))->where('favoritable_id', $id)->delete();

        return response()->json(['favorited' => false, 'message' => __('Retiré de vos favoris.')]);
    }

    /** Type et identifiant validés d'un contenu qui existe (mêmes types que le cœur du site). */
    private function target(Request $request): array
    {
        $v = $request->validate(['type' => ['required', 'in:provider,article,event'], 'id' => ['required', 'integer']]);
        $class = VisitorFavoriteController::modelFor($v['type']);
        abort_unless($class::whereKey($v['id'])->exists(), 422, __('Contenu introuvable.'));

        return [$class, (int) $v['id']];
    }

    /** Favori affichable : titre, sous-titre, image, lien ; null si le contenu n'est plus publié. */
    private function item(VisitorFavorite $f): ?array
    {
        $m = $f->favoritable;
        $base = ['type' => null, 'id' => (int) $f->favoritable_id, 'created_at' => $this->isoDate($f->created_at)];

        if ($m instanceof Event) {
            if ($m->status !== 'published') {
                return null;
            }
            $web = route('events.show', $m->slug);

            return ['type' => 'event'] + $base + [
                'title' => $m->localized('title'),
                'subtitle' => $m->starts_at?->translatedFormat('j F Y'),
                'image' => $this->absoluteUrl($m->cover_url),
                'path' => parse_url($web, PHP_URL_PATH),
                'web_url' => $web,
            ];
        }
        if ($m instanceof Article) {
            if ($m->status !== 'published') {
                return null;
            }
            $web = route('articles.show', $m->slug_fr);

            return ['type' => 'article'] + $base + [
                'title' => $m->localized('title'),
                'subtitle' => $m->reading_time ? __(':n min de lecture', ['n' => $m->reading_time]) : null,
                'image' => $this->absoluteUrl($m->cover_url),
                'path' => parse_url($web, PHP_URL_PATH),
                'web_url' => $web,
            ];
        }
        if ($m instanceof Provider) {
            if ($m->status !== 'active') {
                return null;
            }
            // Établissement du prestataire : celui que montrent l'annuaire et ses pages (fiche ; artiste : sa page).
            foreach (HomeSectorShowcase::sectorSlugs() as $sector) {
                $e = HomeSectorShowcase::query($sector)->where('provider_id', $m->id)->first();
                if ($e) {
                    $web = HomeSectorShowcase::showUrl($e, $sector);

                    return ['type' => 'provider'] + $base + [
                        'title' => $e->name,
                        'subtitle' => trim(($e->city?->name ?? '')) ?: null,
                        'image' => $this->absoluteUrl(HomeSectorShowcase::photos($e)[0] ?? $e->thumbnail),
                        'path' => parse_url($web, PHP_URL_PATH),
                        'web_url' => $web,
                    ];
                }
            }
            $artist = ArtistProfile::where('provider_id', $m->id)->first();
            $web = $artist ? route('artist.show', $artist->slug) : route('providers.show', $m->slug);

            return ['type' => 'provider'] + $base + [
                'title' => $artist?->display_name ?: $m->name,
                'subtitle' => $artist?->city ?: null,
                'image' => $this->absoluteUrl($artist?->photo ?: $m->logo_url),
                'path' => parse_url($web, PHP_URL_PATH),
                'web_url' => $web,
            ];
        }

        return null;
    }
}
