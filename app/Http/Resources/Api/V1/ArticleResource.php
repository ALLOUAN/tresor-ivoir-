<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Article du magazine — version courte (cartes « À la une », listes). @mixin \App\Models\Article */
class ArticleResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug_fr,
            'title' => $this->localized('title'),
            'excerpt' => $this->localized('excerpt'),
            'cover' => [
                'url' => $this->absoluteUrl($this->cover_url),
                'alt' => $this->cover_alt,
            ],
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'slug' => $this->category->slug,
                'name' => $this->category->localized('name'),
            ] : null),
            'reading_time' => $this->reading_time ? (int) $this->reading_time : null,
            'published_at' => $this->isoDate($this->published_at),
            'is_featured' => (bool) $this->is_featured,
            'web_url' => route('articles.show', $this->slug_fr),
        ];
    }
}
