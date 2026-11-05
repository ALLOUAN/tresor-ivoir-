<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesOptionalUser;
use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Jetons de notification push (Firebase Cloud Messaging) des installations de l'application. Jeton Sanctum
 * facultatif : connecté, le jeton est rattaché au membre (ses alertes lui arrivent) ; sans connexion (visiteur, ou
 * après déconnexion), il n'est rattaché à personne.
 */
class DeviceController extends Controller
{
    use ResolvesOptionalUser;

    /**
     * PUT /api/v1/devices {token, platform, locale?, app_version?} — enregistre ou met à jour le jeton de cette
     * installation (au lancement, à la connexion, à la déconnexion, quand Firebase le renouvelle).
     */
    public function upsert(Request $request): JsonResponse
    {
        $v = $request->validate([
            'token' => ['required', 'string', 'min:20', 'max:512'],
            'platform' => ['required', Rule::in(DeviceToken::PLATFORMS)],
            'locale' => ['nullable', 'string', 'max:8'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);
        $user = $this->withOptionalUser($request)->user();

        $device = DeviceToken::updateOrCreate(['token_hash' => DeviceToken::hashOf($v['token'])], [
            'token' => $v['token'],
            'user_id' => $user?->id,
            'platform' => $v['platform'],
            'locale' => $v['locale'] ?? null,
            'app_version' => $v['app_version'] ?? null,
            'last_seen_at' => now(),
        ]);

        return response()->json(['data' => ['registered' => true, 'linked' => $device->user_id !== null]], $device->wasRecentlyCreated ? 201 : 200);
    }

    /** POST /api/v1/devices/unregister {token} — oublie ce jeton (notifications désactivées sur l'appareil). */
    public function unregister(Request $request): JsonResponse
    {
        $v = $request->validate(['token' => ['required', 'string', 'max:512']]);
        DeviceToken::forToken($v['token'])->delete();

        return response()->json(['data' => ['registered' => false]]);
    }
}
