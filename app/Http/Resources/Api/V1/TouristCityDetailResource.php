<?php

namespace App\Http\Resources\Api\V1;

use App\Models\TouristCity;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Page d'une ville touristique (/tourisme/{ville} du site) : la carte, plus la présentation, les bannières, le site
 * officiel, les sources, les catégories présentes, tous les sites et les premiers hébergements.
 */
class TouristCityDetailResource extends TouristCityResource
{
    /**
     * @param  Collection<int, \App\Models\TouristSite>  $sites
     * @param  Collection<int, array{category: \App\Models\TouristCategory, sites_count: int, accommodations_count: int}>  $categories
     * @param  Collection<int, \App\Models\Accommodation>  $accommodations
     */
    public function __construct(
        TouristCity $city,
        private readonly Collection $sites,
        private readonly Collection $categories,
        private readonly Collection $accommodations,
        private readonly int $accommodationsCount,
    ) {
        parent::__construct($city);
    }

    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'sites_count' => $this->sites->count(),
            'description' => $this->cleanText($this->localized('description')),
            'banners' => array_map(fn ($u) => $this->absoluteUrl($u), $this->bannerList()),
            'website' => $this->website && preg_match('#^https?://#i', trim($this->website)) ? trim($this->website) : null,
            'sources' => self::sources($this->sources),
            'categories' => $this->categories->map(fn ($c) => [
                ...TouristCategoryResource::make($c['category'])->toArray($request),
                'sites_count' => $c['sites_count'],
                'accommodations_count' => $c['accommodations_count'],
            ])->values(),
            'sites' => TouristSiteResource::collection($this->sites),
            'accommodations' => EstablishmentResource::collection($this->accommodations),
            'accommodations_count' => $this->accommodationsCount,
        ];
    }

    /**
     * Sources citées (« Wikipédia — … », décret…) : libellé et lien éventuel ; les entrées vides sont écartées.
     *
     * @return list<array{label: string, url: ?string}>
     */
    public static function sources(mixed $sources): array
    {
        return collect(is_array($sources) ? $sources : [])
            ->filter(fn ($s) => is_array($s) && filled($s['label'] ?? null))
            ->map(fn ($s) => [
                'label' => trim($s['label']),
                // Lien saisi avec accents (« …/Régions_de_Côte_d'Ivoire ») : encodé pour être une adresse valide.
                'url' => filled($s['url'] ?? null) && preg_match('#^https?://#i', trim($s['url']))
                    ? preg_replace_callback('/[^\x21-\x7E]/u', fn ($m) => rawurlencode($m[0]), trim($s['url']))
                    : null,
            ])
            ->values()->all();
    }
}
