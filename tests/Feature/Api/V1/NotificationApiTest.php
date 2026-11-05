<?php

namespace Tests\Feature\Api\V1;

use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\MemberAlertNotification;
use App\Notifications\VisitorSystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** API mobile — centre de notifications et réglages par type d'alerte. */
class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->member = User::factory()->create(['locale' => 'fr']);
    }

    public function test_settings_default_on_and_partial_updates(): void
    {
        $this->getJson('/api/v1/notification-settings')->assertUnauthorized();
        Sanctum::actingAs($this->member);

        $this->getJson('/api/v1/notification-settings')->assertOk()->assertExactJson(['data' => ['booking' => true, 'nearby_event' => true, 'suggestions' => true]]);
        $this->putJson('/api/v1/notification-settings', ['nearby_event' => false, 'inconnu' => false])->assertOk()
            ->assertExactJson(['data' => ['booking' => true, 'nearby_event' => false, 'suggestions' => true]]);
        $this->putJson('/api/v1/notification-settings', ['suggestions' => false])->assertOk()->assertJsonPath('data.nearby_event', false);
        $this->putJson('/api/v1/notification-settings', ['booking' => 'peut-être'])->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->getJson('/api/v1/notification-settings')->assertExactJson(['data' => ['booking' => true, 'nearby_event' => false, 'suggestions' => false]]);
    }

    public function test_inbox_newest_first_read_one_and_all_only_mine(): void
    {
        $this->member->notify(new VisitorSystemNotification('Commande expédiée', 'Votre œuvre est en route.', url('/mon-espace/commandes/3')));
        $this->travel(1)->minutes();
        $this->member->notify(new MemberAlertNotification('booking', 'Réservation confirmée', 'Hôtel Lagune, du 20 au 22 décembre.', url('/reservations/9/confirmation'), '/reservations/9'));
        $other = User::factory()->create();
        $other->notify(new VisitorSystemNotification('Pas pour vous', '…'));

        $this->getJson('/api/v1/notifications')->assertUnauthorized();
        Sanctum::actingAs($this->member);
        $res = $this->getJson('/api/v1/notifications')->assertOk();
        $this->assertSame(['booking', 'system'], array_column($res->json('data'), 'type'));
        $this->assertSame(['/reservations/9', '/mon-espace/commandes/3'], array_column($res->json('data'), 'path'), 'chemin de l\'alerte, sinon de la page du site');
        $this->assertSame([false, false], array_column($res->json('data'), 'read'));
        $this->assertSame([2, 2], [$res->json('meta.unread'), $res->json('meta.total')]);

        $id = $res->json('data.0.id');
        $this->postJson("/api/v1/notifications/$id/read")->assertOk()->assertJsonPath('data.read', true);
        $this->assertSame(1, $this->getJson('/api/v1/notifications')->json('meta.unread'));
        $this->postJson('/api/v1/notifications/read-all')->assertOk()->assertJsonPath('data.unread', 0);
        $this->assertSame(0, $this->getJson('/api/v1/notifications')->json('meta.unread'));

        $theirs = $other->notifications()->first()->id;
        $this->postJson("/api/v1/notifications/$theirs/read")->assertNotFound();
        $this->assertNull($other->notifications()->first()->read_at);
    }

    public function test_a_switched_off_type_keeps_the_inbox_entry_but_sends_no_push(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($file, json_encode(['project_id' => 'p', 'client_email' => 'push@p.iam.gserviceaccount.com', 'private_key' => file_get_contents(base_path('tests/Fixtures/fcm-test-key.pem'))]));
        config(['services.fcm.credentials' => $file]);
        Http::fake(['oauth2.googleapis.com/*' => Http::response(['access_token' => 't']), 'fcm.googleapis.com/*' => Http::response(['name' => 'm'])]);
        DeviceToken::create(['user_id' => $this->member->id, 'token' => 'jeton-0123456789-abcdefghijk', 'token_hash' => DeviceToken::hashOf('jeton-0123456789-abcdefghijk'), 'platform' => 'android']);
        Sanctum::actingAs($this->member);

        $this->putJson('/api/v1/notification-settings', ['booking' => false])->assertOk();
        $this->member->notify(new MemberAlertNotification('booking', 'Réservation confirmée', 'Texte', null, '/reservations/1'));
        Http::assertNothingSent();
        $this->assertSame(1, $this->member->notifications()->count(), 'gardée dans le centre de notifications');

        $this->putJson('/api/v1/notification-settings', ['booking' => true])->assertOk();
        $this->member->notify(new MemberAlertNotification('booking', 'Réservation confirmée', 'Texte', null, '/reservations/1'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'messages:send'));
        @unlink($file);
    }
}
