<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vidéo de la médiathèque (/mediatheque/videos du site), à partir des données du lecteur du site
 * ([Video::toPlayer]) : un envoi direct se lit dans l'application ([video_url]), un lien YouTube ou Vimeo s'ouvre
 * dans son application ([external_url]). links : fiches liées (« Voir et réserver »).
 * @mixin Video
 */
class VideoResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        $p = $this->resource->toPlayer();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->cleanText($this->description),
            'category' => ['key' => $this->category, 'label' => $this->categoryLabel()],
            'city' => $this->city?->name,
            'source' => $this->source,
            'video_url' => $this->source === 'upload' ? $this->absoluteUrl($this->video_url) : null,
            'external_url' => match ($this->source) {
                'youtube' => $this->external_id ? 'https://www.youtube.com/watch?v='.$this->external_id : null,
                'vimeo' => $this->external_id ? 'https://vimeo.com/'.$this->external_id : null,
                default => null,
            },
            'poster' => $this->absoluteUrl($p['poster']),
            'portrait' => (bool) $p['portrait'],
            'duration_sec' => $this->duration_sec ?: null,
            'views' => (int) $this->views_count,
            'likes' => (int) $this->likes_count,
            'is_featured' => (bool) $this->is_featured,
            'web_url' => $p['url'],
            'links' => array_map(fn (array $l) => [
                'title' => $l['title'],
                'type' => $l['type'],
                'image' => $this->absoluteUrl($l['image']),
                'price' => $l['price'],
                'url' => $this->absoluteUrl($l['url']),
            ], $p['links']),
        ];
    }
}
