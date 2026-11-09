<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Offre groupée — carte : image, ville, durée, prix par personne, nombre de voyageurs. @mixin \App\Models\Bundle */
class BundleResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->localized('title'),
            'summary' => $this->cleanText($this->localized('summary')),
            'image' => $this->absoluteUrl($this->cover_url),
            'city' => $this->city ? ['slug' => $this->city->slug, 'name' => $this->city->name] : null,
            'duration_days' => (int) $this->duration_days,
            'price_xof' => (int) $this->price_xof,
            'min_people' => (int) $this->min_people,
            'max_people' => $this->max_people ? (int) $this->max_people : null,
            'is_featured' => (bool) $this->is_featured,
            'web_url' => route('bundles.show', $this->resource),
        ];
    }
}
