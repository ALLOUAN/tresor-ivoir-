<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** BD des « Astuces de Mian » — carte (couverture, rubrique, âge, nombre de planches). @mixin \App\Models\Comic */
class ComicResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'summary' => $this->cleanText($this->summary),
            'category' => ['key' => $this->category, 'label' => $this->categoryLabel()],
            'age_label' => $this->cleanText($this->age_label),
            'cover' => $this->absoluteUrl($this->coverUrl()),
            'pages_count' => $this->pageCount(),
            'is_featured' => (bool) $this->is_featured,
            'web_url' => route('comics.show', $this->resource),
        ];
    }
}
