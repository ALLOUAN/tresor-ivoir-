<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Avis approuvé d'un prestataire, comme sur les fiches du site : prénom seulement (jamais le nom complet ni le
 * compte), note sur 5, titre, commentaire, date, « séjour vérifié », réponse visible du prestataire.
 *
 * @property Review $resource
 */
class ReviewResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        $r = $this->resource;
        $reply = $r->relationLoaded('reply') ? $r->reply : null;
        $rating = (int) ($r->rating ?: $r->rating_quality);

        return [
            'id' => $r->id,
            'author' => self::firstName($r),
            'rating' => $rating >= 1 && $rating <= 5 ? $rating : null,
            'title' => filled($r->title) ? trim($r->title) : null,
            'comment' => trim((string) $r->comment),
            'verified' => (bool) $r->is_verified,
            'visited_at' => $r->visit_date?->toDateString(),
            'created_at' => $this->isoDate($r->created_at),
            'reply' => $reply && $reply->is_visible && filled($reply->reply_text) ? [
                'text' => trim($reply->reply_text),
                'created_at' => $this->isoDate($reply->created_at),
            ] : null,
        ];
    }

    /** Prénom du compte, sinon premier mot du nom saisi ; null : l'application affiche « Visiteur ». */
    private static function firstName(Review $r): ?string
    {
        $name = $r->user?->first_name ?: strtok(trim((string) $r->author_name), ' ');

        return filled($name) ? $name : null;
    }
}
