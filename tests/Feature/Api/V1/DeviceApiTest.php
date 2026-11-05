<?php

namespace Tests\Feature\Api\V1;

use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Services\Push\FcmClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** API mobile — jetons de notification push et envoi par Firebase Cloud Messaging (simulé). */
class DeviceApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'fcm-token-0123456789-abcdefghijklmnopqrstuvwxyz';

    public function test_token_follows_sign_in_and_sign_out(): void
    {
        $this->putJson('/api/v1/devices', ['token' => self::TOKEN, 'platform' => 'android', 'locale' => 'fr', 'app_version' => '1.0.0'])
            ->assertCreated()->assertExactJson(['data' => ['registered' => true, 'linked' => false]]);

        $member = User::factory()->create();
        Sanctum::actingAs($member);
        $this->putJson('/api/v1/devices', ['token' => self::TOKEN, 'platform' => 'android'])
            ->assertOk()->assertJsonPath('data.linked', true);
        $this->assertSame(1, DeviceToken::count(), 'un jeton = une ligne');
        $this->assertSame([self::TOKEN], $member->deviceTokens()->pluck('token')->all());
        $this->assertArrayNotHasKey('token', DeviceToken::first()->toArray(), 'jeton jamais exposé');

        $this->app['auth']->forgetGuards();
        $this->putJson('/api/v1/devices', ['token' => self::TOKEN, 'platform' => 'android'])->assertOk()->assertJsonPath('data.linked', false);
        $this->assertSame(0, $member->deviceTokens()->count(), 'après déconnexion, plus d\'alertes du membre sur cet appareil');

        $this->postJson('/api/v1/devices/unregister', ['token' => self::TOKEN])->assertOk()->assertJsonPath('data.registered', false);
        $this->assertSame(0, DeviceToken::count());
    }

    public function test_invalid_registrations_are_refused(): void
    {
        $this->putJson('/api/v1/devices', ['token' => 'court', 'platform' => 'android'])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->putJson('/api/v1/devices', ['token' => self::TOKEN, 'platform' => 'windows'])->assertUnprocessable()->assertJsonValidationErrors('platform');
        $this->postJson('/api/v1/devices/unregister', [])->assertUnprocessable()->assertJsonValidationErrors('token');
    }

    public function test_fcm_sends_with_service_account_and_forgets_dead_tokens(): void
    {
        // Clé RSA jetable, propre aux tests (openssl_pkey_new dépend de la configuration OpenSSL de la machine).
        $pem = file_get_contents(base_path('tests/Fixtures/fcm-test-key.pem'));
        $key = openssl_pkey_get_private($pem);
        $file = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($file, json_encode(['project_id' => 'tresors-test', 'client_email' => 'push@tresors-test.iam.gserviceaccount.com', 'private_key' => $pem]));
        config(['services.fcm.credentials' => $file]);

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'jeton-acces', 'expires_in' => 3600]),
            'fcm.googleapis.com/v1/projects/tresors-test/messages:send' => function ($request) {
                return $request['message']['token'] === 'mort'
                    ? Http::response(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404)
                    : Http::response(['name' => 'projects/tresors-test/messages/1']);
            },
        ]);

        $member = User::factory()->create();
        foreach (['vivant-0123456789-abcdefghij', 'mort'] as $t) {
            DeviceToken::create(['user_id' => $member->id, 'token' => $t, 'token_hash' => DeviceToken::hashOf($t), 'platform' => 'android']);
        }
        $notification = new class extends Notification
        {
            public function toPush(object $n): array
            {
                return ['title' => 'Réservation confirmée', 'body' => 'Sofitel, 20–22 novembre', 'data' => ['path' => '/reservations/10', 'id' => 10, 'vide' => null]];
            }
        };

        $results = app(PushChannel::class)->send($member, $notification);

        $this->assertSame([FcmClient::SENT, FcmClient::INVALID_TOKEN], array_values($results));
        $this->assertSame(['vivant-0123456789-abcdefghij'], $member->deviceTokens()->pluck('token')->all(), 'jeton mort oublié');

        Http::assertSent(function ($request) use ($key) {
            if (! str_contains($request->url(), 'oauth2')) {
                return false;
            }
            [$h, $p, $s] = explode('.', $request['assertion']);
            $claims = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
            $valid = openssl_verify("$h.$p", base64_decode(strtr($s, '-_', '+/').str_repeat('=', (4 - strlen($s) % 4) % 4)), openssl_pkey_get_details($key)['key'], OPENSSL_ALGO_SHA256);

            return $valid === 1 && $claims['iss'] === 'push@tresors-test.iam.gserviceaccount.com' && $claims['scope'] === 'https://www.googleapis.com/auth/firebase.messaging';
        });
        Http::assertSent(fn ($r) => str_contains($r->url(), 'messages:send') && $r->hasHeader('Authorization', 'Bearer jeton-acces')
            && $r['message']['notification'] === ['title' => 'Réservation confirmée', 'body' => 'Sofitel, 20–22 novembre']
            && $r['message']['data'] === ['path' => '/reservations/10', 'id' => '10']);
        Http::assertSentCount(3); // un jeton d'accès (gardé en cache), deux envois
        @unlink($file);
    }

    public function test_nothing_is_sent_without_firebase_configuration(): void
    {
        config(['services.fcm.credentials' => null]);
        Http::fake();
        $this->assertFalse(app(FcmClient::class)->enabled());
        $this->assertSame(FcmClient::DISABLED, app(FcmClient::class)->send('x', 'titre', 'texte'));
        $this->artisan('push:test', ['email' => 'personne@exemple.ci'])->assertFailed();
        Http::assertNothingSent();
    }
}
