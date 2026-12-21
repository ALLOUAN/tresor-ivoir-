<?php

namespace App\Http\Controllers;

use App\Models\CulturalDomain;
use App\Models\CulturalElement;
use App\Models\CulturalPeople;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class CulturalController extends Controller
{
    public function peoples(Request $request)
    {
        $domain = null;
        if ($domainSlug = $request->get('domaine')) {
            $domain = CulturalDomain::where('slug', $domainSlug)->where('is_active', 1)->first();
        }

        $peoplesQuery = CulturalPeople::where('is_active', 1);

        if ($domain) {
            $domainIds = $domain->children()->pluck('id')->push($domain->id);

            $peopleIds = CulturalElement::active()
                ->whereIn('domain_id', $domainIds)
                ->pluck('people_roles')
                ->flatMap(fn ($roles) => collect($roles ?? [])->pluck('people_id'))
                ->filter()
                ->unique();

            $peoplesQuery->whereIn('id', $peopleIds);
        }

        $peoples = $peoplesQuery
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $domains = CulturalDomain::whereNull('parent_id')
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->get();

        // Grille paginée (12 = 4 rangées de 3) ; $peoples reste complet pour les compteurs.
        $perPage = 12;
        $page = min(max(1, (int) $request->query('page', 1)), max(1, (int) ceil($peoples->count() / $perPage)));
        $peoplesPage = new LengthAwarePaginator($peoples->forPage($page, $perPage)->values(), $peoples->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->except('page'),
            'fragment' => 'peuples',
        ]);

        return view('cultural.peoples', compact('peoples', 'peoplesPage', 'domains', 'domain'));
    }

    public function people(string $slug)
    {
        $people = CulturalPeople::where('slug', $slug)->where('is_active', 1)->firstOrFail();

        $elements = CulturalElement::with('domain')
            ->where('is_active', 1)
            ->whereJsonContains('people_roles', ['people_id' => $people->id])
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->get();

        $domains = $elements->pluck('domain')->filter()->unique('id')->values();

        // Affichage : quelques autres peuples à découvrir en fin de page.
        $others = CulturalPeople::where('is_active', 1)->where('id', '!=', $people->id)
            ->orderByDesc('is_featured')->orderBy('sort_order')->limit(4)->get();

        return view('cultural.people', compact('people', 'elements', 'domains', 'others'));
    }

    public function element(string $slug)
    {
        $element = CulturalElement::with(['domain', 'media'])
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->firstOrFail();

        $element->incrementViews();

        $peoples = $element->peoples;
        $cities  = $element->cities;

        $related = CulturalElement::with('domain')
            ->where('domain_id', $element->domain_id)
            ->where('id', '!=', $element->id)
            ->where('is_active', 1)
            ->limit(4)
            ->get();

        return view('cultural.element', compact('element', 'peoples', 'cities', 'related'));
    }
}
