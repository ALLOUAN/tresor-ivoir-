<?php

namespace App\Services\Maps;

use App\Services\Ai\Catalog;
use App\Services\Ai\Geo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * « Où suis-je ? » à partir des coordonnées GPS : ville du site, quartier ou commune, région,
 * et villes voisines. Deux sources :
 *  - Google Geocoding (clé serveur, facultatif) pour le quartier et la commune réels ;
 *  - repli local, gratuit et toujours disponible : la ville du site la plus proche.
 * Le résultat Google est mis en cache 30 jours par position arrondie à ~100 m.
 */
class ReverseGeocoder
{
    private const ENDPOINT = 'https://maps.googleapis.com/maps/api/geocode/json';

    /** Au-delà, la ville la plus proche n'est plus « votre ville » (on est entre deux villes). */
    private const CITY_MAX_KM = 35.0;

    /** Villes voisines proposées autour de la position. */
    private const NEIGHBOUR_MAX_KM = 90.0;

    public function __construct(private readonly Catalog $catalog) {}

    /**
     * @return array{city: ?array{id: int, name: string, lat: float, lng: float, km: float}, locality: ?string, commune: ?string,
     *               area: ?string, label: string, source: string, nearby_cities: array<int, array{id: int, name: string, lat: float, lng: float, km: float}>}
     */
    public function locate(float $lat, float $lng, bool $useGoogle = true, string $language = 'fr'): array
    {
        $cities = [];
        foreach ($this->catalog->cities() as $c) {
            if (empty($c['lat']) || empty($c['lng'])) {
                continue;
            }
            $cities[] = ['id' => (int) $c['id'], 'name' => $c['name'], 'lat' => (float) $c['lat'], 'lng' => (float) $c['lng'],
                'km' => round((float) Geo::km($lat, $lng, (float) $c['lat'], (float) $c['lng']), 1)];
        }
        usort($cities, fn ($a, $b) => $a['km'] <=> $b['km']);

        $google = $useGoogle ? $this->google($lat, $lng, $language) : null;

        // Ville du site : celle que Google nomme si elle existe sur le site, sinon la plus proche (si assez proche).
        $city = null;
        if ($google) {
            foreach ([$google['city'] ?? null, $google['commune'] ?? null, $google['locality'] ?? null, $google['area'] ?? null] as $name) {
                if ($name && ($match = $this->matchCity($cities, $name))) {
                    $city = $match;
                    break;
                }
            }
        }
        if (! $city && $cities && $cities[0]['km'] <= self::CITY_MAX_KM) {
            $city = $cities[0];
        }

        $neighbours = array_values(array_filter($cities, fn ($c) => (! $city || $c['id'] !== $city['id']) && $c['km'] <= self::NEIGHBOUR_MAX_KM));

        // « Riviera 3, Cocody, Abidjan » ; « Cocody, Abidjan » ; « Grand-Bassam ».
        $commune = $google['commune'] ?? null;
        $locality = $google['locality'] ?? null;
        $parts = array_values(array_unique(array_filter([$locality, $commune, $google['city'] ?? ($city['name'] ?? null)])));
        $label = $parts ? implode(', ', $parts) : ($city['name'] ?? ($google['area'] ?? ''));

        return [
            'city' => $city,
            'locality' => $locality,
            'commune' => $commune,
            'area' => $google['area'] ?? null,
            'label' => $label,
            'source' => $google ? 'google' : 'local',
            'nearby_cities' => array_slice($neighbours, 0, 3),
        ];
    }

    /** Correspondance souple : « Grand Bassam » = « Grand-Bassam », sans accents ni casse. */
    private function matchCity(array $cities, string $name): ?array
    {
        $n = Str::slug($name);
        foreach ($cities as $c) {
            if (Str::slug($c['name']) === $n) {
                return $c;
            }
        }

        return null;
    }

    /** @return array{locality: ?string, commune: ?string, city: ?string, area: ?string}|null */
    private function google(float $lat, float $lng, string $language): ?array
    {
        $key = config('services.google_maps.server_key');
        if (! filled($key)) {
            return null;
        }

        $cacheKey = 'geocode-rev:'.round($lat, 3).','.round($lng, 3).':'.$language;
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached ?: null; // [] = Google n'a rien trouvé : pas de nouvel appel pendant la durée du cache
        }

        try {
            $response = Http::timeout(4)->get(self::ENDPOINT, ['latlng' => "$lat,$lng", 'language' => $language, 'key' => $key]);
        } catch (Throwable $e) {
            Log::warning('Google Geocoding injoignable', ['error' => $e->getMessage()]);

            return null;
        }

        $status = $response->json('status');
        if ($response->failed() || ! in_array($status, ['OK', 'ZERO_RESULTS'], true)) {
            // REQUEST_DENIED : API Geocoding non activée pour la clé. Repli local, sans mettre en cache.
            Log::warning('Google Geocoding en erreur', ['status' => $status, 'message' => $response->json('error_message')]);

            return null;
        }

        // À Abidjan, Google donne le quartier (neighborhood), la commune (sublocality : Cocody, Yopougon…)
        // et la ville (locality) ; ailleurs, souvent la ville seule.
        $raw = ['neighborhood' => null, 'sublocality' => null, 'city' => null, 'area' => null];
        foreach ((array) $response->json('results') as $result) {
            foreach ((array) ($result['address_components'] ?? []) as $comp) {
                $types = (array) ($comp['types'] ?? []);
                $name = $comp['long_name'] ?? null;
                if (! $name || in_array('plus_code', $types, true)) {
                    continue;
                }
                $slot = match (true) {
                    in_array('neighborhood', $types, true) => 'neighborhood',
                    (bool) array_intersect($types, ['sublocality_level_1', 'sublocality']) => 'sublocality',
                    in_array('locality', $types, true) => 'city',
                    in_array('administrative_area_level_1', $types, true) => 'area',
                    default => null,
                };
                if ($slot && ! $raw[$slot]) {
                    $raw[$slot] = $name;
                }
            }
        }

        // locality = le lieu le plus précis (quartier, sinon commune) ; commune seulement si elle s'ajoute au quartier.
        $found = [
            'locality' => $raw['neighborhood'] ?: $raw['sublocality'],
            'commune' => $raw['neighborhood'] ? $raw['sublocality'] : null,
            'city' => $raw['city'],
            'area' => $raw['area'],
        ];
        $value = array_filter($found) ? $found : [];
        Cache::put($cacheKey, $value, now()->addDays(30));

        return $value ?: null;
    }
}
