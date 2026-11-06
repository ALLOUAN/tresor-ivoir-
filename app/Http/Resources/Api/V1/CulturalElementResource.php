<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Élément culturel — carte (page d'un peuple, éléments voisins). @mixin \App\Models\CulturalElement */
class CulturalElementResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'short_description' => $this->cleanText(strip_tags((string) $this->localized('short_description'))),
            'image' => $this->absoluteUrl($this->thumbnail ?: $this->cover_image),
            'domain' => $this->domain ? [
                'slug' => $this->domain->slug,
                'name' => $this->domain->name,
                'color' => $this->cleanText($this->domain->color),
            ] : null,
            'unesco_status' => $this->cleanText($this->unesco_status),
            'is_featured' => (bool) $this->is_featured,
            'web_url' => route('cultural.element', $this->slug),
        ];
    }
}
