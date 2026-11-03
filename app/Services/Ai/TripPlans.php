<?php

namespace App\Services\Ai;

use App\Models\TripPlan;
use Illuminate\Support\Str;

/**
 * Création d'un séjour « Mon séjour », partagée par la page /mon-sejour du site et l'API mobile :
 * mêmes règles de saisie, même planificateur, même rédaction, même enregistrement.
 */
class TripPlans
{
    public function __construct(
        private readonly ItineraryPlanner $planner,
        private readonly ItineraryNarrator $narrator,
    ) {}

    /** Règles du formulaire en 5 étapes. */
    public static function rules(): array
    {
        return [
            'city_ids' => ['required', 'array', 'min:1'],
            'city_ids.*' => ['integer'],
            'start_city_id' => ['nullable', 'integer'],
            'days' => ['required', 'integer', 'min:1', 'max:'.config('ai.planner.max_days')],
            'start_date' => ['nullable', 'date'],
            'budget_xof' => ['required', 'integer', 'min:10000', 'max:100000000'],
            'travelers' => ['required', 'integer', 'min:1', 'max:12'],
            'interests' => ['nullable', 'array'],
            'interests.*' => ['string'],
            'pace' => ['required', 'in:calme,modere,soutenu'],
        ];
    }

    public static function messages(): array
    {
        return [
            'city_ids.required' => __('Choisissez au moins une destination.'),
            'budget_xof.min' => __('Le budget minimum est de 10 000 FCFA.'),
        ];
    }

    /**
     * Calcule le plan, le rédige (modèle de langage si configuré, sinon texte déterministe) et l'enregistre.
     *
     * @return array{trip: ?TripPlan, warnings: string[]} trip vaut null quand le plan est impossible (warnings explique pourquoi).
     */
    public function create(array $data, ?int $userId): array
    {
        $plan = $this->planner->plan($data);
        if (! $plan['ok']) {
            return ['trip' => null, 'warnings' => $plan['warnings']];
        }
        $story = $this->narrator->narrate($plan);

        $trip = TripPlan::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $userId,
            'params' => $plan['params'],
            'plan' => $plan,
            'narrative' => json_encode(['intro' => $story['intro'], 'days' => $story['days']], JSON_UNESCAPED_UNICODE),
            'engine' => $story['engine'],
        ]);

        return ['trip' => $trip, 'warnings' => $plan['warnings']];
    }

    /** @return array{intro: string, days: string[]} */
    public static function story(TripPlan $trip): array
    {
        return json_decode((string) $trip->narrative, true) ?: ['intro' => '', 'days' => []];
    }
}
