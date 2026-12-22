<?php

namespace App\Support;

use App\Models\Accommodation;
use App\Models\LeisureVenue;
use App\Models\ProviderCategory;
use App\Models\Restaurant;
use App\Models\TouristExperience;
use App\Models\TransportCompany;
use App\Models\TravelAgency;
use Illuminate\Support\Collection;

/**
 * Vitrine de la section Annuaire de la page d'accueil : pour chaque secteur, les
 * établissements tels qu'ils apparaissent sur la page de listing du secteur
 * (/residences-hotels, /restaurants, /experiences-touristiques, /agences-voyages,
 * /loisirs-culture, /transports) — mêmes modèles, mêmes liens vers les pages dédiées.
 */
class HomeSectorShowcase
{
    /** slug de catégorie racine => configuration du secteur. */
    private const SECTORS = [
        'hotels' => ['model' => Accommodation::class, 'show' => 'accommodations.show', 'page' => 'accommodations.rooms', 'index' => 'accommodations.index', 'icon' => 'fa-hotel', 'cta' => 'Voir les chambres'],
        'restaurants' => ['model' => Restaurant::class, 'show' => 'restaurant.show', 'page' => 'restaurant.menu', 'index' => 'restaurant.index', 'icon' => 'fa-utensils', 'cta' => 'Voir la carte'],
        'sites-touristiques' => ['model' => TouristExperience::class, 'show' => 'tourist-experience.show', 'page' => 'tourist-experience.activities', 'index' => 'tourist-experience.index', 'icon' => 'fa-mountain-sun', 'cta' => 'Voir les activités'],
        'agences-voyages' => ['model' => TravelAgency::class, 'show' => 'travel-agency.show', 'page' => 'travel-agency.tours', 'index' => 'travel-agency.index', 'icon' => 'fa-plane-departure', 'cta' => 'Voir les circuits'],
        'loisirs-culture' => ['model' => LeisureVenue::class, 'show' => 'leisure.show', 'page' => 'leisure.activities', 'index' => 'leisure.index', 'icon' => 'fa-masks-theater', 'cta' => 'Voir les activités'],
        'transports' => ['model' => TransportCompany::class, 'show' => 'transport-company.show', 'page' => 'transport-company.offers', 'index' => 'transport-company.index', 'icon' => 'fa-van-shuttle', 'cta' => 'Voir les offres'],
    ];

