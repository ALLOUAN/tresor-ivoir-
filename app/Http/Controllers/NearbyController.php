<?php

namespace App\Http\Controllers;

use App\Services\Maps\NearbyFinder;
use App\Services\Maps\ReverseGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « Autour de moi, maintenant » (page web) : ce qui est proche et ouvert, trié par temps d'accès.
 * Le calcul est dans NearbyFinder, partagé avec l'API mobile (/api/v1/nearby).
 */
class NearbyController extends Controller
{
    /** Familles affichées (conservé pour les vues et intégrations existantes). */
    public const FILTERS = NearbyFinder::FILTERS;

    public function index(NearbyFinder $finder): View
    {
        return view('nearby.index', ['cities' => collect($finder->cities())]);
    }

    /**
     * Lieux autour d'un point, du plus proche au plus éloigné. gps=1 : la position vient du GPS, on identifie
     * alors le quartier et la ville (géocodage inversé) ; sinon c'est le centre d'une ville choisie à la main.
     * auto=1 : rayon élargi automatiquement quand il y a trop peu de lieux.
     */
    public function places(Request $request, NearbyFinder $finder, ReverseGeocoder $geocoder): JsonResponse
    {
        $v = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0.5', 'max:100'],
            'filter' => ['nullable', 'in:'.implode(',', array_keys(NearbyFinder::FILTERS))],
            'open_now' => ['nullable', 'boolean'],
            'gps' => ['nullable', 'boolean'],
            'auto' => ['nullable', 'boolean'],
        ]);
        $lat = (float) $v['lat'];
        $lng = (float) $v['lng'];
        $asked = (float) ($v['radius'] ?? 5);

        $where = $geocoder->locate($lat, $lng, $request->boolean('gps'), app()->getLocale());
        $result = $finder->explore($lat, $lng, $asked, $v['filter'] ?? 'all', $request->boolean('open_now'), $request->boolean('auto'), 'distance', $where['city']['id'] ?? null);

        return response()->json([
            'success' => true,
            'count' => count($result['places']),
            'places' => $result['places'],
            'where' => $where,
            'radius_asked' => $asked,
            'radius_used' => $result['radius'],
            'widened' => $result['radius'] > $asked,
            'in_city' => count(array_filter($result['places'], fn ($p) => $p['in_city'])),
            'now' => now('Africa/Abidjan')->format('H:i'),
        ]);
    }
}
