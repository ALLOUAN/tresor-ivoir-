<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ArtistProfile;
use App\Models\Artwork;
use App\Models\Review;
use App\Services\TextMessenger;
use App\Support\HomeSectorShowcase;
use Illuminate\Http\Request;

/**
 * Fiche d'un établissement pour l'application : les données de la carte (EstablishmentResource) et celles de la fiche
 * du site — photos, présentation, équipements, adresse, note détaillée, derniers avis.
 */
class EstablishmentDetailResource extends EstablishmentResource
{
    /** Avis affichés sur la fiche (les suivants : /reviews), comme sur le site. */
    public const LATEST_REVIEWS = 5;

    public function toArray(Request $request): array
    {
        $e = $this->resource;
        $provider = $e->provider;

        $detail = $e instanceof ArtistProfile ? [
            'photos' => $this->artistPhotos($e),
            'summary' => self::text($e->tagline),
            'description' => self::text(trim($e->bio."\n\n".$e->statement)),
            'facilities' => [],
            'address' => null,
            'latitude' => null,
            'longitude' => null,
        ] : [
            'photos' => array_values(array_filter(array_map(fn ($u) => $this->absoluteUrl($u), HomeSectorShowcase::photos($e)))),
            'summary' => self::text($e->localized('short_description')),
            'description' => self::text($e->localized('description')),
            'facilities' => collect($e->amenities ?? [])
                ->filter(fn ($a) => is_array($a) && filled($a['label'] ?? null))
                ->map(fn ($a) => ['label' => trim($a['label']), 'icon' => self::icon($a['icon'] ?? null)])
                ->values()->all(),
            'address' => self::address($e->adresse, $e->quartier),
            'latitude' => $e->latitude ? (float) $e->latitude : null,
            'longitude' => $e->longitude ? (float) $e->longitude : null,
        ];

        $reviews = $provider ? $provider->approvedReviews() : null;

        // Contact affiché sur la fiche du site : téléphone de l'établissement (jamais celui du compte prestataire).
        // Format international (+225 ajouté à un numéro ivoirien à 10 chiffres) pour l'appel et WhatsApp.
        $phone = $e instanceof ArtistProfile ? null : (filled($e->phone) ? trim($e->phone) : null);
        $e164 = app(TextMessenger::class)->normalize($phone);

        // La fiche complète remplace les champs courts de la carte (description, etc.).
        return array_merge(parent::toArray($request), $detail, [
            'phone' => $e164 ? $phone : null,
            'phone_e164' => $e164,
            // WhatsApp : mobiles seulement (Côte d'Ivoire : 01, 05, 07 ; fixes 21, 25, 27 exclus) ; autres pays : proposé.
            'whatsapp_url' => $e164 && (! str_starts_with($e164, '+225') || preg_match('/^\+2250[157]\d{8}$/', $e164)) ? 'https://wa.me/'.ltrim($e164, '+') : null,
            'rating_details' => $reviews ? self::ratingDetails($provider->approvedReviews()) : null,
            'latest_reviews' => $reviews
                ? ReviewResource::collection($reviews->with(['user:id,first_name', 'reply'])->latest()->latest('id')->take(self::LATEST_REVIEWS)->get())->resolve($request)
                : [],
        ]);
    }

    /** Adresse puis quartier, sans répéter le quartier déjà écrit dans l'adresse. */
    private static function address(?string $street, ?string $district): ?string
    {
        $street = trim((string) $street);
        $district = trim((string) $district);
        if ($district !== '' && mb_stripos($street, $district) === false) {
            $street = $street === '' ? $district : $street.', '.$district;
        }

        return $street === '' ? null : $street;
    }

    /** Moyennes des notes détaillées (qualité, prix, accueil, propreté) ; null si aucun avis ne les donne. */
    private static function ratingDetails($query): ?array
    {
        $avg = $query->toBase()->selectRaw('avg(rating_quality) q, avg(rating_price) p, avg(rating_welcome) w, avg(rating_clean) c')->first();
        $out = array_map(fn ($v) => $v === null ? null : round((float) $v, 1), ['quality' => $avg->q, 'price' => $avg->p, 'welcome' => $avg->w, 'clean' => $avg->c]);

        return array_filter($out, fn ($v) => $v !== null) ? $out : null;
    }

    /** Photos d'un artiste : portrait, atelier, puis la première image de chaque œuvre visible. */
    private function artistPhotos(ArtistProfile $a): array
    {
        $works = Artwork::where('provider_id', $a->provider_id)->whereIn('status', [Artwork::STATUS_PUBLISHED, Artwork::STATUS_SOLD])
            ->orderByRaw("status = 'sold'")->latest()->limit(12)->get()->map(fn ($w) => $w->images[0] ?? null);

        return collect([$a->photo ?: $a->provider?->logo_url, $a->studio_photo])->merge($works)
            ->filter()->map(fn ($u) => $this->absoluteUrl($u))->unique()->values()->all();
    }

    /** Texte simple (le site les affiche échappés) : balises retirées, espaces superflus réduits. */
    private static function text(?string $s): ?string
    {
        $t = trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n{3,}/", "\n\n", strip_tags(html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8')))));

        return $t === '' ? null : $t;
    }

    /** « fas fa-wifi » → « wifi » : nom d'icône Font Awesome, l'application choisit le pictogramme (générique sinon). */
    private static function icon(?string $class): ?string
    {
        return preg_match('/\bfa-(?!solid\b|regular\b|brands\b)([a-z0-9-]+)/', (string) $class, $m) ? $m[1] : null;
    }
}
