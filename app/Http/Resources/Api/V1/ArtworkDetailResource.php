<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ArtistProfile;
use App\Models\Artwork;
use App\Models\ArtworkEdition;
use App\Models\ArtworkOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Fiche d'une œuvre, comme la page /art-creations/{slug} du site : photos, technique, dimensions, année, exemplaires,
 * prix et éditions limitées, certificat, achat (disponible, réservée, offres), livraison et retours, artiste et
 * autres œuvres de l'artiste.
 *
 * @mixin \App\Models\Artwork
 */
class ArtworkDetailResource extends ArtworkResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->provider ? ArtistProfile::forProvider($this->provider) : null;
        $editions = $this->editions->where('is_active', true)->values();
        $sold = $this->status === Artwork::STATUS_SOLD;
        $more = Artwork::where('provider_id', $this->provider_id)->whereKeyNot($this->id)
            ->whereIn('status', [Artwork::STATUS_PUBLISHED, Artwork::STATUS_SOLD])->with(['provider', 'category'])->latest()->take(4)->get();

        return [
            ...parent::toArray($request),
            'description' => $this->cleanText($this->description),
            'images' => collect($this->images ?? [])->filter()->map(fn ($i) => preg_match('#^https?://#i', $i) ? $i : url($i))->values(),
            'size' => [
                'width_cm' => $this->width_cm ? (float) $this->width_cm : null,
                'height_cm' => $this->height_cm ? (float) $this->height_cm : null,
                'depth_cm' => $this->depth_cm ? (float) $this->depth_cm : null,
                'is_large' => $this->isLarge(),
            ],
            'copies' => max(0, (int) $this->stock_quantity),
            'editions' => $editions->map(fn (ArtworkEdition $e) => [
                'id' => $e->id,
                'label' => $e->label,
                'width_cm' => $e->width_cm ? (float) $e->width_cm : null,
                'height_cm' => $e->height_cm ? (float) $e->height_cm : null,
                'price_xof' => (int) $e->price_xof,
                'size' => (int) $e->edition_size,
                'remaining' => $e->remaining(),
            ]),
            'purchase' => [
                'available' => ! $sold && $this->isPurchasable(),
                'original_available' => $this->isAvailable() && ! $this->isReserved(),
                'reserved' => $this->isReserved(),
                'accepts_offers' => (bool) $this->accepts_offers,
                'min_offer_xof' => $this->min_offer_xof ? (int) $this->min_offer_xof : null,
                'layaway_allowed' => (bool) $this->layaway_allowed,
            ],
            'certificate' => [
                'included' => true,
                'number_prefix' => 'TI-ART-',
            ],
            'delivery' => [
                'options' => collect($profile ? $profile->deliveryOptions($this->resource) : [])->map(fn (array $o, string $key) => [
                    'key' => $key,
                    'label' => Str::before($o['label'], ' — '),
                    'fee_xof' => (int) $o['fee'],
                ])->values(),
                'pickup_address' => $profile?->pickup_address,
                'insurance_percent' => (float) ($profile?->insurance_percent ?? 2),
                'returns_days' => $profile?->returns_accepted ? ArtworkOrder::RETURN_DAYS : null,
            ],
            'artist_profile' => $profile ? [
                'slug' => $profile->slug,
                'name' => $profile->display_name,
                'city' => $profile->city,
                'tagline' => $this->cleanText($profile->tagline),
                'bio' => $this->cleanText($profile->bio),
                'photo' => $this->absoluteUrl($profile->photo),
                'accepts_commissions' => (bool) $profile->accepts_commissions,
                'web_url' => route('artist.show', $profile->slug),
            ] : null,
            'others' => ArtworkResource::collection($more)->resolve($request),
        ];
    }
}
