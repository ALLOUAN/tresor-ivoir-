<?php

namespace App\Http\Controllers;

use App\Services\Maps\NearbyFinder;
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

    public function places(Request $request, NearbyFinder $finder): JsonResponse
    {
        $v = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0.5', 'max:100'],
            'filter' => ['nullable', 'in:'.implode(',', array_keys(NearbyFinder::FILTERS))],
            'open_now' => ['nullable', 'boolean'],
        ]);

        $places = $finder->find((float) $v['lat'], (float) $v['lng'], (float) ($v['radius'] ?? 5), $v['filter'] ?? 'all', $request->boolean('open_now'));

        return response()->json([
            'success' => true,
            'count' => count($places),
            'places' => $places,
            'now' => now('Africa/Abidjan')->format('H:i'),
        ]);
    }
}
