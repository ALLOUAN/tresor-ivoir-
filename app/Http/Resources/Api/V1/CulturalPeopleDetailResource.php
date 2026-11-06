<?php

namespace App\Http\Resources\Api\V1;

use App\Models\CulturalPeople;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Page d'un peuple (/cultures/{slug} du site) : la carte, plus la présentation, l'histoire, les repères (« Grand
 * groupe », « Grande fête »…), les bannières, les sources, les éléments culturels (avec le rôle du peuple), leurs
 * domaines et d'autres peuples à découvrir.
 */
class CulturalPeopleDetailResource extends CulturalPeopleResource
{
    /**
     * @param  Collection<int, \App\Models\CulturalElement>  $elements
     * @param  Collection<int, CulturalPeople>  $others
     */
    public function __construct(CulturalPeople $people, private readonly Collection $elements, private readonly Collection $others)
    {
        parent::__construct($people);
    }

    public function toArray(Request $request): array
    {
        $banners = collect($this->cover_images ?? [])->filter(fn ($u) => is_string($u) && trim($u) !== '')
            ->map(fn ($u) => $this->absoluteUrl(trim($u)))->unique()->values();

        return [
            ...parent::toArray($request),
            'description' => $this->cleanText($this->localized('description')),
            'history' => $this->cleanText($this->histoire),
            'facts' => collect($this->symboles ?? [])->filter(fn ($s) => is_array($s) && filled($s['valeur'] ?? null))->map(fn ($s) => [
                'label' => $this->cleanText($s['label'] ?? null),
                'value' => trim((string) $s['valeur']),
            ])->values(),
            'banners' => $banners->isNotEmpty() ? $banners : array_values(array_filter([$this->absoluteUrl($this->thumbnail)])),
            'sources' => TouristCityDetailResource::sources($this->sources),
            'domains' => $this->elements->pluck('domain')->filter()->unique('id')->values()
                ->map(fn ($d) => [
                    ...CulturalDomainResource::make($d)->toArray($request),
                    'elements_count' => $this->elements->where('domain_id', $d->id)->count(),
                ]),
            'elements' => $this->elements->map(fn ($e) => [
                ...CulturalElementResource::make($e)->toArray($request),
                'role' => $this->cleanText($e->getRoleForPeople($this->id)),
            ])->values(),
            'others' => CulturalPeopleResource::collection($this->others),
        ];
    }
}
