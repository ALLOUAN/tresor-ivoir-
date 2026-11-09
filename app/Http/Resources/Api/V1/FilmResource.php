<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Film de « Cinéma d'Ivoire » — carte (affiche, titre, genre, année, durée). @mixin \App\Models\Film */
class FilmResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'kind' => $this->kind,
            'kind_label' => $this->kindLabel(),
            'genre' => $this->cleanText($this->genre),
            'tagline' => $this->cleanText($this->tagline),
            'year' => $this->year ?: null,
            'duration_minutes' => $this->duration_minutes ?: null,
            'country' => $this->cleanText($this->country),
            'director' => $this->cleanText($this->director),
            'poster' => $this->absoluteUrl($this->posterUrl()),
            'is_featured' => (bool) $this->is_featured,
            'is_new' => $this->isNew(),
            'web_url' => route('films.show', $this->resource),
        ];
    }
}
