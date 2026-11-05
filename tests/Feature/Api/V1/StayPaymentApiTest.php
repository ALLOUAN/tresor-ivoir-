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

    public function test_verify_without_payment_started_changes_nothing(): void
    {
        $d = $this->book();
        $this->mock(CinetPayService::class)->shouldNotReceive('checkPaymentStatus');
        $this->postJson('/api/v1/bookings/'.$d['id'].'/payment/verify')->assertOk()->assertJsonPath('data.payment_status', 'pending');
        $this->assertSame(Reservation::PAYMENT_PENDING, Reservation::find($d['id'])->payment_status);
    }
}
