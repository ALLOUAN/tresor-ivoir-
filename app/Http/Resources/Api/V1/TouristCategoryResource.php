<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Catégorie touristique (Plages, Parcs nationaux…). @mixin \App\Models\TouristCategory */
class TouristCategoryResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'color' => $this->color ?: null,
            'image' => $this->absoluteUrl($this->icon_image_url ?: $this->hero_image_url),
        ];
    }
}
