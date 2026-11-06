<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Site touristique — carte (page d'une ville, sites voisins). Image : la miniature, sinon la première photo.
 * @mixin \App\Models\TouristSite
 */
class TouristSiteResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        $photo = $this->relationLoaded('media') ? $this->media->firstWhere('type', 'photo')?->url : null;

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'short_description' => $this->cleanText($this->localized('short_description')),
            'image' => $this->absoluteUrl($this->thumbnail ?: $photo),
            'category' => $this->category ? ['slug' => $this->category->slug, 'name' => $this->category->name] : null,
            'city' => $this->city ? ['slug' => $this->city->slug, 'name' => $this->city->name] : null,
            'is_featured' => (bool) $this->is_featured,
            'entrance_fee' => $this->cleanText($this->entrance_fee),
            'latitude' => $this->decimal($this->latitude),
            'longitude' => $this->decimal($this->longitude),
            'web_url' => route('tourist.site', $this->slug),
        ];
    }
}
