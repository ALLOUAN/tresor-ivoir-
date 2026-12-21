<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Maps\NearbyFinder;
use App\Services\Maps\ReverseGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * « Autour de moi » pour l'application : même calcul que la page /autour-de-moi du site (NearbyFinder).
 * GET /api/v1/nearby?lat=&lng=&radius=&category=&open_now=&sort=&auto=&gps= — GET /api/v1/cities.
 * sort=distance : du plus proche au plus éloigné (défaut "open" : ouverts d'abord) ; auto=1 : rayon élargi si
 * trop peu de lieux ; gps=1 : la position vient du GPS, meta.where donne alors quartier et ville (géocodage inversé).
 */
class NearbyController extends Controller
{
    public function index(Request $request, NearbyFinder $finder, ReverseGeocoder $geocoder): JsonResponse
    {
        $v = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(NearbyFinder::FILTERS))],
            'open_now' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:open,distance'],
            'auto' => ['nullable', 'boolean'],
            'gps' => ['nullable', 'boolean'],
        ]);
        $asked = (float) ($v['radius'] ?? 5);
        $category = $v['category'] ?? 'all';
        $where = $geocoder->locate((float) $v['lat'], (float) $v['lng'], $request->boolean('gps'), app()->getLocale());

        $result = $finder->explore((float) $v['lat'], (float) $v['lng'], $asked, $category, $request->boolean('open_now'), $request->boolean('auto'), $v['sort'] ?? 'open', $where['city']['id'] ?? null);
        $radius = $result['radius'];
        $places = array_map(fn (array $p) => self::place($p), $result['places']);

        return response()->json([
            'data' => $places,
            'meta' => [
                'count' => count($places),
                'radius' => $radius,
                'radius_asked' => $asked,
                'widened' => $radius > $asked,
                'where' => [
                    'label' => $where['label'],
                    'locality' => $where['locality'],
                    'commune' => $where['commune'],
                    'area' => $where['area'],
                    'city' => $where['city'] ? ['id' => $where['city']['id'], 'name' => $where['city']['name'], 'distance_km' => $where['city']['km']] : null,
                    'nearby_cities' => array_map(fn ($c) => ['id' => $c['id'], 'name' => $c['name'], 'lat' => $c['lat'], 'lng' => $c['lng'], 'distance_km' => $c['km']], $where['nearby_cities']),
                    'source' => $where['source'],
                ],
                'category' => $category,
                'open_now' => $request->boolean('open_now'),
                'now' => now('Africa/Abidjan')->format('H:i'),
            ],
        ]);
    }

    public function cities(NearbyFinder $finder): JsonResponse
    {
        return response()->json(['data' => array_map(fn (array $c) => [
            'id' => $c['id'],
            'name' => $c['name'],
            'slug' => $c['slug'],
            'lat' => $c['lat'],
            'lng' => $c['lng'],
        ], $finder->cities())]);
    }

    /** Format de l'API (mêmes conventions que les autres points d'accès : URL absolues, chemin de la fiche). */
    private static function place(array $p): array
    {
        $image = $p['image'] === null || trim((string) $p['image']) === '' ? null : (preg_match('#^https?://#i', $p['image']) ? $p['image'] : url($p['image']));

        return [
            'key' => $p['key'],
            'type' => $p['type'],
            'type_label' => $p['type_label'],
            'title' => $p['title'],
            'category' => $p['category'] ?: null,
            'city' => $p['city'],
            'in_user_city' => (bool) ($p['in_city'] ?? false),
            'lat' => $p['lat'],
            'lng' => $p['lng'],
            'distance_km' => $p['km'],
            'walk_minutes' => $p['walk_min'],
            'drive_minutes' => $p['drive_min'],
            'open_status' => $p['open'],
            'open_until' => $p['until'],
            'rating' => $p['rating'],
            'price' => $p['price'],
            'currency' => 'XOF',
            'verified' => (bool) $p['verified'],
            'image' => $image,
            'web_url' => $p['url'],
            'path' => parse_url($p['url'], PHP_URL_PATH) ?: '/',
            'directions_url' => $p['directions'],
        ];
    }
}
