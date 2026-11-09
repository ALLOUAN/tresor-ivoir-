<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\Artwork;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Œuvre d'Art & Créations — carte : image, artiste, catégorie, technique, dimensions, prix (et prix des tirages).
 *
 * @mixin \App\Models\Artwork
 */
class ArtworkResource extends JsonResource
{
    use FormatsValues;

    public static function firstImage(Artwork $artwork): ?string
    {
        $img = collect($artwork->images ?? [])->filter()->first();

        return $img ? (preg_match('#^https?://#i', $img) ? $img : url($img)) : null;
    }

    /** « 90 × 70 cm » (« × profondeur » si elle existe), sinon le texte libre saisi par l'artiste. */
    public static function dimensionsText(Artwork $artwork): ?string
    {
        $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', ''), '0'), ',');
        if ($artwork->width_cm && $artwork->height_cm) {
            return $n($artwork->width_cm).' × '.$n($artwork->height_cm).($artwork->depth_cm ? ' × '.$n($artwork->depth_cm) : '').' cm';
        }

        return trim((string) $artwork->dimensions) ?: null;
    }

    public function toArray(Request $request): array
    {
        $editions = $this->relationLoaded('editions') ? $this->editions->where('is_active', true) : collect();

        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'slug' => $this->slug,
            'title' => $this->title,
            'image' => self::firstImage($this->resource),
            'artist' => $this->provider?->name,
            'category' => $this->category ? ['id' => $this->category->id, 'name' => $this->category->localized('name')] : null,
            'medium' => $this->cleanText($this->medium),
            'dimensions' => self::dimensionsText($this->resource),
            'year' => $this->year_created ? (int) $this->year_created : null,
            'price_xof' => (int) $this->price_xof,
            'editions_from_xof' => $editions->isNotEmpty() ? (int) $editions->min('price_xof') : null,
            'status' => $this->status === Artwork::STATUS_SOLD ? 'sold' : 'available',
            'is_featured' => (bool) $this->is_featured,
            'web_url' => route('art.show', $this->slug),
        ];
    }
}
