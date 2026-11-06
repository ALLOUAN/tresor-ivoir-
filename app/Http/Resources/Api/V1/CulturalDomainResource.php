<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Domaine culturel (Masques, Musiques & danses…). @mixin \App\Models\CulturalDomain */
class CulturalDomainResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'color' => $this->cleanText($this->color),
            'image' => $this->absoluteUrl($this->icon_image_url),
        ];
    }
}
