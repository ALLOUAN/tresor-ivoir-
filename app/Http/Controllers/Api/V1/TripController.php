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
use Illuminate\Http\Response;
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

        return response()->json(['data' => self::resource($result['trip'], $result['trip']->user_id)], 201);
    }

    /** GET /api/v1/trips/{uuid} — séjour déjà calculé (lien non devinable, comme la page /mon-sejour/{uuid} du site). */
    public function show(Request $request, string $uuid): JsonResponse
    {
        abort_unless(Recommendations::enabled(), 404);

        return response()->json(['data' => self::resource(TripPlan::where('uuid', $uuid)->firstOrFail(), $this->withOptionalUser($request)->user()?->id)]);
    }

    /** Nombre de séjours renvoyés par la liste du compte (les plus récents). */
    public const ACCOUNT_LIMIT = 50;

    /** GET /api/v1/trips — séjours du compte, les plus récents d'abord (« Mes derniers séjours » du site). */
    public function index(Request $request): JsonResponse
    {
        abort_unless(Recommendations::enabled(), 404);
        $trips = TripPlan::where('user_id', $request->user()->id)->latest()->latest('id')->limit(self::ACCOUNT_LIMIT)->get();

        return response()->json(['data' => $trips->map(fn (TripPlan $t) => self::summary($t))->all()]);
    }

    /**
     * POST /api/v1/trips/{uuid}/save — rattache au compte un séjour composé sans être connecté.
     * Déjà rattaché à ce compte : sans effet. Rattaché à un autre compte : 403.
     */
    public function save(Request $request, string $uuid): JsonResponse
    {
        abort_unless(Recommendations::enabled(), 404);
        $trip = TripPlan::where('uuid', $uuid)->firstOrFail();
        $userId = $request->user()->id;
        abort_if($trip->user_id !== null && $trip->user_id !== $userId, 403, __('Ce séjour est enregistré dans un autre compte.'));
        if ($trip->user_id === null) {
            $trip->forceFill(['user_id' => $userId])->save();
        }

        return response()->json(['data' => self::resource($trip, $userId)]);
    }

    /** DELETE /api/v1/trips/{uuid}/save — retire le séjour du compte ; son lien reste valable (partages déjà faits). */
    public function unsave(Request $request, string $uuid): Response
    {
        abort_unless(Recommendations::enabled(), 404);
        $trip = TripPlan::where('uuid', $uuid)->firstOrFail();
        abort_if($trip->user_id !== $request->user()->id, 404);
        $trip->forceFill(['user_id' => null])->save();

        return response()->noContent();
    }

    /** Ligne de la liste « Mes séjours » : de quoi l'afficher sans télécharger tout le programme. */
    private static function summary(TripPlan $t): array
    {
        $s = $t->plan['summary'] ?? [];

        return [
            'uuid' => $t->uuid,
            'created_at' => $t->created_at?->toIso8601String(),
            'start_date' => $t->plan['params']['start_date'] ?? null,
            'days' => (int) ($s['days'] ?? count($t->plan['days'] ?? [])),
            'travelers' => (int) ($s['travelers'] ?? 1),
            'cities' => array_values($s['cities'] ?? []),
            'total_cost' => (int) ($s['total_cost'] ?? 0),
            'budget' => (int) ($s['budget'] ?? 0),
        ];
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

    /**
     * Plan tel que calculé par le planificateur, récit rédigé et lien de la page du site (partage).
     * saved : séjour rattaché au compte qui fait la demande ([userId], null sans jeton).
     */
    public static function resource(TripPlan $trip, ?int $userId = null): array
    {
        return [
            'uuid' => $trip->uuid,
            'saved' => $userId !== null && $trip->user_id === $userId,
            'url' => route('trip.show', $trip->uuid),
            'created_at' => $trip->created_at?->toIso8601String(),
            'engine' => $trip->engine,
            'plan' => self::localized($trip->plan),
            'story' => TripPlans::story($trip),
        ];
    }
}
