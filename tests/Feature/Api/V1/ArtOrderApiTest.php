<?php

namespace Tests\Feature\Api\V1;

use App\Models\ArtistProfile;
use App\Models\Artwork;
use App\Models\ArtworkCategory;
use App\Models\ArtworkEdition;
use App\Models\ArtworkOrder;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\User;
use App\Models\Wallet;
use App\Services\CinetPayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * API mobile — acheter une œuvre : devis, commande (mêmes règles que la page de l'œuvre), paiement par le solde ou par
 * CinetPay (simulé : jamais d'appel réel), confirmation par le serveur seulement, certificat une fois payée.
 */
class ArtOrderApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    private Artwork $artwork;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        $cat = ProviderCategory::where('slug', 'art-creations')->first();
        $artist = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => 'Galerie Aya', 'slug' => 'galerie-aya', 'status' => 'active']);
        ArtistProfile::forProvider($artist)->update(['abidjan_delivery_xof' => 5000, 'country_delivery_xof' => 15000, 'insurance_percent' => 2, 'returns_accepted' => true]);
        $ac = ArtworkCategory::create(['slug' => 'peinture', 'name_fr' => 'Peinture', 'name_en' => 'Painting', 'is_active' => true]);
        $this->artwork = Artwork::create([
            'provider_id' => $artist->id, 'category_id' => $ac->id, 'title' => 'Lagune', 'slug' => 'lagune', 'medium' => 'Huile sur toile',
            'width_cm' => 90, 'height_cm' => 70, 'price_xof' => 100000, 'stock_quantity' => 1, 'images' => ['/storage/a.jpg'],
            'status' => Artwork::STATUS_PUBLISHED, 'layaway_allowed' => true,
        ]);
        $this->buyer = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Koné']);
    }

    private function body(array $over = []): array
    {
        return $over + ['delivery_mode' => 'abidjan', 'delivery_address' => 'Cocody, rue des Jardins', 'delivery_city' => 'Abidjan', 'insurance' => true,
            'plan' => 'full', 'payment_method' => 'cinetpay', 'phone' => '0708091011'];
    }

    private function cinetPayInit(string $txn = 'TXN-ART-1'): \Mockery\MockInterface
    {
        $cp = $this->mock(CinetPayService::class);
        $cp->shouldReceive('isConfigured')->andReturn(true);
        $cp->shouldReceive('initPayment')->andReturn(['success' => true, 'merchant_transaction_id' => $txn, 'payment_url' => 'https://checkout.example/pay/'.$txn]);

        return $cp;
    }

    public function test_quote_lines_total_installments_and_errors(): void
    {
        $q = $this->getJson('/api/v1/artworks/lagune/quote?delivery_mode=abidjan&insurance=1', self::FR)->assertOk()
            ->assertJsonPath('data.total_xof', 107000)
            ->assertJsonPath('data.insurance_xof', 2000)
            ->assertJsonPath('data.due_now_xof', 107000)
            ->assertJsonPath('data.wallet_balance_xof', null);
        $this->assertSame([100000, 5000, 2000], array_column($q->json('data.lines'), 'amount_xof'));
        $this->assertSame('Œuvre originale', $q->json('data.lines.0.label'));

        $l = $this->getJson('/api/v1/artworks/lagune/quote?delivery_mode=pickup&plan=layaway', self::FR)->assertOk();
        $this->assertSame([30000, 35000, 35000], array_column($l->json('data.installments'), 'amount_xof'));
        $this->assertSame(30000, $l->json('data.due_now_xof'));

        $e = ArtworkEdition::create(['artwork_id' => $this->artwork->id, 'label' => 'A3', 'price_xof' => 30000, 'edition_size' => 2, 'sold_count' => 2, 'is_active' => true]);
        $this->getJson("/api/v1/artworks/lagune/quote?edition_id={$e->id}", self::FR)->assertStatus(422)->assertJsonPath('message', 'Cette édition est épuisée.');
        $this->getJson('/api/v1/artworks/lagune/quote?delivery_mode=mars')->assertStatus(422);
        $this->getJson('/api/v1/artworks/inconnue/quote')->assertNotFound();

        Sanctum::actingAs($this->buyer);
        Wallet::forUser($this->buyer)->update(['balance_available_xof' => 12000]);
        $this->getJson('/api/v1/artworks/lagune/quote', self::FR)->assertJsonPath('data.wallet_balance_xof', 12000);
    }

    public function test_cinetpay_order_then_server_side_verification_and_certificate(): void
    {
        $cp = $this->cinetPayInit();
        Sanctum::actingAs($this->buyer);

        $res = $this->postJson('/api/v1/artworks/lagune/orders', $this->body(), self::FR)->assertCreated()
            ->assertJsonPath('payment_url', 'https://checkout.example/pay/TXN-ART-1')
            ->assertJsonPath('data.status', 'pending_payment')
            ->assertJsonPath('data.total_xof', 107000)
            ->assertJsonPath('data.due_now_xof', 107000)
            ->assertJsonPath('data.can_pay', true)
            ->assertJsonPath('data.delivery.mode', 'abidjan')
            ->assertJsonPath('data.certificate', null);
        $id = $res->json('data.id');
        $this->assertSame(1, $this->artwork->fresh()->stock_quantity, 'rien de décompté avant le paiement');

        // Retour de l'application : le paiement n'a pas abouti.
        $cp->shouldReceive('checkPaymentStatus')->once()->with('TXN-ART-1')->andReturn(['success' => false]);
        $this->postJson("/api/v1/art-orders/{$id}/payment/verify")->assertOk()->assertJsonPath('data.status', 'pending_payment');

        // Nouvel essai puis paiement accepté.
        $this->postJson("/api/v1/art-orders/{$id}/pay", ['payment_method' => 'cinetpay'])->assertOk()->assertJsonPath('payment_url', 'https://checkout.example/pay/TXN-ART-1');
        $cp->shouldReceive('checkPaymentStatus')->once()->with('TXN-ART-1')->andReturn(['success' => true]);
        $paid = $this->postJson("/api/v1/art-orders/{$id}/payment/verify", [], self::FR)->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.status_label', 'Payée')
            ->assertJsonPath('data.can_pay', false)
            ->assertJsonPath('data.paid_xof', 107000);
        $this->assertStringStartsWith('TI-ART-', $paid->json('data.certificate.number'));
        $this->assertStringContainsString('/certificats/verifier/', $paid->json('data.certificate.verify_url'));
        $this->assertSame(Artwork::STATUS_SOLD, $this->artwork->fresh()->status);

        $this->getJson('/api/v1/art-orders')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.reference', 'ART-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT));
        $this->postJson("/api/v1/art-orders/{$id}/pay", ['payment_method' => 'cinetpay'])->assertStatus(422);
    }

    public function test_wallet_payment_layaway_and_validation(): void
    {
        Sanctum::actingAs($this->buyer);
        $this->mock(CinetPayService::class)->shouldReceive('isConfigured')->andReturn(false);

        $this->postJson('/api/v1/artworks/lagune/orders', $this->body(), self::FR)->assertStatus(422)
            ->assertJsonPath('message', 'Le paiement en ligne n\'est pas encore disponible : payez avec votre solde.');
        $this->assertSame(0, ArtworkOrder::count(), 'aucune commande orpheline');

        $this->postJson('/api/v1/artworks/lagune/orders', $this->body(['delivery_address' => null]), self::FR)->assertUnprocessable()->assertJsonValidationErrors('delivery_address');

        $this->postJson('/api/v1/artworks/lagune/orders', $this->body(['payment_method' => 'wallet', 'plan' => 'layaway', 'delivery_mode' => 'pickup', 'insurance' => false]), self::FR)
            ->assertStatus(422)->assertJsonPath('message', 'Solde insuffisant pour payer depuis votre portefeuille.');

        Wallet::forUser($this->buyer)->update(['balance_available_xof' => 50000]);
        $order = ArtworkOrder::latest('id')->first();
        $this->postJson("/api/v1/art-orders/{$order->id}/pay", ['payment_method' => 'wallet'], self::FR)->assertOk()
            ->assertJsonPath('data.status', 'reserved')
            ->assertJsonPath('data.payment_plan', 'layaway')
            ->assertJsonPath('data.paid_xof', 30000)
            ->assertJsonPath('data.due_now_xof', 35000)
            ->assertJsonPath('data.installments.0.paid', true)
            ->assertJsonPath('data.installments.1.paid', false)
            ->assertJsonPath('payment_url', null);
        $this->assertSame(20000, Wallet::forUser($this->buyer)->fresh()->balance_available_xof);
    }

    public function test_only_visitors_and_only_own_orders(): void
    {
        $this->cinetPayInit();
        $this->postJson('/api/v1/artworks/lagune/orders', $this->body())->assertUnauthorized();

        Sanctum::actingAs(User::factory()->provider()->create());
        $this->postJson('/api/v1/artworks/lagune/orders', $this->body())->assertForbidden();

        Sanctum::actingAs($this->buyer);
        $id = $this->postJson('/api/v1/artworks/lagune/orders', $this->body())->assertCreated()->json('data.id');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/art-orders/{$id}")->assertNotFound();
        $this->postJson("/api/v1/art-orders/{$id}/payment/verify")->assertNotFound();
        $this->getJson('/api/v1/art-orders')->assertOk()->assertJsonCount(0, 'data');
    }
}
