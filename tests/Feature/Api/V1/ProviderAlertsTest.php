<?php

namespace Tests\Feature\Api\V1;

use App\Models\BookingRequest;
use App\Models\Bundle;
use App\Models\NotificationPreference;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\ProviderMember;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Notifications\ProviderPushNotification;
use App\Services\Alerts\MemberAlerts;
use App\Services\Alerts\ProviderAlerts;
use App\Services\BookingRequestActions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Notifications push du prestataire : destinataires, langue, écran ouvert, réglage, sans gêner le parcours. */
class ProviderAlertsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private Provider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        $cat = ProviderCategory::updateOrCreate(['slug' => 'agences-test'], ['name_fr' => 'Agences', 'name_en' => 'Agencies', 'is_active' => true]);
        $this->owner = User::factory()->provider()->create(['locale' => 'en']);
        $this->member = User::factory()->create(['locale' => 'fr']);
        $this->provider = Provider::create(['user_id' => $this->owner->id, 'category_id' => $cat->id, 'name' => 'Ivoire Évasion', 'slug' => 'ivoire-evasion', 'status' => 'active']);
        ProviderMember::create(['provider_id' => $this->provider->id, 'user_id' => $this->member->id]);
    }

    private function demand(array $over = []): BookingRequest
    {
        return BookingRequest::create($over + [
            'provider_id' => $this->provider->id, 'bookable_type' => BookingRequest::TYPE_LEISURE, 'bookable_id' => 1, 'bookable_name' => 'Kayak', 'booking_date' => now()->addDays(5)->toDateString(),
            'party_size' => 2, 'full_name' => 'Awa Koné', 'email' => 'awa@exemple.ci', 'amount_due_xof' => 20000, 'status' => BookingRequest::STATUS_NEW,
        ]);
    }

    public function test_a_request_from_the_app_notifies_owner_and_team_in_their_language(): void
    {
        Bundle::create(['provider_id' => $this->provider->id, 'title' => 'Man', 'slug' => 'man', 'duration_days' => 1, 'price_xof' => 1000, 'min_people' => 1, 'is_active' => true]);
        Sanctum::actingAs(User::factory()->create());
        $id = $this->postJson('/api/v1/bundles/man/requests', ['booking_date' => now()->addDays(3)->toDateString(), 'party_size' => 1, 'full_name' => 'Awa', 'email' => 'a@exemple.ci'])->assertCreated()->json('data.id');

        Notification::assertSentTo($this->owner, ProviderPushNotification::class, function (ProviderPushNotification $n) use ($id) {
            return $n->title === 'New booking request' && $n->path === '/espace-pro/demandes/'.$id;
        });
        Notification::assertSentTo($this->member, ProviderPushNotification::class, fn (ProviderPushNotification $n) => $n->title === 'Nouvelle demande de réservation');
    }

    public function test_paid_and_cancelled_are_pushed_with_the_screen_to_open(): void
    {
        $b = $this->demand();
        app(BookingRequestActions::class)->notifyPaid($b);
        Notification::assertSentTo($this->member, ProviderPushNotification::class, function (ProviderPushNotification $n) use ($b) {
            $push = $n->toPush($this->member);

            return $n->title === 'Réservation payée en ligne' && str_contains($n->message, '20 000 FCFA') && $push['data']['path'] === '/espace-pro/demandes/'.$b->id && $push['data']['type'] === MemberAlerts::BOOKING;
        });

        Notification::fake();
        app(BookingRequestActions::class)->cancelByClient($b);
        Notification::assertSentTo($this->owner, ProviderPushNotification::class, fn (ProviderPushNotification $n) => $n->title === 'Booking request cancelled');
    }

    public function test_booking_setting_turns_the_push_off(): void
    {
        $n = new ProviderPushNotification('T', 'M', '/x');
        $this->assertSame([PushChannel::class], $n->via($this->owner));
        NotificationPreference::change($this->owner, [MemberAlerts::BOOKING => false]);
        $this->assertSame([], $n->via($this->owner));
    }

    public function test_an_alert_failure_never_blocks_the_flow(): void
    {
        $b = $this->demand();
        $b->setRelation('provider', null);
        app(ProviderAlerts::class)->requestReceived($b);
        Notification::assertNothingSent();

        $bad = new class extends Provider
        {
            public function getIdAttribute(): int
            {
                throw new \RuntimeException('panne');
            }
        };
        $b->setRelation('provider', $bad);
        app(ProviderAlerts::class)->requestPaid($b);
        $this->assertTrue(true, 'aucune exception ne remonte');
    }
}
