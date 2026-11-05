<?php

namespace App\Services\Push;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envoi de notifications push par Firebase Cloud Messaging (API HTTP v1). Authentification par le compte de service
 * Firebase (fichier JSON, config services.fcm.credentials) : jeton d'accès OAuth obtenu avec un JWT signé RS256,
 * gardé 50 minutes. Sans fichier valide, rien n'est envoyé (« disabled »).
 */
class FcmClient
{
    public const SENT = 'sent';

    public const INVALID_TOKEN = 'invalid';

    public const FAILED = 'failed';

    public const DISABLED = 'disabled';

    /** @var array{client_email: string, private_key: string, project_id: string}|null|false */
    private array|null|false $account = false;

    public function enabled(): bool
    {
        return $this->account() !== null;
    }

    /**
     * Envoie une notification à un appareil. $data : valeurs texte transmises à l'application (ex. path de l'écran
     * à ouvrir au toucher). Renvoie SENT, INVALID_TOKEN (jeton à oublier), FAILED ou DISABLED.
     *
     * @param  array<string, scalar|null>  $data
     */
    public function send(string $token, string $title, string $body, array $data = []): string
    {
        $account = $this->account();
        if ($account === null) {
            return self::DISABLED;
        }

        try {
            $response = Http::timeout(10)
                ->withToken($this->accessToken($account))
                ->post(rtrim((string) config('services.fcm.base_url'), '/')."/v1/projects/{$account['project_id']}/messages:send", [
                    'message' => [
                        'token' => $token,
                        'notification' => ['title' => $title, 'body' => $body],
                        'data' => array_map('strval', array_filter($data, fn ($v) => $v !== null)),
                        'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'tresors_ivoire']],
                        'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::warning('FCM : envoi impossible', ['error' => $e->getMessage()]);

            return self::FAILED;
        }

        if ($response->successful()) {
            return self::SENT;
        }
        if ($response->status() === 401) {
            Cache::forget($this->cacheKey($account));
        }
        // Jeton périmé (application désinstallée…) ou qui n'est pas un jeton FCM : à oublier.
        $code = collect($response->json('error.details', []))->pluck('errorCode')->filter()->first();
        if ($response->status() === 404 || in_array($code, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
            return self::INVALID_TOKEN;
        }
        Log::warning('FCM : envoi refusé', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

        return self::FAILED;
    }

    /** @param array{client_email: string, private_key: string, project_id: string} $account */
    private function accessToken(array $account): string
    {
        return Cache::remember($this->cacheKey($account), now()->addMinutes(50), function () use ($account) {
            $now = time();
            $segments = [
                self::base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                self::base64Url(json_encode([
                    'iss' => $account['client_email'],
                    'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                    'aud' => config('services.fcm.oauth_url'),
                    'iat' => $now,
                    'exp' => $now + 3600,
                ])),
            ];
            if (! openssl_sign(implode('.', $segments), $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new \RuntimeException('Clé privée du compte de service Firebase illisible.');
            }
            $segments[] = self::base64Url($signature);

            $token = Http::asForm()->timeout(10)->post((string) config('services.fcm.oauth_url'), [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', $segments),
            ])->throw()->json('access_token');
            if (! is_string($token) || $token === '') {
                throw new \RuntimeException('Jeton d\'accès Firebase absent.');
            }

            return $token;
        });
    }

    /** Compte de service lu une fois ; null si absent ou incomplet. */
    private function account(): ?array
    {
        if ($this->account !== false) {
            return $this->account;
        }
        $path = (string) config('services.fcm.credentials');
        $json = $path !== '' && is_readable($path) ? json_decode((string) file_get_contents($path), true) : null;
        $ok = is_array($json) && ! empty($json['client_email']) && ! empty($json['private_key']) && ! empty($json['project_id']);

        return $this->account = $ok ? [
            'client_email' => $json['client_email'],
            'private_key' => $json['private_key'],
            'project_id' => $json['project_id'],
        ] : null;
    }

    private function cacheKey(array $account): string
    {
        return 'fcm_access_token:'.sha1($account['client_email']);
    }

    private static function base64Url(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
