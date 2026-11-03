<?php

namespace App\Http\Controllers;

use App\Services\Ai\ChatAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Assistant conversationnel du site (JSON, utilisé par le widget ; l'API mobile reprend les mêmes règles). */
class ChatAssistantController extends Controller
{
    public static function enabled(): bool
    {
        return (bool) (config('ai.enabled', true) && config('ai.chat.enabled', true));
    }

    /** Règles d'une question : texte, derniers échanges (gardés par l'appareil), position facultative. */
    public static function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:'.config('ai.chat.max_question', 300)],
            'history' => ['nullable', 'array', 'max:6'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.text' => ['required_with:history', 'string', 'max:600'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /** Réponse de l'assistant, journalisée (question anonymisée) pour mesurer les questions sans réponse. */
    public static function respond(ChatAssistant $assistant, array $data): array
    {
        $position = isset($data['lat'], $data['lng']) ? [(float) $data['lat'], (float) $data['lng']] : null;
        $r = $assistant->answer($data['message'], array_slice($data['history'] ?? [], -4), $position);
        $id = $assistant->log($data['message'], $r);

        return [
            'id' => $id,
            'status' => $r['status'],
            'answer' => $r['answer'],
            'sources' => $r['sources'],
            'handoff' => $r['handoff'],
            'suggestions' => $r['suggestions'],
            'lang' => $r['lang'],
            'engine' => $r['engine'],
            'maps_widget' => $r['maps_widget'] ?? null,
        ];
    }

    /** Avis sur une réponse (pouce levé / baissé). */
    public static function rate(int $id, int $rating): void
    {
        DB::table('ai_chat_logs')->where('id', $id)->update(['rating' => $rating]);
    }

    public function ask(Request $request, ChatAssistant $assistant): JsonResponse
    {
        abort_unless(self::enabled(), 404);

        return response()->json(self::respond($assistant, $request->validate(self::rules())));
    }

    public function feedback(Request $request): JsonResponse
    {
        abort_unless(self::enabled(), 404);
        $data = $request->validate(['id' => ['required', 'integer'], 'rating' => ['required', 'in:1,-1']]);
        self::rate((int) $data['id'], (int) $data['rating']);

        return response()->json(['ok' => true]);
    }
}
