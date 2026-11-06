<?php

namespace App\Http\Resources\Api\V1;

use App\Models\TouristSite;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Fiche d'un site touristique (/sites-touristiques/{slug} du site) : la carte, plus la présentation, les photos, le
 * contact, la situation (département, localité, repère, accès…), les horaires, les infos pratiques, les sources et
 * les sites voisins de la même catégorie.
 */
class TouristSiteDetailResource extends TouristSiteResource
{
    /** Jours des horaires, écrits en français en base : numéro (0 = tous les jours, 1 = lundi…) pour que l'application les traduise. */
    private const DAYS = ['tous les jours' => 0, 'lundi' => 1, 'mardi' => 2, 'mercredi' => 3, 'jeudi' => 4, 'vendredi' => 5, 'samedi' => 6, 'dimanche' => 7];

    /** @param  Collection<int, TouristSite>  $related */
    public function __construct(TouristSite $site, private readonly Collection $related)
    {
        parent::__construct($site);
    }

    public function toArray(Request $request): array
    {
        $contact = $this->phoneContact($this->phone);
        $photos = $this->photos->map(fn ($m) => ['url' => $this->absoluteUrl($m->url), 'caption' => $this->cleanText($m->caption) ?? $this->cleanText($m->alt_text)])
            ->filter(fn ($p) => $p['url'] !== null)->values();
        if ($photos->isEmpty() && $this->thumbnail) {
            $photos = collect([['url' => $this->absoluteUrl($this->thumbnail), 'caption' => null]]);
        }

        return [
            ...parent::toArray($request),
            'description' => $this->cleanText($this->localized('description')) ?? $this->cleanText($this->localized('short_description')),
            'photos' => $photos,
            'website' => $this->website && preg_match('#^https?://#i', $this->website) ? $this->website : null,
            'email' => $this->cleanText($this->email),
            ...$contact,
            'location' => [
                'departement' => $this->cleanText($this->departement),
                'sous_prefecture' => $this->cleanText($this->sous_prefecture),
                'localite' => $this->cleanText($this->localite),
                'landmark' => $this->cleanText($this->point_repere),
                'distance_from_center_km' => $this->decimal($this->distance_centre_km),
                'altitude_m' => $this->altitude_m !== null ? (int) $this->altitude_m : null,
                'area_ha' => $this->decimal($this->superficie_ha),
            ],
            'access' => $this->cleanText($this->acces_description),
            'schedules' => collect($this->schedules ?? [])->filter(fn ($s) => is_array($s) && filled($s['day'] ?? null))->map(fn ($s) => [
                'day' => $s['day'],
                'day_index' => self::DAYS[mb_strtolower(trim($s['day']))] ?? null,
                'closed' => (bool) ($s['closed'] ?? false),
                'opens' => ($s['opens'] ?? null) ?: null,
                'closes' => ($s['closes'] ?? null) ?: null,
            ])->values(),
            'practical_info' => collect($this->practical_info ?? [])->filter(fn ($i) => is_array($i) && filled($i['value'] ?? null))->map(fn ($i) => [
                'label' => $this->cleanText($i['label'] ?? null),
                'value' => trim((string) $i['value']),
            ])->values(),
            'sources' => TouristCityDetailResource::sources($this->sources),
            'related' => TouristSiteResource::collection($this->related),
        ];
    }
}
