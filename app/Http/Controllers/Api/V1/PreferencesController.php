<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesOptionalUser;
use App\Http\Controllers\Controller;
use App\Services\Ai\InteractionStore;
use App\Services\Ai\ProfileStore;
use App\Services\Ai\Taxonomy;
use App\Services\Ai\ViewTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * Personnalisation « Pour vous » dans l'application : questionnaire (3 questions, comme la page /pour-vous du site),
 * préférences du compte, consultations de fiches et effacement des données. Choix servis depuis la taxonomie du moteur.
 * Visiteur non connecté : préférences gardées sur le téléphone et jointes aux requêtes (?interests=…), consultations
 * rattachées à l'identifiant aléatoire de l'installation (en-tête X-Device-Id).
 */
class PreferencesController extends Controller
{
    use ResolvesOptionalUser;

    public function __construct(
        private readonly ProfileStore $profiles,
        private readonly InteractionStore $interactions,
        private readonly ViewTracker $tracker,
    ) {}

    /** GET /api/v1/preferences/options — choix possibles, libellés dans la langue demandée. */
    public function options(): JsonResponse
    {
        return response()->json(['data' => [
            'interests' => array_map(
                fn (string $key, array $def) => ['key' => $key, 'label' => __($def['label'])],
                array_keys(Taxonomy::INTERESTS), Taxonomy::INTERESTS,
            ),
            'budgets' => array_map(
                fn (string $key, string $label) => ['key' => $key, 'label' => __($label)],
                array_keys(Taxonomy::BUDGETS), Taxonomy::BUDGETS,
            ),
            'travel_types' => array_map(
                fn (string $key, array $def) => ['key' => $key, 'label' => __($def['label'])],
                array_keys(Taxonomy::TRAVEL_TYPES), Taxonomy::TRAVEL_TYPES,
            ),
        ]]);
    }

    /** GET /api/v1/preferences — préférences du compte (les mêmes que sur le site). */
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => self::format($this->profiles->get($request))]);
    }

    /** PUT /api/v1/preferences — enregistre les réponses dans le compte ; valeurs inconnues refusées. */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'interests' => ['present', 'array'],
            'interests.*' => ['string', Rule::in(Taxonomy::interestKeys())],
            'budget' => ['nullable', 'string', Rule::in(array_keys(Taxonomy::BUDGETS))],
            'travel_type' => ['nullable', 'string', Rule::in(array_keys(Taxonomy::TRAVEL_TYPES))],
            'home_city_id' => ['nullable', 'integer', 'exists:tourist_cities,id'],
        ]);

        return response()->json(['data' => self::format($this->profiles->save($request, $data))]);
    }

    /**
     * DELETE /api/v1/preferences — efface les données de personnalisation : préférences et consultations du compte,
     * ou consultations de l'installation pour un visiteur (ses préférences ne sont que sur son téléphone).
     */
    public function destroy(Request $request): Response
    {
        $request = $this->withOptionalUser($request);
        if ($request->user()) {
            $this->profiles->clear($request);
        }
        $this->interactions->clear($this->interactions->actorKey($request));
        Cache::forget('ai.matrix');

        return response()->noContent();
    }

    /**
     * POST /api/v1/interactions — consultation d'une fiche dans l'application (signal du filtrage collaboratif,
     * statistiques du prestataire). Même règle que le site : une fois par demi-heure, rien si « Do Not Track ».
     */
    public function view(Request $request): JsonResponse
    {
        $data = $request->validate([
            'item_key' => ['required', 'string', 'regex:/^('.implode('|', array_keys(ViewTracker::TABLES)).'):[1-9][0-9]{0,9}$/'],
        ]);
        [$type, $id] = explode(':', $data['item_key'], 2);
        if (! ViewTracker::exists($type, (int) $id)) {
            abort(404, __('Ressource introuvable.'));
        }

        $request = $this->withOptionalUser($request);
        $actor = $this->interactions->actorKey($request);
        $recorded = ViewTracker::enabled() && $actor !== null && $request->header('DNT') !== '1';
        if ($recorded) {
            $this->tracker->record($actor, $type, (int) $id);
        }

        return response()->json(['data' => ['recorded' => $recorded]], 202);
    }

    private static function format(array $p): array
    {
        return [
            'interests' => array_values($p['interests'] ?? []),
            'budget' => $p['budget'] ?? null,
            'travel_type' => $p['travel_type'] ?? null,
            'home_city_id' => $p['home_city_id'] ?? null,
        ];
    }
}
