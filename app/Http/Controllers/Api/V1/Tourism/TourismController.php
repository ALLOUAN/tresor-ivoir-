<?php

namespace App\Http\Controllers\Api\V1\Tourism;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\TouristCategoryResource;
use App\Http\Resources\Api\V1\TouristCityDetailResource;
use App\Http\Resources\Api\V1\TouristCityResource;
use App\Http\Resources\Api\V1\TouristSiteDetailResource;
use App\Models\Accommodation;
use App\Models\TouristCategory;
use App\Models\TouristCity;
use App\Models\TouristSite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Tourisme : mêmes règles que les pages /tourisme du site (TouristController) — villes actives (mises en avant
 * d'abord), sites actifs, hébergements de la ville.
 */
class TourismController extends Controller
{
    /** GET /api/v1/tourist-categories — catégories actives (filtre de la liste des villes). */
    public function categories(): AnonymousResourceCollection
    {
        return TouristCategoryResource::collection(TouristCategory::where('is_active', 1)->orderBy('sort_order')->get());
    }

    /**
     * GET /api/v1/tourist-cities?categorie=slug&q=texte — toutes les villes actives (une quarantaine : pas de pages),
     * avec leur nombre de sites. categorie : villes qui ont un site ou un hébergement de cette catégorie (comme le site).
     */
    public function cities(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate([
            'categorie' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = TouristCity::withCount(['sites' => fn ($q) => $q->where('is_active', 1)])->where('is_active', 1);

        if (! empty($v['categorie'])) {
            $category = TouristCategory::where('slug', $v['categorie'])->where('is_active', 1)->first();
            $ids = $category
                ? TouristSite::where('category_id', $category->id)->where('is_active', 1)->pluck('city_id')
                    ->merge(Accommodation::forCategory($category->id)->where('is_active', 1)->pluck('city_id'))->unique()
                : collect();
            $query->whereIn('id', $ids);
        }
        if (! empty($v['q'])) {
            $term = $v['q'];
            $query->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('region_administrative', 'like', "%{$term}%")
                ->orWhere('district', 'like', "%{$term}%"));
        }

        return TouristCityResource::collection($query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')->get());
    }

    /**
     * GET /api/v1/tourist-cities/{slug} — page d'une ville : présentation, bannières, catégories présentes (avec leurs
     * nombres de sites et d'hébergements), tous ses sites, et ses 6 premiers hébergements.
     */
    public function city(string $slug): TouristCityDetailResource
    {
        $city = TouristCity::where('slug', $slug)->where('is_active', 1)->firstOrFail();

        $sites = TouristSite::with(['category', 'city', 'media' => fn ($q) => $q->where('type', 'photo')->orderBy('sort_order')->limit(1)])
            ->where('city_id', $city->id)->where('is_active', 1)
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')
            ->get();

        $accommodations = Accommodation::with(['city', 'provider', 'media'])
            ->where('city_id', $city->id)->where('is_active', 1);
        $accommodationCount = (clone $accommodations)->count();
        $accommodationCats = (clone $accommodations)->get(['category_ids'])->flatMap(fn ($a) => $a->category_ids ?? [])->countBy();

        $siteCats = $sites->countBy('category_id');
        $categories = TouristCategory::whereIn('id', $siteCats->keys()->merge($accommodationCats->keys())->unique())
            ->where('is_active', 1)->orderBy('sort_order')->get()
            ->map(fn (TouristCategory $c) => [
                'category' => $c,
                'sites_count' => (int) ($siteCats[$c->id] ?? 0),
                'accommodations_count' => (int) ($accommodationCats[$c->id] ?? 0),
            ]);

        return new TouristCityDetailResource(
            $city,
            $sites,
            $categories,
            $accommodations->orderByDesc('is_featured')->orderByDesc('stars')->orderBy('sort_order')->take(6)->get(),
            $accommodationCount,
        );
    }

    /** GET /api/v1/tourist-sites/{slug} — fiche d'un site, et jusqu'à 4 sites de la même ville et de la même catégorie. */
    public function site(string $slug): TouristSiteDetailResource
    {
        $site = TouristSite::with(['city', 'category', 'photos'])->where('slug', $slug)->where('is_active', 1)->firstOrFail();
        // Une ville désactivée cache aussi ses sites (sa page n'existe plus).
        abort_unless($site->city?->is_active, 404);

        $site->incrementViews();

        $related = TouristSite::with(['city', 'category', 'media' => fn ($q) => $q->where('type', 'photo')->orderBy('sort_order')->limit(1)])
            ->where('city_id', $site->city_id)->where('category_id', $site->category_id)
            ->where('id', '!=', $site->id)->where('is_active', 1)
            ->orderByDesc('is_featured')->orderBy('sort_order')->limit(4)->get();

        return new TouristSiteDetailResource($site, $related);
    }
}
