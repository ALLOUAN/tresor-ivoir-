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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — Art & Créations : mêmes règles que /art-creations du site et que la vérification des certificats. */
class ArtApiTest extends TestCase
{
    use RefreshDatabase;

    private Provider $artist;

    private ArtworkCategory $painting;

    protected function setUp(): void
    {
        parent::setUp();
        $cat = ProviderCategory::where('slug', 'art-creations')->first();
        $this->artist = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => 'Galerie Aya', 'slug' => 'galerie-aya', 'status' => 'active']);
        ArtistProfile::forProvider($this->artist)->update(['city' => 'Abidjan', 'pickup_address' => 'Cocody', 'abidjan_delivery_xof' => 5000, 'country_delivery_xof' => 15000, 'large_supplement_xof' => 10000, 'returns_accepted' => true, 'insurance_percent' => 2]);
        $this->painting = ArtworkCategory::create(['slug' => 'peinture', 'name_fr' => 'Peinture', 'name_en' => 'Painting', 'is_active' => true, 'sort_order' => 1]);
        ArtworkCategory::create(['slug' => 'sculpture', 'name_fr' => 'Sculpture', 'name_en' => 'Sculpture', 'is_active' => true, 'sort_order' => 2]);
    }

    private function artwork(string $title, int $price, array $over = []): Artwork
    {
        return Artwork::create($over + [
            'provider_id' => $this->artist->id, 'category_id' => $this->painting->id, 'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title),
            'medium' => 'Huile sur toile', 'width_cm' => 90, 'height_cm' => 70, 'year_created' => 2025, 'price_xof' => $price,
            'stock_quantity' => 1, 'images' => ['/storage/a.jpg', '', '/storage/b.jpg'], 'status' => Artwork::STATUS_PUBLISHED,
        ]);
    }

    public function test_list_filters_sorts_and_counts_like_the_site(): void
    {
        $this->artwork('Lagune', 185000);
        $this->artwork('Petit format', 30000, ['dimensions' => 'Format A3', 'width_cm' => null, 'height_cm' => null]);
        $this->artwork('Gardien', 650000, ['category_id' => ArtworkCategory::where('slug', 'sculpture')->value('id')]);
        $this->artwork('Brouillon', 10000, ['status' => Artwork::STATUS_DRAFT]);
        $this->artwork('Vendue', 90000, ['status' => Artwork::STATUS_SOLD]);

        $f = $this->getJson('/api/v1/artwork-filters', ['Accept-Language' => 'fr'])->assertOk();
        $this->assertSame(3, $f->json('data.total'));
        $counts = array_column($f->json('data.categories'), 'count', 'slug');
        $this->assertSame([2, 1], [$counts['peinture'], $counts['sculpture']]);
        $this->assertSame(3, array_sum($counts));
        $this->assertSame([1, 1, 0, 1], array_column($f->json('data.budgets'), 'count'));
        $en = array_column($this->getJson('/api/v1/artwork-filters', ['Accept-Language' => 'en'])->json('data.categories'), 'name', 'slug');
        $this->assertSame('Painting', $en['peinture']);

        $list = $this->getJson('/api/v1/artworks?tri=prix_asc', ['Accept-Language' => 'fr'])->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.dimensions', 'Format A3', 'texte libre sans largeur ni hauteur')
            ->assertJsonPath('data.1.dimensions', '90 × 70 cm')
            ->assertJsonPath('data.1.artist', 'Galerie Aya')
            ->assertJsonPath('data.1.status', 'available');
        $this->assertSame(['petit-format', 'lagune', 'gardien'], array_column($list->json('data'), 'slug'));
        $this->assertStringEndsWith('/storage/a.jpg', $list->json('data.0.image'));

        $this->assertSame(['gardien'], array_column($this->getJson('/api/v1/artworks?budget=luxury')->json('data'), 'slug'));
        $this->assertSame(['lagune'], array_column($this->getJson('/api/v1/artworks?q=lag')->json('data'), 'slug'));
        $this->assertCount(2, $this->getJson('/api/v1/artworks?categorie='.$this->painting->id)->json('data'));
        $this->getJson('/api/v1/artworks?budget=zzz')->assertUnprocessable();
        $this->getJson('/api/v1/artworks?tri=zzz')->assertUnprocessable();
    }

    public function test_detail_dimensions_editions_purchase_delivery_artist_and_views(): void
    {
        $a = $this->artwork('Lagune', 185000, ['accepts_offers' => true, 'min_offer_xof' => 148000, 'layaway_allowed' => true, 'description' => ' Une toile. ']);
        ArtworkEdition::create(['artwork_id' => $a->id, 'label' => 'Tirage A3', 'width_cm' => 30, 'height_cm' => 42, 'price_xof' => 35000, 'edition_size' => 25, 'sold_count' => 5, 'is_active' => true]);
        ArtworkEdition::create(['artwork_id' => $a->id, 'label' => 'Inactif', 'price_xof' => 1000, 'edition_size' => 2, 'is_active' => false]);
        $big = $this->artwork('Gardien', 650000, ['width_cm' => 45, 'height_cm' => 160, 'depth_cm' => 40]);
        $this->artwork('Vendue', 90000, ['status' => Artwork::STATUS_SOLD, 'stock_quantity' => 0]);

        $res = $this->getJson('/api/v1/artworks/lagune', ['Accept-Language' => 'fr'])->assertOk()
            ->assertJsonPath('data.description', 'Une toile.')
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.size.is_large', false)
            ->assertJsonPath('data.editions_from_xof', 35000)
            ->assertJsonCount(1, 'data.editions')
            ->assertJsonPath('data.editions.0.remaining', 20)
            ->assertJsonPath('data.purchase.available', true)
            ->assertJsonPath('data.purchase.min_offer_xof', 148000)
            ->assertJsonPath('data.certificate.included', true)
            ->assertJsonPath('data.delivery.returns_days', ArtworkOrder::RETURN_DAYS)
            ->assertJsonPath('data.artist_profile.name', 'Galerie Aya')
            ->assertJsonCount(2, 'data.others');
        $this->assertSame([['pickup', 0], ['abidjan', 5000], ['country', 15000]], array_map(fn ($o) => [$o['key'], $o['fee_xof']], $res->json('data.delivery.options')));
        $this->assertSame(1, $a->fresh()->views_count);

        $this->assertSame('45 × 160 × 40 cm', $this->getJson('/api/v1/artworks/gardien')->json('data.dimensions'));
        $this->assertSame([0, 15000, 25000], array_column($this->getJson('/api/v1/artworks/gardien')->json('data.delivery.options'), 'fee_xof'), 'grand format : supplément');
        $this->assertTrue($big->fresh()->isLarge());

        $this->getJson('/api/v1/artworks/vendue')->assertOk()->assertJsonPath('data.status', 'sold')->assertJsonPath('data.purchase.available', false);
        $this->artwork('Brouillon', 1000, ['status' => Artwork::STATUS_DRAFT]);
        $this->getJson('/api/v1/artworks/brouillon')->assertNotFound();
    }

    public function test_certificate_only_when_paid_and_with_the_right_code(): void
    {
        $a = $this->artwork('Lagune', 185000);
        $order = ArtworkOrder::create([
            'artwork_id' => $a->id, 'provider_id' => $this->artist->id, 'buyer_user_id' => User::factory()->create()->id,
            'unit_price_xof' => 185000, 'amount_total_xof' => 185000, 'commission_percent' => 15, 'commission_amount_xof' => 27750,
            'artist_net_amount_xof' => 157250, 'currency' => 'XOF', 'status' => ArtworkOrder::STATUS_PENDING_PAYMENT,
            'gateway' => 'cinetpay', 'buyer_name' => 'Mariam', 'buyer_email' => 'mariam@example.ci',
        ]);
        $url = "/api/v1/art-certificates/{$order->id}/{$order->certificateCode()}";

        $this->getJson($url)->assertNotFound();
        $order->forceFill(['status' => ArtworkOrder::STATUS_PAID, 'paid_at' => now()])->save();

        $this->getJson($url)->assertOk()
            ->assertJsonPath('data.number', 'TI-ART-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT))
            ->assertJsonPath('data.artwork.title', 'Lagune')
            ->assertJsonPath('data.artist', 'Galerie Aya')
            ->assertJsonPath('data.edition', null)
            ->assertJsonPath('data.web_url', url($order->certificateVerifyUrl()));
        $this->getJson(strtolower($url))->assertOk();
        $this->getJson("/api/v1/art-certificates/{$order->id}/000000000000")->assertNotFound();
        $this->getJson("/api/v1/art-certificates/{$order->id}/pas-un-code")->assertNotFound();
        $this->getJson('/api/v1/art-certificates/9999/'.$order->certificateCode())->assertNotFound();
    }
}
