<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Ai\Taxonomy;
use Illuminate\Http\JsonResponse;

/**
 * Questionnaire « Pour vous » (3 questions, comme sur la page /pour-vous du site) : les choix proposés viennent
 * de la taxonomie du moteur de recommandation, jamais d'une copie dans l'application.
 */
class PreferencesController extends Controller
{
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
}