    /**
     * @param  Collection<int, ProviderCategory>  $roots  catégories racine affichées en onglets
     * @param  int|null  $limit  nombre d'établissements par secteur ; `null` = tous (page dédiée « tous les établissements »)
     * @return array<string, array{items: Collection, index_url: string}>  indexé par slug de catégorie
     */
    /**
     * Photos d'un établissement, sans doublon : galerie (ordre choisi) puis couverture.
     * La vignette est exclue : c'est une copie réduite de la couverture.
     * La première illustre la carte, la deuxième apparaît au survol.
     *
     * @return list<string>
     */
    public static function photos($e): array
    {
        return collect($e->media->sortBy('sort_order'))
            // « image » (table media) ou « photo » (galerie des hébergements) ; les vidéos sont exclues.
            ->filter(fn ($m) => in_array($m->type ?? 'image', ['image', 'photo'], true))
            ->pluck('url')
            ->push($e->cover_image ?? null)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Établissements (prestataires) favoris du visiteur connecté, une seule requête par page.
     *
     * @return list<int>
     */
    public static function favoriteProviderIds(): array
    {
        return self::favoriteIds(\App\Models\Provider::class);
    }

    /** @return list<int> */
    public static function favoriteIds(string $modelClass): array
    {
        static $cache = [];
        $key = auth()->id().'|'.$modelClass;

        return $cache[$key] ??= auth()->user()?->role === 'visitor'
            ? \App\Models\VisitorFavorite::where('user_id', auth()->id())
                ->where('favoritable_type', $modelClass)
                ->pluck('favoritable_id')->map(fn ($id) => (int) $id)->all()
            : [];
    }

    private static function defaultFreeCancellationDays(): int
    {
        return once(function () {
            $v = \App\Models\PaymentSetting::where('key', 'free_cancellation_days')->value('value');

            return $v !== null && $v !== '' ? (int) $v : \App\Models\Reservation::DEFAULT_FREE_CANCELLATION_DAYS;
        });
    }

    /**
     * Données d'une carte d'établissement (partials.home-sector-card), pour l'accueil comme pour
     * les pages de liste de chaque secteur. $sectorSlug : clé de self::SECTORS (hotels, restaurants…).
     *
     * @return array<string, mixed>
     */
    public static function card($e, string $sectorSlug, ?string $sectorName = null): array
    {
        $cfg = self::SECTORS[$sectorSlug];
        $isStay = $cfg['model'] === Accommodation::class;

        return [
            'name' => $e->name,
            'url' => route($cfg['page'], $e->slug),
            'image' => self::photos($e)[0] ?? $e->thumbnail,
            'hover_image' => self::photos($e)[1] ?? null,
            'photo_count' => count(self::photos($e)),
            'stars' => $isStay && (int) $e->stars > 0 ? (int) $e->stars : null,
            'amenities' => collect($e->amenities ?? [])->filter(fn ($a) => ! empty($a['label']))->values(),
            'cta' => __($cfg['cta']),
            'provider_id' => $e->provider_id,
            'reviews' => (int) ($e->provider?->rating_count ?? 0),
            'response_badge' => $e->provider?->responseBadge(),
            // Annulation gratuite : hébergements réservables en ligne (prix connu), selon le délai de la fiche ou de la plateforme.
            'free_cancellation' => $isStay && $e->starting_price_xof
                && ($e->free_cancellation_days ?? self::defaultFreeCancellationDays()) > 0,
            'map_url' => $e->latitude && $e->longitude
                ? 'https://www.google.com/maps/dir/?api=1&destination='.$e->latitude.','.$e->longitude
                : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(trim($e->name.' '.($e->city?->name ?? '').' Côte d\'Ivoire')),
            'location' => trim(($e->city?->name ?? '').($e->city?->region_administrative ? ' · '.$e->city->region_administrative : '')),
            'badge' => $isStay ? $e->type_label : null,
            'description' => $isStay ? null : (method_exists($e, 'localized') ? $e->localized('short_description') : $e->short_description),
            'price' => $isStay ? $e->starting_price_xof : null,
            'rating' => $e->provider?->rating_avg ? (float) $e->provider->rating_avg : null,
            'verified' => (bool) ($e->provider?->is_verified),
            'icon' => $cfg['icon'],
            'sector' => $sectorName,
        ];
    }

    /**
     * Secteurs qui ont une page de liste dédiée (clés de self::SECTORS, slug de catégorie racine).
     *
     * @return list<string>
     */
    public static function sectorSlugs(): array
    {
        return array_keys(self::SECTORS);
    }

    /**
     * Établissements actifs d'un secteur, dans l'ordre des pages de liste (mis en avant, puis les plus consultés) ;
     * null pour un secteur sans page dédiée. Partagé par l'accueil, « Tous nos établissements » et l'API mobile.
     */
    public static function query(string $sectorSlug): ?\Illuminate\Database\Eloquent\Builder
    {
        $cfg = self::SECTORS[$sectorSlug] ?? null;
        if (! $cfg) {
            return null;
        }

        /** @var class-string<\Illuminate\Database\Eloquent\Model> $model */
        $model = $cfg['model'];

        return $model::active()
            ->with(['city', 'provider', 'media'])
            ->orderByDesc('is_featured')
            ->orderByDesc('views_count')
            ->orderBy('id');
    }

    /** Secteur d'un établissement (clé de self::SECTORS), d'après son modèle ; null si aucun. */
    public static function sectorOf(object $e): ?string
    {
        foreach (self::SECTORS as $slug => $cfg) {
            if ($e instanceof $cfg['model']) {
                return $slug;
            }
        }

        return null;
    }

    /** Page de l'établissement sur le site (fiche), à ne pas confondre avec la page d'action de la carte (chambres, carte…). */
    public static function showUrl($e, string $sectorSlug): string
    {
        return route(self::SECTORS[$sectorSlug]['show'], $e->slug);
    }

    public static function build(Collection $roots, ?int $limit = 4): array
    {
        $out = [];

        foreach ($roots as $root) {
            $cfg = self::SECTORS[$root->slug] ?? null;
            if (! $cfg) {
                continue;
            }

            $items = self::query($root->slug)
                ->when($limit !== null, fn ($q) => $q->limit($limit))
                ->get()
                ->map(fn ($e) => self::card($e, $root->slug, $root->name_fr));

            $out[$root->slug] = [
                'items' => $items,
                'index_url' => route($cfg['index']),
            ];
        }

        return $out;
    }

    /** Secteurs en onglets de la section Annuaire de l'accueil (site et application) : 6 catégories racine actives. */
    public static function homeRoots(): Collection
    {
        return \Illuminate\Support\Facades\Schema::hasTable('provider_categories')
            ? ProviderCategory::where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->limit(6)->get()
            : collect();
    }

    /**
     * Comme build(), mais avec les OFFRES de chaque secteur au lieu des établissements : chambres
     * (hôtels), plats (restaurants), activités (sites et loisirs), circuits (agences), trajets
     * (transports). Une offre par établissement d'abord, puis la suivante, pour varier les adresses.
     *
     * @return array<string, array{items: Collection, index_url: string}>
     */
    public static function buildOffers(Collection $roots, int $limit = 4): array
    {
        $out = [];
        foreach ($roots as $root) {
            $cfg = self::SECTORS[$root->slug] ?? null;
            if (! $cfg) {
                continue;
            }
            $out[$root->slug] = [
                'items' => self::offerCards($root->slug, $root->name_fr, $limit),
                'index_url' => route($cfg['index']),
            ];
        }

        return $out;
    }

    /** @return Collection<int, array<string, mixed>> */
    private static function offerCards(string $slug, string $sectorName, int $limit): Collection
    {
        $places = self::query($slug)->limit(30)->get();
        $perPlace = [];

        if ($slug === 'hotels') {
            foreach ($places as $place) {
                $perPlace[] = collect($place->room_types ?? [])
                    ->filter(fn ($r) => ! empty($r['name']))
                    ->map(fn ($r, $i) => self::offerCard($place, $slug, $sectorName, [
                        'name' => $r['name'],
                        'url' => route('accommodations.rooms', $place->slug).'#chambre-'.(\Illuminate\Support\Str::slug($r['name']) ?: $i),
                        'images' => (array) ($r['photos'] ?? []),
                        'badge' => __('Chambre'),
                        'description' => collect([
                            ! empty($r['max_adults']) ? trans_choice(':count adulte|:count adultes', (int) $r['max_adults']) : null,
                            ! empty($r['area_m2']) ? $r['area_m2'].' m²' : null,
                        ])->filter()->implode(' · '),
                        'price' => (int) ($r['price_xof'] ?? 0) ?: null,
                        'price_unit' => __('/ nuit'),
                        'cta' => __('Réserver'),
                    ]))->values();
            }
        } else {
            [$model, $badge, $cta] = match ($slug) {
                'restaurants' => [\App\Models\MenuItem::class, __('Plat'), __('Voir la carte')],
                'agences-voyages' => [\App\Models\TourPackage::class, __('Circuit'), __('Voir le circuit')],
                'transports' => [\App\Models\TransportOffer::class, __('Trajet'), __('Réserver')],
                default => [\App\Models\Activity::class, __('Activité'), __('Réserver')],
            };
            $byProvider = $model::query()
                ->whereIn('provider_id', $places->pluck('provider_id')->filter()->unique())
                ->where('is_available', true)
                ->when($slug === 'restaurants', fn ($q) => $q->with('category'))
                ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')
                ->get()->groupBy('provider_id');

            foreach ($places as $place) {
                $perPlace[] = ($byProvider[$place->provider_id] ?? collect())->map(fn ($o) => self::offerCard($place, $slug, $sectorName, [
                    'name' => $o->name,
                    'url' => match ($slug) {
                        'restaurants' => route('restaurant.menu', $place->slug),
                        'agences-voyages' => $o->slug ? route('travel-agency.tour', [$place->slug, $o->slug]) : route('travel-agency.tours', $place->slug),
                        'transports' => $o->slug ? route('transport-offer.show', $o->slug) : route('transport-company.offers', $place->slug),
                        default => $o->slug ? route('activity.show', $o->slug) : route(self::SECTORS[$slug]['page'], $place->slug),
                    },
                    'images' => (array) ($o->images ?? []),
                    'badge' => $badge,
                    'description' => match ($slug) {
                        'restaurants' => $o->category?->name_fr ?: \Illuminate\Support\Str::limit((string) $o->description, 70),
                        'agences-voyages' => collect([$o->duration_days ? trans_choice(':count jour|:count jours', (int) $o->duration_days) : null, \Illuminate\Support\Str::limit((string) ($o->summary ?: $o->description), 60)])->filter()->implode(' · '),
                        'transports' => $o->route_from && $o->route_to ? $o->route_from.' → '.$o->route_to : \Illuminate\Support\Str::limit((string) $o->description, 70),
                        default => collect([$o->duration_minutes ? self::duration((int) $o->duration_minutes) : null, \Illuminate\Support\Str::limit((string) $o->description, 60)])->filter()->implode(' · '),
                    },
                    'price' => (int) ($o->price_xof ?? 0) ?: null,
                    'price_unit' => match ($slug) {
                        'restaurants', 'transports' => '',
                        default => __('/ pers.'),
                    },
                    'cta' => $cta,
                ]))->values();
            }
        }

        // Tourniquet : 1re offre de chaque établissement, puis la 2e, etc.
        $picked = collect();
        $rounds = collect($perPlace)->map->count()->max() ?? 0;
        for ($round = 0; $round < $rounds && $picked->count() < $limit; $round++) {
            foreach ($perPlace as $offers) {
                if ($picked->count() < $limit && ($o = $offers->get($round)) !== null) {
                    $picked->push($o);
                }
            }
        }

        return $picked;
    }

    /** Carte d'offre : celle de l'établissement (lieu, note, itinéraire), avec le nom, la photo et le prix de l'offre. */
    private static function offerCard($place, string $slug, string $sectorName, array $offer): array
    {
        $base = self::card($place, $slug, $sectorName);
        $images = collect($offer['images'])->filter(fn ($u) => is_string($u) && $u !== '')->values();

        return array_merge($base, [
            'name' => $offer['name'],
            'url' => $offer['url'],
            'image' => $images[0] ?? $base['image'],
            'hover_image' => $images[1] ?? null,
            'photo_count' => $images->count(),
            'stars' => null,
            'amenities' => collect(),
            'badge' => $offer['badge'],
            'description' => $offer['description'] !== '' ? $offer['description'] : null,
            'price' => $offer['price'],
            'price_unit' => $offer['price_unit'],
            'cta' => $offer['cta'],
            'free_cancellation' => false,
            'provider_id' => null, // le favori porte sur un établissement, pas sur une offre
            // « Chez Pullman Abidjan · Abidjan »
            // (pas de « Chez Chez Fatou » quand le nom commence déjà par « Chez »)
            'location' => trim((preg_match('/^chez\b/iu', $place->name) ? $place->name : __('Chez :name', ['name' => $place->name])).($place->city?->name ? ' · '.$place->city->name : '')),
        ]);
    }

    private static function duration(int $minutes): string
    {
        return $minutes < 60 ? $minutes.' min' : intdiv($minutes, 60).' h'.($minutes % 60 ? ' '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT) : '');
    }

    /**
     * Vue « Tous » : mélange de tous les secteurs en tourniquet — d'abord l'établissement
     * mis en avant de chaque secteur, puis le suivant de chacun, etc., jusqu'à $count cartes.
     *
     * @param  array<string, array{items: Collection, index_url: string}>  $showcase
     * @return Collection<int, array<string, mixed>>
     */
    public static function featured(array $showcase, int $count = 8): Collection
    {
        $picked = collect();
        $rounds = collect($showcase)->map(fn (array $s) => $s['items']->count())->max() ?? 0;

        for ($round = 0; $round < $rounds && $picked->count() < $count; $round++) {
            foreach ($showcase as $sector) {
                $item = $sector['items']->get($round);
                if ($item !== null && $picked->count() < $count) {
                    $picked->push($item);
                }
            }
        }

        return $picked->values();
    }
}
