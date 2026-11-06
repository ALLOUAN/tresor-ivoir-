<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Peuple — carte de la liste (/cultures du site). zone : libellé saisi (« Nord »…) ; zone_key : clé stable (north,
 * south, east, west, centre) pour que l'application regroupe et traduise.
 * @mixin \App\Models\CulturalPeople
 */
class CulturalPeopleResource extends JsonResource
{
    use FormatsValues;

    private const ZONES = ['nord' => 'north', 'sud' => 'south', 'est' => 'east', 'ouest' => 'west', 'centre' => 'centre'];

    public function toArray(Request $request): array
    {
        $zone = $this->cleanText($this->zone_geographique);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'zone' => $zone,
            'zone_key' => $zone ? (self::ZONES[mb_strtolower($zone)] ?? null) : null,
            'language_family' => $this->cleanText($this->famille_linguistique),
            'language' => $this->cleanText($this->langue_principale),
            'population' => $this->population_estimee !== null ? (int) $this->population_estimee : null,
            'cultural_capital' => $this->cleanText($this->capitale_culturelle),
            'image' => $this->absoluteUrl($this->thumbnail ?: $this->cover_image),
            'is_featured' => (bool) $this->is_featured,
            'web_url' => route('cultural.people', $this->slug),
        ];
    }
}
