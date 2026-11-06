<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Audioguide : un enregistrement audio d'un élément culturel (onglet « Audio » de /elements-culturels/{slug}), avec
 * l'élément qu'il présente. Même forme dans la liste des audioguides et sur la page d'un élément.
 * @mixin \App\Models\CulturalElementMedia
 */
class AudioGuideResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        $e = $this->element;
        $web = route('cultural.element', $e->slug);

        return [
            'id' => $this->id,
            'title' => trim((string) $this->caption) !== '' ? trim($this->caption) : $e->name,
            'audio_url' => $this->absoluteUrl($this->url),
            'duration' => $this->duree_secondes ? (int) $this->duree_secondes : null,
            'element' => [
                'id' => $e->id,
                'name' => $e->name,
                'summary' => $e->localized('short_description') ? trim(strip_tags($e->localized('short_description'))) : null,
                'domain' => $e->domain?->name,
                'image' => $this->absoluteUrl($this->thumbnail_url ?: ($e->cover_image ?: $e->thumbnail)),
                'web_url' => $web,
                'path' => parse_url($web, PHP_URL_PATH),
            ],
        ];
    }
}
