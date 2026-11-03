<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesOptionalUser;
use App\Http\Controllers\Controller;
use App\Services\Ai\Catalog;
use App\Services\Ai\ProfileStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * « Mon séjour » dans l'application : même planificateur que la page /mon-sejour du site (ItineraryPlanner),
 * jamais recopié dans l'application.
 */
class TripController extends Controller
{
    use ResolvesOptionalUser;

    /** Budget proposé par défaut selon le profil déclaré (mêmes valeurs que le formulaire du site). */
    public const DEFAULT_BUDGETS = ['eco' => 100000, 'moyen' => 250000, 'confort' => 500000];

    public const MIN_BUDGET = 10000;

    public const MAX_BUDGET = 100000000;

    public const MAX_TRAVELERS = 12;

    public function __construct(private readonly Catalog $catalog, private readonly ProfileStore $profiles) {}

    /** GET /api/v1/trips/options — villes, limites, rythmes et budget proposé du formulaire en 5 étapes. */
    public function options(Request $request): JsonResponse
    {
        $profile = $this->profiles->get($this->withOptionalUser($request));

        return response()->json(['data' => [
            'cities' => array_values(array_map(fn (array $c) => ['id' => (int) $c['id'], 'name' => $c['name'], 'slug' => $c['slug']], $this->catalog->cities())),
            'max_cities' => (int) config('ai.planner.max_cities'),
            'max_days' => (int) config('ai.planner.max_days'),
            'max_travelers' => self::MAX_TRAVELERS,
            'budget' => [
                'min' => self::MIN_BUDGET,
                'max' => self::MAX_BUDGET,
                'default' => self::DEFAULT_BUDGETS[$profile['budget'] ?? ''] ?? self::DEFAULT_BUDGETS['moyen'],
                'currency' => 'XOF',
            ],
            'paces' => array_map(
                fn (string $key, array $p) => ['key' => $key, 'activities_per_day' => (int) $p['activities'], 'max_km' => (int) $p['max_km']],
                array_keys(config('ai.planner.pace')), config('ai.planner.pace'),
            ),
        ]]);
    }
}
