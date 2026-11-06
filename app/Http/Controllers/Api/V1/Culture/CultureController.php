<?php

namespace App\Http\Controllers\Api\V1\Culture;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CulturalDomainResource;
use App\Http\Resources\Api\V1\CulturalElementDetailResource;
use App\Http\Resources\Api\V1\CulturalElementResource;
use App\Http\Resources\Api\V1\CulturalPeopleDetailResource;
use App\Http\Resources\Api\V1\CulturalPeopleResource;
use App\Models\CulturalDomain;
use App\Models\CulturalElement;
use App\Models\CulturalPeople;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Cultures : mêmes règles que les pages /cultures du site (CulturalController) — peuples actifs (mis en avant
 * d'abord), éléments culturels actifs qui les citent dans people_roles.
 */
class CultureController extends Controller
{
    /** GET /api/v1/cultural-domains — domaines racines actifs (filtre « domaine » de la liste des peuples). */
    public function domains(): AnonymousResourceCollection
    {
        return CulturalDomainResource::collection(
            CulturalDomain::whereNull('parent_id')->where('is_active', 1)->orderBy('sort_order')->get()
        );
    }

    /**
     * GET /api/v1/cultural-peoples?domaine=slug&zone=Nord — tous les peuples actifs (une quarantaine : pas de pages).
     * domaine : peuples cités par un élément de ce domaine ou de ses sous-domaines (comme le site).
     */
    public function peoples(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate([
            'domaine' => ['nullable', 'string', 'max:120'],
            'zone' => ['nullable', 'string', 'max:60'],
        ]);

        $query = CulturalPeople::where('is_active', 1);
        if (! empty($v['domaine'])) {
            $domain = CulturalDomain::where('slug', $v['domaine'])->where('is_active', 1)->first();
            $ids = $domain
                ? CulturalElement::active()->whereIn('domain_id', $domain->children()->pluck('id')->push($domain->id))
                    ->pluck('people_roles')->flatMap(fn ($roles) => collect($roles ?? [])->pluck('people_id'))->filter()->unique()
                : collect();
            $query->whereIn('id', $ids);
        }
        if (! empty($v['zone'])) {
            $query->where('zone_geographique', $v['zone']);
        }

        return CulturalPeopleResource::collection($query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')->get());
    }

    /**
     * GET /api/v1/cultural-peoples/{slug} — page d'un peuple : présentation, histoire, repères, bannières, sources,
     * éléments culturels (avec le rôle du peuple), leurs domaines, et 4 autres peuples à découvrir.
     */
    public function people(string $slug): CulturalPeopleDetailResource
    {
        $people = CulturalPeople::where('slug', $slug)->where('is_active', 1)->firstOrFail();

        $elements = CulturalElement::with('domain')->where('is_active', 1)
            ->whereJsonContains('people_roles', ['people_id' => $people->id])
            ->orderByDesc('is_featured')->orderBy('sort_order')->get();

        $others = CulturalPeople::where('is_active', 1)->where('id', '!=', $people->id)
            ->orderByDesc('is_featured')->orderBy('sort_order')->limit(4)->get();

        return new CulturalPeopleDetailResource($people, $elements, $others);
    }

    /**
     * GET /api/v1/cultural-elements?domaine=slug&q=texte&ville=man&page=&per_page= — éléments culturels actifs, mis en avant
     * d'abord ; domaine : ce domaine et ses sous-domaines.
     */
    public function elements(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate([
            'domaine' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:100'],
            'ville' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = CulturalElement::with('domain')->where('is_active', 1);
        // ville : éléments à découvrir dans cette ville touristique (slug), comme « Où le découvrir » de leur page.
        if (! empty($v['ville'])) {
            $cityId = \App\Models\TouristCity::where('slug', $v['ville'])->where('is_active', 1)->value('id');
            $cityId ? $query->whereJsonContains('city_ids', $cityId) : $query->whereRaw('1 = 0');
        }
        if (! empty($v['domaine'])) {
            $domain = CulturalDomain::where('slug', $v['domaine'])->where('is_active', 1)->first();
            $query->whereIn('domain_id', $domain ? $domain->children()->pluck('id')->push($domain->id) : [0]);
        }
        if (! empty($v['q'])) {
            $term = $v['q'];
            $query->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('short_description', 'like', "%{$term}%"));
        }

        return CulturalElementResource::collection(
            $query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')->paginate($v['per_page'] ?? 20)->withQueryString()
        );
    }

    /**
     * GET /api/v1/cultural-elements/{slug} — page d'un élément (comme le site : consultation comptée), avec ses
     * peuples, ses villes et 4 éléments du même domaine.
     */
    public function element(string $slug): CulturalElementDetailResource
    {
        $element = CulturalElement::with(['domain', 'media'])->where('slug', $slug)->where('is_active', 1)->firstOrFail();
        $element->incrementViews();

        $peoples = $element->peoples->where('is_active', true)->values();
        $cities = $element->cities->where('is_active', true)->values()->each(fn ($c) => $c->loadCount(['sites' => fn ($q) => $q->where('is_active', 1)]));
        $related = CulturalElement::with('domain')->where('domain_id', $element->domain_id)->where('id', '!=', $element->id)
            ->where('is_active', 1)->orderByDesc('is_featured')->orderBy('sort_order')->limit(4)->get();

        return new CulturalElementDetailResource($element, $peoples, $cities, $related);
    }
}
