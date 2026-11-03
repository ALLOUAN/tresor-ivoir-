<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Maps\NearbyFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * « Autour de moi » pour l'application : même calcul que la page /autour-de-moi du site (NearbyFinder).
 * GET /api/v1/nearby?lat=&lng=&radius=&category=&open_now= — GET /api/v1/cities.
 */
class NearbyController extends Controller
{
    public function index(Request $request, NearbyFinder $finder): JsonResponse
    {
        $v = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(NearbyFinder::FILTERS))],
            'open_now' => ['nullable', 'boolean'],
        ]);
        $radius = (float) ($v['radius'] ?? 5);
        $category = $v['category'] ?? 'all';

        $places = array_map(fn (array $p) => self::place($p), $finder->find((float) $v['lat'], (float) $v['lng'], $radius, $category, $request->boolean('open_now')));

        return response()->json([
            'data' => $places,
            'meta' => [
                'count' => count($places),
                'radius' => $radius,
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
