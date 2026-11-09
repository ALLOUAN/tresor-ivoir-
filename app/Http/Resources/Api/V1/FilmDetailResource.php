<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Film;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Fiche d'un film (/cinema-d-ivoire/film/{slug} du site) : la carte, plus le synopsis, l'image de fond, le
 * réalisateur, la distribution, la production, la langue, les prix, la bande-annonce, les projections à venir, le
 * lien « Regarder » (route du site qui compte le clic puis mène au lien officiel) et des films voisins.
 */
class FilmDetailResource extends FilmResource
{
    /** @param  Collection<int, Film>  $related */
    public function __construct(Film $film, private readonly Collection $related)
    {
        parent::__construct($film);
    }

    public function toArray(Request $request): array
    {
        $trailer = $this->trailer();

        return [
            ...parent::toArray($request),
            'synopsis' => $this->cleanText($this->synopsis),
            'backdrop' => $this->absoluteUrl($this->backdropUrl()),
            'director_bio' => $this->cleanText($this->director_bio),
            'director_photo' => $this->absoluteUrl($this->directorPhotoUrl()),
            'cast' => $this->cleanText($this->cast),
            'production' => $this->cleanText($this->production),
            'language' => $this->cleanText($this->language),
            'awards' => $this->cleanText($this->awards),
            'trailer' => $trailer ? [
                'provider' => $trailer['provider'],
                // Lien à ouvrir dans l'application YouTube / Vimeo (le lecteur intégré du site reste sur le site).
                'url' => trim((string) $this->trailer_url),
                'thumbnail' => $trailer['thumb'],
            ] : null,
            'watch_url' => $this->watch_url ? route('films.watch', $this->resource) : null,
            'watch_label' => $this->cleanText($this->watch_label),
            'screenings' => collect($this->upcomingScreenings())->map(fn (array $s) => [
                // Saisie de l'administration : « 2026-11-15 19:00 | Institut français, Abidjan | lien ».
                'date' => $s['date'],
                'place' => $this->cleanText($s['place'] ?? null),
                'url' => ! empty($s['url']) && preg_match('#^https?://#i', $s['url']) ? $s['url'] : null,
            ])->values(),
            'related' => FilmResource::collection($this->related),
        ];
    }
}
