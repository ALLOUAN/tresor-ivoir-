<?php

namespace App\Support;

use App\Models\Accommodation;
use App\Models\Activity;
use App\Models\ArtistProfile;
use App\Models\Artwork;
use App\Models\MenuItem;
use App\Models\TourPackage;
use App\Models\TransportOffer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Ce que propose un établissement, selon son secteur — chambres (hébergement), carte (restaurant), activités (sites
 * et loisirs), circuits (agence), offres (transport), œuvres (artiste) — sous une forme commune pour l'application :
 * groupes (catégories) d'articles avec nom, description, prix et son unité, photo, faits courts, étiquettes, lien du
 * site. Mêmes éléments et même ordre que les pages dédiées du site (/chambres, /carte, /activites, /circuits, /offres).
 */
class EstablishmentCatalog
{
    /** Nature du catalogue par secteur (l'application choisit le titre de l'onglet). */
    public const KINDS = [
        'hotels' => 'rooms', 'restaurants' => 'menu', 'sites-touristiques' => 'activities', 'loisirs-culture' => 'activities',
        'agences-voyages' => 'tours', 'transports' => 'offers', 'art-creations' => 'works',
    ];

    /** @return array{kind: string, total: int, web_url: string, groups: list<array{name: ?string, items: list<array>}>} */
    public static function for(Model $e, string $sector): array
    {
        $kind = self::KINDS[$sector] ?? 'offers';
        $groups = match ($kind) {
            'rooms' => self::rooms($e),
            'menu' => self::grouped($e->provider?->menuItems()->where('is_available', true)->with('category')->get()
                ->sortBy([
                    fn ($a, $b) => ($a->category?->sort_order ?? PHP_INT_MAX) <=> ($b->category?->sort_order ?? PHP_INT_MAX),
                    fn ($a, $b) => (string) $a->category?->name_fr <=> (string) $b->category?->name_fr,
                    fn ($a, $b) => (int) $a->sort_order <=> (int) $b->sort_order,
                    fn ($a, $b) => strcasecmp($a->name, $b->name),
                ]), fn (MenuItem $m) => self::dish($m, $e)),
            'activities' => self::grouped($e->provider?->activities()->where('is_available', true)->with('category')->orderBy('sort_order')->get(), fn (Activity $a) => self::activity($a)),
            'tours' => self::grouped($e->provider?->tourPackages()->where('is_available', true)->with('category')->orderBy('sort_order')->get(), fn (TourPackage $t) => self::tour($t, $e)),
            'offers' => self::grouped($e->provider?->transportOffers()->where('is_available', true)->with('category')->orderBy('sort_order')->get(), fn (TransportOffer $o) => self::offer($o)),
            'works' => self::works($e),
        };

        return [
            'kind' => $kind,
            'total' => array_sum(array_map(fn ($g) => count($g['items']), $groups)),
            'web_url' => self::pageUrl($e, $sector),
            'groups' => $groups,
        ];
    }

    /** Page dédiée du site (liste complète, réservation). */
    private static function pageUrl(Model $e, string $sector): string
    {
        return match ($sector) {
            'hotels' => route('accommodations.rooms', $e->slug),
            'restaurants' => route('restaurant.menu', $e->slug),
            'sites-touristiques' => route('tourist-experience.activities', $e->slug),
            'loisirs-culture' => route('leisure.activities', $e->slug),
            'agences-voyages' => route('travel-agency.tours', $e->slug),
            'transports' => route('transport-company.offers', $e->slug),
            default => route('artist.show', $e->slug),
        };
    }

    /** Articles regroupés par catégorie traduite (« Autres » sans catégorie), dans l'ordre reçu. */
    private static function grouped(?Collection $items, callable $map): array
    {
        if (! $items || $items->isEmpty()) {
            return [];
        }

        return $items->groupBy(fn ($i) => $i->category ? ($i->category->localized('name') ?: $i->category->name_fr) : __('Autres'))
            ->map(fn (Collection $g, string $name) => ['name' => $name, 'items' => $g->map($map)->values()->all()])
            ->values()->all();
    }

