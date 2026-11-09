<?php

namespace Tests\Feature\Api\V1;

use App\Models\BookingRequest;
use App\Models\Bundle;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\TouristCity;
use App\Models\User;
use App\Models\Wallet;
use App\Services\BookingRequestActions;
use App\Services\CinetPayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** API mobile — offres groupées : liste, fiche, demande, confirmation par l'organisateur, paiement, annulation. */
class BundleApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    private Provider $provider;

    private TouristCity $man;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        $cat = ProviderCategory::updateOrCreate(['slug' => 'agences-test'], ['name_fr' => 'Agences', 'name_en' => 'Agencies', 'is_active' => true]);
        $this->provider = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => 'Ivoire Évasion', 'slug' => 'ivoire-evasion', 'status' => 'active']);
        $this->man = TouristCity::create(['name' => 'Man', 'slug' => 'man', 'is_active' => true]);
        $this->member = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Koné']);
    }

    private function bundle(string $title, array $over = []): Bundle
    {
        return Bundle::create($over + [
            'provider_id' => $this->provider->id, 'city_id' => $this->man->id, 'title' => $title, 'title_en' => $title.' EN', 'slug' => \Illuminate\Support\Str::slug($title),
            'summary' => ' Trois jours. ', 'description' => 'Jour 1 : arrivée.', 'cover_image' => 'bundles/a.jpg', 'duration_days' => 3, 'price_xof' => 90000,
            'min_people' => 2, 'max_people' => 6, 'highlights' => ['Guide', ' ', 'Repas'], 'is_active' => true,
        ]);
    }

    private function body(array $over = []): array
    {
        return $over + ['booking_date' => now()->addDays(20)->toDateString(), 'party_size' => 2, 'full_name' => 'Awa Koné', 'email' => 'awa@exemple.ci', 'phone' => '0708091011', 'message' => 'Végétarienne.'];
    }

    private function requestBundle(): int
    {
        $this->bundle('Week-end à Man');
        Sanctum::actingAs($this->member);

        return $this->postJson('/api/v1/bundles/week-end-a-man/requests', $this->body(), self::FR)->assertCreated()->json('data.id');
    }

    public function test_list_detail_and_city_filter(): void
    {
        $this->bundle('Week-end à Man', ['is_featured' => true]);
        $this->bundle('Bassam', ['city_id' => null, 'price_xof' => 50000]);
        $this->bundle('Caché', ['is_active' => false]);

        $res = $this->getJson('/api/v1/bundles', self::FR)->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'week-end-a-man')
            ->assertJsonPath('data.0.summary', 'Trois jours.')
            ->assertJsonPath('data.0.city.name', 'Man')
            ->assertJsonPath('meta.cities.0.slug', 'man');
        $this->assertStringEndsWith('/storage/bundles/a.jpg', $res->json('data.0.image'));
        $this->assertSame(['week-end-a-man'], array_column($this->getJson('/api/v1/bundles?ville=man')->json('data'), 'slug'));
        $this->assertSame('Week-end à Man EN', $this->getJson('/api/v1/bundles/week-end-a-man', ['Accept-Language' => 'en'])->json('data.title'));

        $this->getJson('/api/v1/bundles/week-end-a-man', self::FR)->assertOk()
            ->assertJsonPath('data.highlights', ['Guide', 'Repas'])
            ->assertJsonPath('data.organizer', 'Ivoire Évasion')
            ->assertJsonCount(1, 'data.others');
        $this->getJson('/api/v1/bundles/cache')->assertNotFound();
    }

    public function test_request_rules_and_indicative_price(): void
    {
        $this->bundle('Week-end à Man');
        $this->postJson('/api/v1/bundles/week-end-a-man/requests', $this->body())->assertUnauthorized();

        Sanctum::actingAs($this->member);
        $this->postJson('/api/v1/bundles/week-end-a-man/requests', $this->body(['party_size' => 1]), self::FR)->assertUnprocessable()->assertJsonValidationErrors('party_size');
        $this->postJson('/api/v1/bundles/week-end-a-man/requests', $this->body(['booking_date' => now()->subDay()->toDateString()]))->assertUnprocessable();
        $this->postJson('/api/v1/bundles/week-end-a-man/requests', $this->body(['promo_code' => 'FAUX']))->assertUnprocessable()->assertJsonValidationErrors('promo_code');

        $this->postJson('/api/v1/bundles/week-end-a-man/requests', $this->body(['party_size' => 3]), self::FR)->assertCreated()
            ->assertJsonPath('data.status', 'new')
            ->assertJsonPath('data.status_label', 'En attente de réponse')
            ->assertJsonPath('data.amount_due_xof', 270000)
            ->assertJsonPath('data.type', 'bundle')
            ->assertJsonPath('data.bundle_slug', 'week-end-a-man')
            ->assertJsonPath('data.can_pay', false)
            ->assertJsonPath('data.can_cancel', true);
        $this->assertSame((int) $this->provider->id, (int) BookingRequest::firstOrFail()->provider_id);
    }

    public function test_confirmed_by_organizer_then_paid_by_cinetpay_verified_by_server(): void
    {
        $id = $this->requestBundle();
        $b = BookingRequest::findOrFail($id);
        $this->postJson("/api/v1/booking-requests/{$id}/pay", ['payment_method' => 'wallet'])->assertStatus(422);

        $cp = $this->mock(CinetPayService::class);
        app(BookingRequestActions::class)->respond($b, true, 'Bienvenue !', 170000);
        $cp->shouldReceive('isConfigured')->andReturn(true);
        $cp->shouldReceive('initPayment')->once()->andReturn(['success' => true, 'merchant_transaction_id' => 'TXN-B1', 'payment_url' => 'https://checkout.example/B1']);

        $this->getJson("/api/v1/booking-requests/{$id}", self::FR)->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.provider_note', 'Bienvenue !')
            ->assertJsonPath('data.amount_due_xof', 170000)
            ->assertJsonPath('data.can_pay', true);

        $this->postJson("/api/v1/booking-requests/{$id}/pay", ['payment_method' => 'cinetpay'])->assertOk()
            ->assertJsonPath('payment_url', 'https://checkout.example/B1')
            ->assertJsonPath('data.payment_status', 'pending');

        $cp->shouldReceive('checkPaymentStatus')->once()->with('TXN-B1')->andReturn(['success' => false]);
        $this->postJson("/api/v1/booking-requests/{$id}/payment/verify")->assertOk()->assertJsonPath('data.payment_status', 'pending');

        $cp->shouldReceive('checkPaymentStatus')->once()->with('TXN-B1')->andReturn(['success' => true]);
        $this->postJson("/api/v1/booking-requests/{$id}/payment/verify")->assertOk()->assertJsonPath('data.payment_status', 'paid')->assertJsonPath('data.can_pay', false);
        // Déjà payée : CinetPay n'est plus interrogé.
        $this->postJson("/api/v1/booking-requests/{$id}/payment/verify")->assertOk();

        $this->postJson("/api/v1/booking-requests/{$id}/cancel", [], self::FR)->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.refund_due_xof', 170000)
            ->assertJsonPath('message', 'Demande annulée. Votre paiement vous sera remboursé.');
        $this->postJson("/api/v1/booking-requests/{$id}/cancel")->assertStatus(422);
    }

    public function test_wallet_payment_and_insufficient_balance(): void
    {
        $id = $this->requestBundle();
        app(BookingRequestActions::class)->respond(BookingRequest::findOrFail($id), true, null, 100000);

        $this->postJson("/api/v1/booking-requests/{$id}/pay", ['payment_method' => 'wallet'], self::FR)->assertStatus(422);
        Wallet::forUser($this->member)->update(['balance_available_xof' => 150000]);
        $this->postJson("/api/v1/booking-requests/{$id}/pay", ['payment_method' => 'wallet'], self::FR)->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('payment_url', null);
        $this->assertSame(50000, Wallet::forUser($this->member)->fresh()->balance_available_xof);
    }

    public function test_only_own_requests(): void
    {
        $id = $this->requestBundle();
        $this->getJson('/api/v1/booking-requests')->assertOk()->assertJsonCount(1, 'data');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/booking-requests')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/booking-requests/{$id}")->assertNotFound();
        $this->postJson("/api/v1/booking-requests/{$id}/cancel")->assertNotFound();
    }
}
