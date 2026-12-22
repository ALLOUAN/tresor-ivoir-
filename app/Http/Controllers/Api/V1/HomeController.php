<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesOptionalUser;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ArticleResource;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Article;
use App\Models\Event;
use App\Models\ProviderCategory;
use App\Support\HomeSectorShowcase;
use App\Services\Ai\Recommendations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * GET /api/v1/home — écran d'accueil de l'application en un seul appel (réseaux mobiles lents) :
 * - featured : « À la une », mêmes règles que l'accueil du site (positions 1 à 5 choisies par la rédaction,
 *   complétées par les derniers articles publiés) ;
 * - for_you : sélection « Pour vous » du moteur de recommandation (jeton facultatif) ;
 * - upcoming_events : prochains événements à venir ou en cours ;
 * - sector_offers : vitrine « Annuaire » de l'accueil du site, 4 offres par secteur (chambres, plats,
 *   activités, circuits, trajets), une par établissement d'abord.
 */
class HomeController extends Controller
{
    use ResolvesOptionalUser;

    private const FEATURED = 5;

    public function __invoke(Request $request, Recommendations $reco): JsonResponse
    {
        $request = $this->withOptionalUser($request);

        return response()->json(['data' => [
            'featured' => ArticleResource::collection($this->featured())->resolve($request),
            'for_you' => RecommendationController::payload($reco, $request, 8),
            'upcoming_events' => EventResource::collection(
                Event::query()->with('category')->where('status', 'published')->notFinished()->orderBy('starts_at')->limit(6)->get()
            )->resolve($request),
            'sector_offers' => $this->sectorOffers(),
        ]]);
    }

    /** Mêmes secteurs et mêmes offres que les onglets de la section Annuaire de l'accueil du site. */
    private function sectorOffers(): array
    {
        $roots = HomeSectorShowcase::homeRoots();
        $showcase = HomeSectorShowcase::buildOffers($roots);
        $en = app()->getLocale() === 'en';

        return $roots->filter(fn (ProviderCategory $c) => isset($showcase[$c->slug]))
            ->map(fn (ProviderCategory $c) => [
                'slug' => $c->slug,
                'name' => $en && $c->name_en ? $c->name_en : $c->name_fr,
                'icon' => DirectoryController::ICONS[$c->slug] ?? 'directory',
                'web_url' => $showcase[$c->slug]['index_url'],
                'items' => $showcase[$c->slug]['items']->map(fn (array $o) => [
                    'name' => $o['name'],
                    'badge' => $o['badge'],
                    'description' => $o['description'],
                    'location' => $o['location'] !== '' ? $o['location'] : null,
                    'image' => $o['image'] ?: null,
                    'price' => $o['price'],
                    'price_unit' => ($o['price_unit'] ?? '') !== '' ? $o['price_unit'] : null,
                    'cta' => $o['cta'],
                    'rating' => $o['rating'],
                    'reviews' => $o['reviews'],
                    'verified' => $o['verified'],
                    'web_url' => $o['url'],
                ])->values()->all(),
            ])->values()->all();
    }

    private function featured()
    {
        if (! Schema::hasTable('articles')) {
            return collect();
        }

        $published = fn () => Article::query()->with('category')->where('status', 'published')->where('published_at', '<=', now());
        $editorial = $published()->where('is_featured', true)->whereNotNull('featured_position')
            ->orderBy('featured_position')->limit(self::FEATURED)->get();
        $latest = $published()->whereNotIn('id', $editorial->pluck('id'))
            ->latest('published_at')->limit(self::FEATURED - $editorial->count())->get();

        return $editorial->concat($latest)->values();
    }
}
