<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Ville touristique — carte de la liste (page /tourisme du site). @mixin \App\Models\TouristCity */
class TouristCityResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'district' => $this->cleanText($this->district),
            'region' => $this->cleanText($this->region_administrative),
            'image' => $this->absoluteUrl($this->thumbnail ?: $this->cover_image),
            'is_featured' => (bool) $this->is_featured,
            'sites_count' => (int) ($this->sites_count ?? $this->activeSites()->count()),
            'latitude' => $this->decimal($this->latitude),
            'longitude' => $this->decimal($this->longitude),
            'web_url' => route('tourist.city', $this->slug),
        ];
    }
}
