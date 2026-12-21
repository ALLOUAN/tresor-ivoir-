<?php

namespace App\Http\Controllers;

use App\Models\Accommodation;
use App\Models\TouristCategory;
use App\Models\TouristCity;
use App\Models\TouristSite;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class TouristController extends Controller
{
    public function cities(Request $request)
    {
        $category = null;
        if ($categorySlug = $request->get('categorie')) {
            $category = TouristCategory::where('slug', $categorySlug)->where('is_active', 1)->first();
        }

        $citiesQuery = TouristCity::withCount(['sites' => fn ($q) => $q->where('is_active', 1)])
            ->where('is_active', 1);

        if ($category) {
            $siteCityIds  = TouristSite::where('category_id', $category->id)->where('is_active', 1)->pluck('city_id');
            $accomCityIds = Accommodation::forCategory($category->id)->where('is_active', 1)->pluck('city_id');
            $citiesQuery->whereIn('id', $siteCityIds->merge($accomCityIds)->unique());
        }

        $cities = $citiesQuery
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $categories = TouristCategory::where('is_active', 1)->orderBy('sort_order')->get();

        // Grille paginée (12 = 4 rangées de 3) ; $cities reste complet pour les compteurs du bandeau.
        $perPage = 12;
        $page = min(max(1, (int) $request->query('page', 1)), max(1, (int) ceil($cities->count() / $perPage)));
        $citiesPage = new LengthAwarePaginator($cities->forPage($page, $perPage)->values(), $cities->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->except('page'),
            'fragment' => 'destinations',
        ]);

        return view('tourist.cities', compact('cities', 'citiesPage', 'categories', 'category'));
    }

    public function city(string $slug)
    {
        $city = TouristCity::where('slug', $slug)->where('is_active', 1)->firstOrFail();

        // Catégories ayant au moins un site touristique
        $siteCatIds = TouristSite::where('city_id', $city->id)
            ->where('is_active', 1)
            ->pluck('category_id')
            ->unique();

        // Catégories ayant au moins un hébergement
        $accomCatIds = Accommodation::where('city_id', $city->id)
            ->where('is_active', 1)
            ->get(['category_ids'])
            ->flatMap(fn ($a) => $a->category_ids ?? [])
            ->unique();

        $allCatIds = $siteCatIds->merge($accomCatIds)->unique();

        $categories = TouristCategory::whereIn('id', $allCatIds)
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->get()
            ->each(function ($cat) use ($city) {
                $cat->sites_count = TouristSite::where('city_id', $city->id)
                    ->where('category_id', $cat->id)
                    ->where('is_active', 1)
                    ->count();
                $cat->accoms_count = Accommodation::where('city_id', $city->id)
                    ->whereJsonContains('category_ids', $cat->id)
                    ->where('is_active', 1)
                    ->count();
            });

        // Affichage : sites incontournables et hébergements de la ville.
        $sites = TouristSite::with(['category', 'media' => fn ($q) => $q->where('type', 'photo')->orderBy('sort_order')->limit(1)])
            ->where('city_id', $city->id)->where('is_active', 1)
            ->orderBy('is_featured', 'desc')->orderBy('sort_order')->orderBy('name')
            ->get();

        $accommodations = Accommodation::with(['city', 'provider', 'media' => fn ($q) => $q->where('type', 'photo')->orderBy('sort_order')->limit(2)])
            ->where('city_id', $city->id)->where('is_active', 1)
            ->orderBy('is_featured', 'desc')->orderBy('stars', 'desc')->orderBy('sort_order')
            ->take(6)->get();

        return view('tourist.city', compact('city', 'categories', 'sites', 'accommodations'));
    }

    public function category(string $citySlug, string $categorySlug)
    {
        $city     = TouristCity::where('slug', $citySlug)->where('is_active', 1)->firstOrFail();
        $category = TouristCategory::where('slug', $categorySlug)->where('is_active', 1)->firstOrFail();

        $sites = TouristSite::with(['media' => fn ($q) => $q->where('type', 'photo')->orderBy('sort_order')->limit(1)])
            ->where('city_id', $city->id)
            ->where('category_id', $category->id)
            ->where('is_active', 1)
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $accommodations = Accommodation::with(['media' => fn ($q) => $q->where('type', 'photo')->orderBy('sort_order')->limit(1)])
            ->where('city_id', $city->id)
            ->whereJsonContains('category_ids', $category->id)
            ->where('is_active', 1)
            ->orderBy('is_featured', 'desc')
            ->orderBy('stars', 'desc')
            ->orderBy('sort_order')
            ->get();

        return view('tourist.category', compact('city', 'category', 'sites', 'accommodations'));
    }

    public function site(string $slug)
    {
        $site = TouristSite::with(['city', 'category', 'photos', 'videos'])
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->firstOrFail();

        $site->incrementViews();

        $related = TouristSite::with(['media' => fn ($q) => $q->where('type', 'photo')->limit(1)])
            ->where('city_id', $site->city_id)
            ->where('category_id', $site->category_id)
            ->where('id', '!=', $site->id)
            ->where('is_active', 1)
            ->limit(4)
            ->get();

        return view('tourist.site', compact('site', 'related'));
    }
}
