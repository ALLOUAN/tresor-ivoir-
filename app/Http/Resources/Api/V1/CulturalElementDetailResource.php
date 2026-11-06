<?php

namespace App\Http\Resources\Api\V1;

use App\Models\CulturalElement;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Page d'un élément culturel (/elements-culturels/{slug} du site) : la carte, plus la présentation, l'origine, la
 * sauvegarde (niveau de risque, UNESCO), les meilleures périodes, les infos pratiques, les photos, vidéos et
 * audioguides, les peuples (avec leur rôle), les villes où le découvrir, les sources et 4 éléments du même domaine.
 */
class CulturalElementDetailResource extends CulturalElementResource
{
    /** Niveaux de risque saisis → clés stables (traduites par l'application). */
    private const RISKS = ['stable' => 'stable', 'vulnerable' => 'vulnerable', 'en_danger' => 'endangered', 'disparu' => 'extinct'];

    /** Mois des meilleures périodes, écrits en français en base : numéro (1 = janvier) pour les traduire. */
    private const MONTHS = ['janvier' => 1, 'février' => 2, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6, 'juillet' => 7,
        'août' => 8, 'aout' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'décembre' => 12, 'decembre' => 12];

    /**
     * @param  Collection<int, \App\Models\CulturalPeople>  $peoples
     * @param  Collection<int, \App\Models\TouristCity>  $cities
     * @param  Collection<int, CulturalElement>  $related
     */
    public function __construct(CulturalElement $element, private readonly Collection $peoples, private readonly Collection $cities, private readonly Collection $related)
    {
        parent::__construct($element);
    }

    public function toArray(Request $request): array
    {
        $media = $this->relationLoaded('media') ? $this->media : collect();

        return [
            ...parent::toArray($request),
            'description' => $this->cleanText(strip_tags((string) $this->localized('description'))) ?? $this->cleanText(strip_tags((string) $this->localized('short_description'))),
            'origin' => $this->cleanText(strip_tags((string) $this->origine_historique)),
            'risk' => self::RISKS[$this->niveau_risque] ?? null,
            'website' => $this->website && preg_match('#^https?://#i', trim($this->website)) ? trim($this->website) : null,
            'best_periods' => collect($this->meilleure_periode ?? [])->filter(fn ($m) => is_string($m) && trim($m) !== '')->map(fn ($m) => [
                'label' => trim($m),
                'month' => self::MONTHS[mb_strtolower(trim($m))] ?? null,
            ])->values(),
            'practical_info' => collect($this->practical_info ?? [])->filter(fn ($i) => is_array($i) && filled($i['value'] ?? null))->map(fn ($i) => [
                'label' => $this->cleanText($i['label'] ?? null),
                'value' => trim((string) $i['value']),
            ])->values(),
            'photos' => $media->where('type', 'photo')->sortBy('sort_order')->map(fn ($m) => [
                'url' => $this->absoluteUrl($m->url),
                'caption' => $this->cleanText($m->caption) ?? $this->cleanText($m->alt_text),
            ])->filter(fn ($p) => $p['url'] !== null)->values(),
            'videos' => $media->where('type', 'video')->sortBy('sort_order')->map(fn ($m) => [
                'url' => $this->absoluteUrl($m->url),
                'thumbnail' => $this->absoluteUrl($m->thumbnail_url),
                'caption' => $this->cleanText($m->caption),
            ])->filter(fn ($v) => $v['url'] !== null)->values(),
            // Même forme que /audio-guides : l'application les lit avec son lecteur (arrière-plan compris).
            'audio_guides' => AudioGuideResource::collection($media->where('type', 'audio')->sortBy('sort_order')->each(fn ($m) => $m->setRelation('element', $this->resource))->values()),
            'peoples' => $this->peoples->map(fn ($p) => [
                ...CulturalPeopleResource::make($p)->toArray($request),
                'role' => $this->cleanText($this->getRoleForPeople($p->id)),
            ])->values(),
            'cities' => TouristCityResource::collection($this->cities),
            'sources' => TouristCityDetailResource::sources($this->sources),
            'related' => CulturalElementResource::collection($this->related),
        ];
    }
}
