<?php

namespace App\Services\Maps;

use App\Services\Ai\Catalog;
use App\Services\Ai\CatalogItem;
use App\Services\Ai\Geo;

/**
 * « Autour de moi, maintenant » : ce qui est proche et ouvert, trié par temps d'accès, à partir des fiches
 * du site (aucun appel payant à Google : distances calculées localement). Partagé par la page web
 * /autour-de-moi et l'API mobile /api/v1/nearby.
 */
class NearbyFinder
{
    /** Familles affichées : filtre => types du catalogue. */
    public const FILTERS = [
        'all' => [],
        'eat' => ['restaurant'],
        'sleep' => ['accommodation'],
        'visit' => ['site', 'experience', 'event'],
        'leisure' => ['leisure'],
        'move' => ['transport', 'agency'],
    ];

    public const MAX_RESULTS = 60;

    /** Rayons proposés (km) ; l'élargissement automatique passe de l'un au suivant. */
    public const RADII = [2, 5, 10, 25, 50];

    /** En dessous, l'élargissement automatique essaie le rayon suivant. */
    public const MIN_RESULTS = 6;

    private const WALK_KMH = 4.5;

    private const DRIVE_KMH = 25.0; // circulation urbaine (Abidjan)

    /** Détour moyen de la route par rapport à la ligne droite. */
    private const ROAD_FACTOR = 1.3;

    public function __construct(private readonly Catalog $catalog) {}

    /**
     * Lieux à moins de $radius km. Tri "open" : ouverts d'abord, puis les plus proches ; tri "distance" :
     * strictement du plus proche au plus éloigné. À distance égale, les mieux notés. $cityId marque les lieux
     * situés dans la ville de l'utilisateur (in_city), sans exclure les autres.
     *
     * @return array<int, array<string, mixed>>
     */
    public function find(float $lat, float $lng, float $radius, string $filter = 'all', bool $openOnly = false, string $sort = 'open', ?int $cityId = null): array
    {
        $types = self::FILTERS[$filter] ?? [];
        $now = time();
        $candidates = array_values(array_filter($this->catalog->items(), function (CatalogItem $i) use ($types, $now) {
            // Position exacte seulement : une distance calculée depuis le centre-ville serait trompeuse.
            if (! $i->hasGeo() || $i->type === 'provider' || ! ($i->extra['geo_exact'] ?? false)) {
                return false;
            }
            if ($types && ! in_array($i->type, $types, true)) {
                return false;
            }
            if ($i->type === 'event' && $i->endsAt && $i->endsAt < $now) {
                return false;
            }

            return true;
        }));

        $open = new OpenNow;
        $open->preload($candidates);

        $rows = [];
        foreach ($candidates as $i) {
            $km = Geo::km($lat, $lng, $i->lat, $i->lng);
            if ($km === null || $km > $radius) {
                continue;
            }
            $status = $open->status($i);
            if ($openOnly && $status['status'] === OpenNow::CLOSED) {
                continue;
            }
            $road = $km * self::ROAD_FACTOR;
            $rows[] = [
                'key' => $i->key,
                'type' => $i->type,
                'type_label' => __($i->typeLabel),
                'title' => $i->title,
                'category' => $i->category,
                'city' => $i->city,
                'in_city' => $cityId !== null && $i->cityId === $cityId,
                'lat' => $i->lat,
                'lng' => $i->lng,
                'km' => round($km, 2),
                'walk_min' => (int) max(1, round($road / self::WALK_KMH * 60)),
                'drive_min' => (int) max(1, round($road / self::DRIVE_KMH * 60)),
                'open' => $status['status'],
                'until' => $status['until'],
                'rating' => $i->ratingCount > 0 ? round($i->rating, 1) : null,
                'price' => $i->price,
                'verified' => $i->verified,
                'url' => $i->url,
                'image' => $i->image,
                'directions' => 'https://www.google.com/maps/dir/?'.http_build_query(['api' => 1, 'origin' => "$lat,$lng", 'destination' => "{$i->lat},{$i->lng}"]),
            ];
        }

        $rank = [OpenNow::OPEN => 0, OpenNow::UNKNOWN => 1, OpenNow::CLOSED => 2];
        usort($rows, $sort === 'distance'
            ? fn ($a, $b) => [$a['km'], -($a['rating'] ?? 0)] <=> [$b['km'], -($b['rating'] ?? 0)]
            : fn ($a, $b) => [$rank[$a['open']], $a['km'], -($a['rating'] ?? 0)] <=> [$rank[$b['open']], $b['km'], -($b['rating'] ?? 0)]);

        return array_slice($rows, 0, self::MAX_RESULTS);
    }

    /**
     * Comme find(), mais si $widen et trop peu de lieux, essaie les rayons suivants (RADII) jusqu'à 50 km.
     *
     * @return array{places: array<int, array<string, mixed>>, radius: float}
     */
    public function explore(float $lat, float $lng, float $radius, string $filter = 'all', bool $openOnly = false, bool $widen = false, string $sort = 'distance', ?int $cityId = null): array
    {
        $places = $this->find($lat, $lng, $radius, $filter, $openOnly, $sort, $cityId);
        if ($widen) {
            foreach (self::RADII as $r) {
                if (count($places) >= self::MIN_RESULTS) {
                    break;
                }
                if ($r > $radius) {
                    $radius = (float) $r;
                    $places = $this->find($lat, $lng, $radius, $filter, $openOnly, $sort, $cityId);
                }
            }
        }

        return ['places' => $places, 'radius' => $radius];
    }

    /** Villes actives ayant des coordonnées : point de départ quand la position n'est pas partagée. */
    public function cities(): array
    {
        return collect($this->catalog->cities())->filter(fn ($c) => ! empty($c['lat']) && ! empty($c['lng']))->values()->all();
    }
}
