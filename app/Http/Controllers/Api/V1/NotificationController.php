<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\NotificationPreference;
use App\Services\Alerts\MemberAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Centre de notifications du membre dans l'application : les mêmes que « Notifications » de son espace sur le site
 * (alertes, messages du système), et ses réglages par type d'alerte (notifications push).
 */
class NotificationController extends Controller
{
    use FormatsValues;

    /** GET /api/v1/notifications?page= — les plus récentes d'abord ; meta.unread : nombre de non lues. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $user = $request->user();
        $page = $user->notifications()->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn (DatabaseNotification $n) => $this->item($n))->values(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total(),
                'unread' => $user->unreadNotifications()->count(),
            ],
        ]);
    }

    /** POST /api/v1/notifications/{id}/read */
    public function read(Request $request, string $id): JsonResponse
    {
        $n = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $n->markAsRead();

        return response()->json(['data' => $this->item($n)]);
    }

    /** POST /api/v1/notifications/read-all */
    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['data' => ['unread' => 0]]);
    }

    /** GET /api/v1/notification-settings — chaque type d'alerte et son état (activé par défaut). */
    public function settings(Request $request): JsonResponse
    {
        return response()->json(['data' => NotificationPreference::of($request->user())]);
    }

    /** PUT /api/v1/notification-settings {booking?, nearby_event?, suggestions?} — types non cités inchangés. */
    public function updateSettings(Request $request): JsonResponse
    {
        $rules = collect(MemberAlerts::TYPES)->mapWithKeys(fn (string $t) => [$t => ['sometimes', 'boolean']])->all();
        $v = $request->validate($rules);

        return response()->json(['data' => NotificationPreference::change($request->user(), array_map('boolval', $v))]);
    }

    /** @return array<string, mixed> */
    private function item(DatabaseNotification $n): array
    {
        $d = (array) $n->data;
        $url = is_string($d['url'] ?? null) && $d['url'] !== '' ? $d['url'] : null;

        return [
            'id' => $n->id,
            'type' => in_array($d['type'] ?? null, MemberAlerts::TYPES, true) ? $d['type'] : 'system',
            'title' => (string) ($d['title'] ?? __('Notification')),
            'message' => (string) ($d['message'] ?? ''),
            // Écran de l'application ; à défaut, chemin de la page du site (l'application l'ouvre si elle sait l'afficher).
            'path' => is_string($d['path'] ?? null) ? $d['path'] : ($url ? parse_url($url, PHP_URL_PATH) : null),
            'url' => $url,
            'read' => $n->read_at !== null,
            'created_at' => $this->isoDate($n->created_at),
        ];
    }
}
