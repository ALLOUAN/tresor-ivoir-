<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ChatAssistantController;
use App\Http\Controllers\Controller;
use App\Services\Ai\ChatAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Assistant dans l'application : même service que le widget du site (ChatAssistant : réponses tirées des contenus
 * publiés, sources citées, jamais de réponse inventée). Le serveur ne garde pas les conversations : l'appareil
 * envoie ses derniers échanges avec chaque question et conserve lui-même son historique.
 */
class AssistantController extends Controller
{
    /** POST /api/v1/assistant/messages */
    public function ask(Request $request, ChatAssistant $assistant): JsonResponse
    {
        abort_unless(ChatAssistantController::enabled(), 404);

        return response()->json(['data' => ChatAssistantController::respond($assistant, $request->validate(ChatAssistantController::rules()))]);
    }

    /** POST /api/v1/assistant/messages/{id}/feedback */
    public function feedback(Request $request, int $id): Response
    {
        abort_unless(ChatAssistantController::enabled(), 404);
        $data = $request->validate(['rating' => ['required', 'in:1,-1']]);
        ChatAssistantController::rate($id, (int) $data['rating']);

        return response()->noContent();
    }
}