    private static function item(string $id, string $name, ?string $description, ?int $price, ?string $unit, ?string $image, array $facts, array $tags, string $webUrl, bool $featured = false, ?string $bookingKey = null): array
    {
        $text = trim(strip_tags(html_entity_decode((string) $description, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return [
            'id' => $id,
            'name' => trim($name),
            'description' => $text === '' ? null : $text,
            'price' => $price && $price > 0 ? $price : null,
            'price_unit' => $price && $price > 0 ? $unit : null,
            'image' => self::url($image),
            'facts' => array_values(array_filter($facts, fn ($f) => filled($f))),
            'tags' => array_values(array_filter(array_map(fn ($t) => is_string($t) ? trim($t) : null, $tags), fn ($t) => filled($t))),
            'featured' => $featured,
            'web_url' => $webUrl,
            // Chambre réservable dans l'application (tarif défini) : clé pour /stays/{slug}/availability et /quote.
            'booking_key' => $bookingKey,
        ];
    }

    private static function url(?string $u): ?string
    {
        if (! filled($u)) {
            return null;
        }

        return preg_match('#^https?://#i', $u) ? $u : url($u);
    }

    /** Premier visuel d'une liste d'images (chaînes ou objets { url }). */
    private static function firstImage(mixed $images): ?string
    {
        $first = is_array($images) ? (array_values($images)[0] ?? null) : null;

        return is_array($first) ? ($first['url'] ?? $first['path'] ?? null) : $first;
    }

    private static function rooms(Accommodation $a): array
    {
        $items = collect($a->room_types ?? [])->filter(fn ($r) => is_array($r) && filled($r['name'] ?? null))->values()
            ->map(function (array $r, int $i) use ($a) {
                $adults = (int) ($r['max_adults'] ?? 0);
                $children = (int) ($r['max_children'] ?? 0);
                $guests = $adults > 0 ? self::count($adults, ':count adulte', ':count adultes').($children > 0 ? ' · '.self::count($children, ':count enfant', ':count enfants') : '') : null;

                return self::item(
                    'room-'.$i, $r['name'], $r['description'] ?? null, isset($r['price_xof']) ? (int) $r['price_xof'] : null, 'night',
                    self::firstImage($r['photos'] ?? null) ?? ($r['thumbnail'] ?? null),
                    [$guests, ! empty($r['area_m2']) ? $r['area_m2'].' m²' : null, is_string($r['beds'] ?? null) ? $r['beds'] : null],
                    is_array($r['amenities'] ?? null) ? $r['amenities'] : [],
                    // Même lien que le bouton « Réserver » de la page des chambres : fiche, chambre choisie.
                    route('accommodations.show', $a->slug).'?room='.rawurlencode($r['name']).'#booking-module',
                    false,
                    (int) ($r['price_xof'] ?? 0) > 0 ? (string) ($r['id'] ?? $r['name']) : null,
                );
            })->all();

        return $items ? [['name' => null, 'items' => $items]] : [];
    }

    private static function dish(MenuItem $m, Model $restaurant): array
    {
        return self::item('dish-'.$m->id, $m->name, $m->description, $m->price_xof, 'item', self::firstImage($m->images), [], [], route('restaurant.menu', $restaurant->slug), (bool) $m->is_featured);
    }

    private static function activity(Activity $a): array
    {
        $facts = [
            $a->duration_minutes ? self::duration((int) $a->duration_minutes) : null,
            $a->max_participants ? __('Jusqu\'à :n personnes', ['n' => $a->max_participants]) : null,
            $a->min_age ? __('Dès :n ans', ['n' => $a->min_age]) : null,
        ];

        return self::item('activity-'.$a->id, $a->name, $a->description, $a->price_xof, 'person', self::firstImage($a->images), $facts, [], route('activity.show', $a->slug), (bool) $a->is_featured);
    }

    private static function tour(TourPackage $t, Model $agency): array
    {
        $facts = [
            $t->duration_days ? self::count($t->duration_days, ':count jour', ':count jours') : null,
            $t->max_participants ? __('Jusqu\'à :n personnes', ['n' => $t->max_participants]) : null,
        ];

        return self::item('tour-'.$t->id, $t->name, $t->summary ?: $t->description, $t->price_xof, 'person', self::firstImage($t->images), $facts, [], route('travel-agency.tour', [$agency->slug, $t->slug]), (bool) $t->is_featured);
    }

    private static function offer(TransportOffer $o): array
    {
        $facts = [
            filled($o->route_from) && filled($o->route_to) ? $o->route_from.' → '.$o->route_to : null,
            $o->trip_minutes ? self::duration((int) $o->trip_minutes) : null,
            $o->max_passengers ? __('Jusqu\'à :n passagers', ['n' => $o->max_passengers]) : null,
        ];

        return self::item('offer-'.$o->id, $o->name, $o->description, $o->price_xof ?: $o->minimum_xof, 'trip', self::firstImage($o->images), $facts, [], route('transport-offer.show', $o->slug), (bool) $o->is_featured);
    }

    private static function works(ArtistProfile $a): array
    {
        $items = Artwork::where('provider_id', $a->provider_id)->whereIn('status', [Artwork::STATUS_PUBLISHED, Artwork::STATUS_SOLD])
            ->orderByRaw("status = 'sold'")->latest()->get()
            ->map(fn (Artwork $w) => self::item(
                'work-'.$w->id, $w->title, $w->description, $w->status === Artwork::STATUS_SOLD ? null : $w->price_xof, 'item', self::firstImage($w->images),
                [$w->medium, $w->dimensions, $w->year_created ? (string) $w->year_created : null, $w->status === Artwork::STATUS_SOLD ? __('Vendue') : null],
                [], route('art.show', $w->slug), (bool) $w->is_featured,
            ))->all();

        return $items ? [['name' => null, 'items' => $items]] : [];
    }

    /** Singulier ou pluriel explicites (trans_choice retomberait sur l'anglais pour une clé absente). */
    private static function count(int $n, string $one, string $many): string
    {
        return __($n > 1 ? $many : $one, ['count' => $n]);
    }

    /** « 45 min », « 2 h », « 1 h 30 ». */
    private static function duration(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h === 0 ? $m.' min' : ($m === 0 ? $h.' h' : $h.' h '.str_pad((string) $m, 2, '0', STR_PAD_LEFT));
    }
}
