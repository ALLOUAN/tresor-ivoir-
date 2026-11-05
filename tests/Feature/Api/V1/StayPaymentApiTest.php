<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\Reservation;
use App\Models\ReservationPayment;
use App\Models\TouristCity;
use App\Models\User;
use App\Services\CinetPayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * API mobile — réserver une chambre et payer l'acompte : création (mêmes règles que la page de l'hébergement), étape
 * suivante sur le site, confirmation du paiement par le serveur auprès de CinetPay (jamais par l'application).
 */
class StayPaymentApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    private Accommodation $stay;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $city = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true]);
        $cat = ProviderCategory::updateOrCreate(['slug' => 'hotels'], ['name_fr' => 'Hôtels', 'name_en' => 'Hotels', 'is_active' => true]);
        $provider = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => 'Lagune', 'slug' => 'lagune', 'status' => 'active']);
        $this->stay = Accommodation::create([
            'city_id' => $city->id, 'provider_id' => $provider->id, 'name' => 'Hôtel Lagune', 'slug' => 'hotel-lagune', 'type' => 'hotel', 'is_active' => true,
            'room_types' => [['id' => 'std', 'name' => 'Standard', 'units' => 1, 'price_xof' => 30000, 'max_adults' => 2]],
        ]);
        $this->member = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Koné', 'email_verified_at' => now()]);
    }

    private function day(int $d): string
    {
        return now()->addDays($d)->toDateString();
    }

    private function body(array $over = []): array
    {
        return $over + ['room' => 'std', 'check_in' => $this->day(10), 'check_out' => $this->day(13), 'rooms' => 1, 'guests' => 2,
            'full_name' => 'Awa Koné', 'email' => 'awa@exemple.ci', 'phone' => '0708091011', 'message' => 'Arrivée vers 20 h.'];
    }

    private function book(): array
    {
        Sanctum::actingAs($this->member);

        return $this->postJson('/api/v1/stays/hotel-lagune/bookings', $this->body(), self::FR)->assertCreated()->json('data');
    }

    public function test_member_books_a_room_pending_deposit_with_the_site_rules(): void
    {
        $this->postJson('/api/v1/stays/hotel-lagune/bookings', $this->body())->assertUnauthorized();

        $d = $this->book();
        $quote = $this->getJson('/api/v1/stays/hotel-lagune/quote?room=std&check_in='.$this->day(10).'&check_out='.$this->day(13))->json('data');
        $this->assertSame(['new', 'pending', 'Hôtel Lagune', 'Standard', 3, 90000, $quote['deposit'], 90000 - $quote['deposit']], [
            $d['status'], $d['payment_status'], $d['stay']['name'], $d['room'], $d['nights'], $d['total'], $d['deposit'], $d['balance'],
        ], 'même devis que la page de l\'hébergement');
        $this->assertStringContainsString('/reservations/'.$d['id'].'/enregistrement', $d['next_url'], 'fiche d\'enregistrement avant le paiement, comme sur le site');
        $this->assertStringContainsString('signature=', $d['next_url']);
        $this->assertNull($d['confirmation_url']);
        $this->assertDatabaseHas('reservations', ['id' => $d['id'], 'user_id' => $this->member->id, 'payment_method' => 'cinetpay', 'full_name' => 'Awa Koné', 'message' => 'Arrivée vers 20 h.']);
        Mail::assertQueued(\App\Mail\ReservationResumeMail::class);

        $this->postJson('/api/v1/stays/hotel-lagune/bookings', $this->body(), self::FR)->assertUnprocessable()
            ->assertJsonPath('message', 'Ces dates ne sont plus disponibles pour cette chambre. Merci de choisir d\'autres dates.');
        $this->postJson('/api/v1/stays/hotel-lagune/bookings', $this->body(), ['Accept-Language' => 'en'])->assertUnprocessable()
            ->assertJsonPath('message', 'These dates are no longer available for this room. Please choose other dates.');
    }

    public function test_booking_requires_a_confirmed_email_and_valid_fields(): void
    {
        Sanctum::actingAs(User::factory()->create(['email_verified_at' => null]));
        $this->postJson('/api/v1/stays/hotel-lagune/bookings', $this->body(), self::FR)->assertForbidden()
            ->assertJsonPath('message', 'Confirmez d\'abord votre adresse e-mail pour réserver.');

        Sanctum::actingAs($this->member);
        $this->postJson('/api/v1/stays/hotel-lagune/bookings', $this->body(['email' => 'faux', 'check_in' => $this->day(-1)]), self::FR)
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'check_in']);
        $this->postJson('/api/v1/stays/hotel-lagune/bookings', $this->body(['room' => 'inconnue']))->assertNotFound();
        $this->postJson('/api/v1/stays/inconnu/bookings', $this->body())->assertNotFound();
    }

    public function test_booking_is_only_visible_to_its_member(): void
    {
        $d = $this->book();
        $this->getJson('/api/v1/bookings/'.$d['id'])->assertOk()->assertJsonPath('data.id', $d['id']);
        Sanctum::actingAs(User::factory()->create(['email_verified_at' => now()]));
        $this->getJson('/api/v1/bookings/'.$d['id'])->assertNotFound();
        $this->postJson('/api/v1/bookings/'.$d['id'].'/payment/verify')->assertNotFound();
    }

    /** Paiement CinetPay lancé depuis la page signée du site (après la fiche d'enregistrement). */
    private function pendingPayment(int $reservationId): ReservationPayment
    {
        return ReservationPayment::create(['reservation_id' => $reservationId, 'amount' => 27000, 'currency' => 'XOF', 'gateway' => 'cinetpay', 'gateway_txn_id' => 'TXN-1', 'status' => 'pending']);
    }

    public function test_server_confirms_the_payment_with_cinetpay_then_gives_the_confirmation(): void
    {
        $d = $this->book();
        $payment = $this->pendingPayment($d['id']);

        $this->mock(CinetPayService::class)->shouldReceive('checkPaymentStatus')->once()->with('TXN-1')->andReturn(['success' => true, 'status' => 'ACCEPTED']);
        $v = $this->postJson('/api/v1/bookings/'.$d['id'].'/payment/verify')->assertOk()->json('data');
        $this->assertSame(['deposit_paid', null], [$v['payment_status'], $v['next_url']]);
        $this->assertStringContainsString('/reservations/'.$d['id'].'/confirmation', $v['confirmation_url']);
        $this->assertSame('completed', $payment->fresh()->status);

        // Déjà confirmé : CinetPay n'est plus interrogé (le mock n'accepte qu'un appel).
        $this->postJson('/api/v1/bookings/'.$d['id'].'/payment/verify')->assertOk()->assertJsonPath('data.payment_status', 'deposit_paid');
    }

    public function test_pending_or_refused_payment_keeps_the_booking_payable(): void
    {
        $d = $this->book();
        $payment = $this->pendingPayment($d['id']);
        $cinetPay = $this->mock(CinetPayService::class);
        $cinetPay->shouldReceive('checkPaymentStatus')->once()->andReturn(['success' => false, 'status' => 'PENDING']);
        $this->assertSame('pending', $this->postJson('/api/v1/bookings/'.$d['id'].'/payment/verify')->json('data.payment_status'), 'en cours : rien ne change');
        $this->assertSame('pending', $payment->fresh()->status);

        $cinetPay->shouldReceive('checkPaymentStatus')->once()->andReturn(['success' => false, 'status' => 'REFUSED']);
        $v = $this->postJson('/api/v1/bookings/'.$d['id'].'/payment/verify')->json('data');
        $this->assertSame('failed', $v['payment_status']);
        $this->assertNotNull($v['next_url'], 'paiement à reprendre');
        $this->assertSame(['failed', 'Vérification application : statut REFUSED'], [$payment->fresh()->status, $payment->fresh()->failure_reason]);
    }

    public function test_my_bookings_list_with_stages_including_bookings_made_with_my_email(): void
    {
        $d = $this->book();
        // Réservation faite sur le site sans compte, avec la même adresse e-mail : elle apparaît aussi (comme sur le site).
        $guest = Reservation::create([
            'accommodation_id' => $this->stay->id, 'accommodation_name' => $this->stay->name, 'provider_id' => $this->stay->provider_id,
            'room_name' => 'Standard', 'room_id' => 'std', 'room_price_xof' => 30000, 'check_in' => $this->day(-5), 'check_out' => $this->day(-3),
            'nights' => 2, 'rooms_count' => 1, 'guests_count' => 1, 'total_xof' => 60000, 'full_name' => 'Awa', 'email' => $this->member->email,
            'status' => Reservation::STATUS_CONFIRMED, 'payment_status' => Reservation::PAYMENT_DEPOSIT_PAID,
        ]);
        Reservation::create([
            'accommodation_id' => $this->stay->id, 'accommodation_name' => $this->stay->name, 'room_name' => 'Standard', 'room_price_xof' => 30000,
            'check_in' => $this->day(40), 'check_out' => $this->day(41), 'nights' => 1, 'rooms_count' => 1, 'guests_count' => 1, 'total_xof' => 30000,
            'full_name' => 'Autre', 'email' => 'autre@exemple.ci', 'status' => Reservation::STATUS_NEW,
        ]);

        $res = $this->getJson('/api/v1/bookings')->assertOk();
        $this->assertSame([$guest->id, $d['id']], array_column($res->json('data'), 'id'), 'les plus récentes d\'abord ; pas celles des autres');
        $this->assertEquals(['upcoming' => 1, 'completed' => 1, 'total' => 2], $res->json('meta.counts'));
        $this->assertSame(['upcoming'], array_column($this->getJson('/api/v1/bookings?stage=upcoming')->json('data'), 'stage'));
        $this->assertSame('RES-'.str_pad((string) $d['id'], 6, '0', STR_PAD_LEFT), $res->json('data.1.reference'));
        $this->getJson('/api/v1/bookings/'.$guest->id)->assertOk();
        $this->getJson('/api/v1/bookings?stage=inconnu')->assertUnprocessable();
    }

    public function test_member_cancels_with_the_property_policy(): void
    {
        $d = $this->book();
        $this->assertFalse($this->getJson('/api/v1/bookings/'.$d['id'])->json('data.cancellation.can_cancel'), 'paiement en cours : pas d\'annulation (règle du site)');
        $this->postJson('/api/v1/bookings/'.$d['id'].'/cancel', [], self::FR)->assertUnprocessable()
            ->assertJsonPath('message', 'Cette réservation ne peut plus être annulée en ligne. Contactez l\'établissement.');

        Reservation::whereKey($d['id'])->update(['payment_status' => Reservation::PAYMENT_DEPOSIT_PAID, 'status' => Reservation::STATUS_CONFIRMED]);
        $before = $this->getJson('/api/v1/bookings/'.$d['id'])->json('data.cancellation');
        $this->assertSame([true, $d['deposit']], [$before['can_cancel'], $before['refund_if_cancelled_now']], 'dans le délai : acompte remboursé');
        $res = $this->postJson('/api/v1/bookings/'.$d['id'].'/cancel', [], self::FR)->assertOk();
        $this->assertSame(['cancelled', 'cancelled'], [$res->json('data.status'), $res->json('data.stage')]);
        $this->assertSame('Réservation annulée. Votre acompte de '.number_format($d['deposit'], 0, ',', ' ').' FCFA vous sera remboursé.', $res->json('message'));
        $this->assertSame($d['deposit'], (int) Reservation::find($d['id'])->refund_due_xof);
        $this->postJson('/api/v1/bookings/'.$d['id'].'/cancel')->assertUnprocessable();

        Sanctum::actingAs(User::factory()->create(['email_verified_at' => now()]));
        $this->postJson('/api/v1/bookings/'.$d['id'].'/cancel')->assertNotFound();
    }

    public function test_verify_without_payment_started_changes_nothing(): void
    {
        $d = $this->book();
        $this->mock(CinetPayService::class)->shouldNotReceive('checkPaymentStatus');
        $this->postJson('/api/v1/bookings/'.$d['id'].'/payment/verify')->assertOk()->assertJsonPath('data.payment_status', 'pending');
        $this->assertSame(Reservation::PAYMENT_PENDING, Reservation::find($d['id'])->payment_status);
    }
}
