<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesOptionalUser;
use App\Http\Controllers\Controller;
use App\Models\TripPlan;
use App\Services\Ai\Catalog;
use App\Services\Ai\ProfileStore;
use App\Services\Ai\Recommendations;
use App\Services\Ai\TripPlans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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

    public function __construct(private readonly Catalog $catalog, private readonly ProfileStore $profiles, private readonly TripPlans $trips) {}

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

    /**
     * POST /api/v1/trips — calcule, rédige et enregistre le séjour (rattaché au compte si un jeton est fourni).
     * La rédaction par le modèle de langage peut prendre jusqu'à ai.llm.timeout secondes ; au-delà, texte déterministe.
     */
    public function store(Request $request): JsonResponse
    {
        abort_unless(Recommendations::enabled(), 404);
        $data = $request->validate(TripPlans::rules(), TripPlans::messages());

        $result = $this->trips->create($data, $this->withOptionalUser($request)->user()?->id);
        if (! $result['trip']) {
            throw ValidationException::withMessages(['city_ids' => $result['warnings'][0] ?? __('Choisissez au moins une destination.')]);
        }

        return response()->json(['data' => self::resource($result['trip'])], 201);
    }

    /** GET /api/v1/trips/{uuid} — séjour déjà calculé (lien non devinable, comme la page /mon-sejour/{uuid} du site). */
    public function show(string $uuid): JsonResponse
    {
        abort_unless(Recommendations::enabled(), 404);

        return response()->json(['data' => self::resource(TripPlan::where('uuid', $uuid)->firstOrFail())]);
    }

    /**
     * Types des fiches (étapes, repas, hébergements) dans la langue de la lecture, comme pour les suggestions :
     * le plan enregistré garde le libellé du catalogue, traduit à l'envoi.
     */
    private static function localized(array $plan): array
    {
        foreach ($plan['days'] ?? [] as $d => $day) {
            foreach ($day['stops'] ?? [] as $s => $stop) {
                if (isset($stop['item']['type_label'])) {
                    $plan['days'][$d]['stops'][$s]['item']['type_label'] = RecommendationController::typeLabel($stop['item']['type_label']);
                }
            }
            if (isset($day['lodging']['item']['type_label'])) {
                $plan['days'][$d]['lodging']['item']['type_label'] = RecommendationController::typeLabel($day['lodging']['item']['type_label']);
            }
        }

        return $plan;
    }

    /** Plan tel que calculé par le planificateur, récit rédigé et lien de la page du site (partage). */
    public static function resource(TripPlan $trip): array
    {
        return [
            'uuid' => $trip->uuid,
            'url' => route('trip.show', $trip->uuid),
            'created_at' => $trip->created_at?->toIso8601String(),
            'engine' => $trip->engine,
            'plan' => self::localized($trip->plan),
            'story' => TripPlans::story($trip),
        ];
    }
}
