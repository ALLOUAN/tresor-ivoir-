<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\ArtistProfile;
use App\Support\HomeSectorShowcase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Établissement d'un secteur de l'annuaire, pour les listes de l'application : mêmes données que la carte des pages
 * de liste du site (HomeSectorShowcase::card), plus les liens (fiche du site, chemin pour la navigation interne).
 * Artiste (secteur « Art & Créations ») : même forme, données de son profil.
 */
class EstablishmentResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        $e = $this->resource;
        if ($e instanceof ArtistProfile) {
            return $this->artist($e);
        }

        $sector = HomeSectorShowcase::sectorOf($e);
        $card = HomeSectorShowcase::card($e, $sector);
        $web = HomeSectorShowcase::showUrl($e, $sector);

        return [
            'id' => $e->id,
            'slug' => $e->slug,
            'sector' => $sector,
            'name' => $card['name'],
            'badge' => $card['badge'],
            'description' => $card['description'] ? trim(strip_tags($card['description'])) : null,
            'city' => $e->city?->name,
            'location' => $card['location'] ?: null,
            'image' => $this->absoluteUrl($card['image']),
            'photo_count' => $card['photo_count'],
            'stars' => $card['stars'],
            'price_from' => $card['price'] ? (int) $card['price'] : null,
            'currency' => 'XOF',
            'rating' => $card['rating'] ? round($card['rating'], 1) : null,
            'reviews' => $card['reviews'],
            'verified' => $card['verified'],
            'free_cancellation' => (bool) $card['free_cancellation'],
            'amenities' => $card['amenities']->pluck('label')->filter()->take(4)->values()->all(),
            'provider_id' => $e->provider_id,
            'web_url' => $web,
            'path' => parse_url($web, PHP_URL_PATH),
            'map_url' => $card['map_url'],
        ];
    }

    private function artist(ArtistProfile $a): array
    {
        $p = $a->provider;
        $web = route('artist.show', $a->slug);

        return [
            'id' => $a->id,
            'slug' => $a->slug,
            'sector' => 'art-creations',
            'name' => $a->display_name ?: $p?->name,
            'badge' => null,
            'description' => $a->tagline ? trim(strip_tags($a->tagline)) : null,
            'city' => $a->city ?: null,
            'location' => $a->city ?: null,
            'image' => $this->absoluteUrl($a->photo ?: $p?->logo_url),
            'photo_count' => (int) ($a->works_count ?? 0),
            'stars' => null,
            'price_from' => null,
            'currency' => 'XOF',
            'rating' => $p?->rating_avg ? round((float) $p->rating_avg, 1) : null,
            'reviews' => (int) ($p?->rating_count ?? 0),
            'verified' => (bool) $p?->is_verified,
            'free_cancellation' => false,
            'amenities' => [],
            'provider_id' => $a->provider_id,
            'web_url' => $web,
            'path' => parse_url($web, PHP_URL_PATH),
            'map_url' => null,
        ];
    }
}
