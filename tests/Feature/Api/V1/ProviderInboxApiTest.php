<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\BookingRequest;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\ProviderMember;
use App\Models\Reservation;
use App\Models\TouristCity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** API mobile — espace prestataire : réservations et demandes reçues, confirmation ou refus, cloisonnement. */
class ProviderInboxApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    private User $owner;

    private Provider $provider;

    private Accommodation $stay;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        [$this->owner, $this->provider] = $this->makeProvider('Hôtel Lagune');
        $city = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true]);
        $this->stay = Accommodation::create(['city_id' => $city->id, 'provider_id' => $this->provider->id, 'name' => 'Hôtel Lagune', 'slug' => 'hotel-lagune', 'type' => 'hotel', 'is_active' => true]);
    }

    /** @return array{User, Provider} */
    private function makeProvider(string $name): array
    {
        $cat = ProviderCategory::updateOrCreate(['slug' => 'hotels'], ['name_fr' => 'Hôtels', 'name_en' => 'Hotels', 'is_active' => true]);
        $user = User::factory()->provider()->create();

        return [$user, Provider::create(['user_id' => $user->id, 'category_id' => $cat->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'status' => 'active'])];
    }

    private function reservation(array $over = []): Reservation
    {
        return Reservation::create($over + [
            'accommodation_id' => $this->stay->id, 'accommodation_name' => 'Hôtel Lagune', 'provider_id' => $this->provider->id, 'room_name' => 'Standard', 'room_price_xof' => 30000,
            'check_in' => now()->addDays(10)->toDateString(), 'check_out' => now()->addDays(13)->toDateString(), 'nights' => 3, 'rooms_count' => 1, 'guests_count' => 2, 'total_xof' => 90000,
            'full_name' => 'Awa Koné', 'email' => 'awa@exemple.ci', 'phone' => '0708091011', 'status' => Reservation::STATUS_NEW, 'payment_status' => Reservation::PAYMENT_PENDING, 'deposit_amount_xof' => 27000,
        ]);
    }

    private function demand(array $over = []): BookingRequest
    {
        return BookingRequest::create($over + [
            'provider_id' => $this->provider->id, 'bookable_type' => BookingRequest::TYPE_LEISURE, 'bookable_id' => 1, 'bookable_name' => 'Kayak', 'booking_date' => now()->addDays(5)->toDateString(),
            'party_size' => 2, 'full_name' => 'Awa Koné', 'email' => 'awa@exemple.ci', 'amount_due_xof' => 20000, 'status' => BookingRequest::STATUS_NEW,
        ]);
    }

    public function test_reservations_list_counts_confirm_and_cancel(): void
    {
        $a = $this->reservation();
        $b = $this->reservation(['status' => Reservation::STATUS_CONFIRMED, 'payment_status' => Reservation::PAYMENT_DEPOSIT_PAID]);
        Sanctum::actingAs($this->owner);

        $this->getJson('/api/v1/provider/reservations', self::FR)->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.counts.total', 2)
            ->assertJsonPath('meta.counts.new', 1)
            ->assertJsonPath('data.0.id', $b->id)
            ->assertJsonPath('data.1.can_confirm', true)
            ->assertJsonPath('data.1.guests', 2)
            ->assertJsonPath('data.1.phone', '0708091011');
        $this->assertCount(1, $this->getJson('/api/v1/provider/reservations?status=new')->json('data'));
        $this->getJson('/api/v1/provider/reservations?status=zzz')->assertUnprocessable();

        $this->postJson("/api/v1/provider/reservations/{$a->id}/status", ['status' => 'confirmed'], self::FR)->assertOk()
            ->assertJsonPath('data.status', 'confirmed')->assertJsonPath('data.can_confirm', false)->assertJsonPath('message', 'Réservation confirmée.');

        $this->postJson("/api/v1/provider/reservations/{$b->id}/status", ['status' => 'cancelled'], self::FR)->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.refund_due_xof', 27000)
            ->assertJsonPath('message', 'Réservation annulée. Le client a été prévenu et son acompte lui sera remboursé.');
        $this->assertSame(Reservation::CANCELLED_BY_PROVIDER, $b->fresh()->cancelled_by);
        $this->postJson("/api/v1/provider/reservations/{$b->id}/status", ['status' => 'confirmed'])->assertStatus(422);
        $this->postJson("/api/v1/provider/reservations/{$a->id}/status", ['status' => 'zzz'])->assertUnprocessable();
    }

    public function test_requests_new_first_confirm_with_amount_and_decline(): void
    {
        $client = User::factory()->create();
        $done = $this->demand(['status' => BookingRequest::STATUS_CONFIRMED, 'booking_date' => now()->addDay()->toDateString()]);
        $a = $this->demand(['user_id' => $client->id, 'booking_date' => now()->addDays(9)->toDateString()]);
        $b = $this->demand();
        Sanctum::actingAs($this->owner);

        $list = $this->getJson('/api/v1/provider/booking-requests', self::FR)->assertOk()
            ->assertJsonPath('meta.counts.new', 2)->assertJsonPath('meta.counts.total', 3);
        $this->assertSame([$b->id, $a->id, $done->id], array_column($list->json('data'), 'id'));
        $this->assertTrue($list->json('data.0.can_respond'));
        $this->assertSame('awa@exemple.ci', $list->json('data.0.email'));
        $this->assertFalse($list->json('data.0.can_cancel'), 'action du client');

        $this->postJson("/api/v1/provider/booking-requests/{$a->id}/respond", ['decision' => 'confirm', 'amount_xof' => 18000, 'provider_note' => 'À bientôt'], self::FR)->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.amount_due_xof', 18000)
            ->assertJsonPath('data.provider_note', 'À bientôt')
            ->assertJsonPath('data.can_respond', false)
            ->assertJsonPath('message', 'Réservation confirmée, le client est prévenu.');
        $this->assertGreaterThan(0, $a->fresh()->commission_amount_xof);
        Notification::assertSentTo($client, \App\Notifications\VisitorSystemNotification::class);

        $this->postJson("/api/v1/provider/booking-requests/{$a->id}/respond", ['decision' => 'decline'], self::FR)->assertStatus(422)->assertJsonPath('message', 'Cette demande a déjà reçu une réponse.');
        $this->postJson("/api/v1/provider/booking-requests/{$b->id}/respond", ['decision' => 'decline'], self::FR)->assertOk()->assertJsonPath('data.status', 'declined');
        $this->postJson("/api/v1/provider/booking-requests/{$b->id}/respond", ['decision' => 'x'])->assertUnprocessable();
    }

    public function test_team_members_have_access_others_do_not(): void
    {
        $r = $this->reservation();
        $d = $this->demand();
        $this->getJson('/api/v1/provider/reservations')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/provider/reservations')->assertForbidden();
        $this->getJson('/api/v1/provider/booking-requests')->assertForbidden();

        [$other] = $this->makeProvider('Autre Hôtel');
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/provider/reservations')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/provider/reservations/{$r->id}")->assertNotFound();
        $this->postJson("/api/v1/provider/reservations/{$r->id}/status", ['status' => 'confirmed'])->assertNotFound();
        $this->postJson("/api/v1/provider/booking-requests/{$d->id}/respond", ['decision' => 'confirm'])->assertNotFound();

        $member = User::factory()->create();
        ProviderMember::create(['provider_id' => $this->provider->id, 'user_id' => $member->id, 'job_title' => 'Réception']);
        Sanctum::actingAs($member);
        $this->getJson("/api/v1/provider/reservations/{$r->id}")->assertOk();
    }
}
