<?php

namespace App\Http\Controllers\Api\V1\Culture;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CulturalDomainResource;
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
}
