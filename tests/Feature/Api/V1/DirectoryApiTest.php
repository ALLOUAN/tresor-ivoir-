<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\ArtistProfile;
use App\Models\Artwork;
use App\Models\ArtworkCategory;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\Restaurant;
use App\Models\TouristCity;
use App\Models\TransportCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — annuaire : les 7 secteurs et leurs établissements, comme les pages de liste du site. */
class DirectoryApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    private TouristCity $city;

    protected function setUp(): void
    {
        parent::setUp();
        $roots = [
            ['hotels', 'Hôtels & Hébergements', 'Hotels & Accommodations'], ['restaurants', 'Restaurants & Gastronomie', 'Restaurants & Gastronomy'],
            ['sites-touristiques', 'Sites Touristiques', 'Tourist Sites'], ['agences-voyages', 'Agences de Voyages & Tours', 'Travel Agencies & Tours'],
            ['loisirs-culture', 'Loisirs & Culture', 'Leisure & Culture'], ['transports', 'Transports & Mobilité', 'Transport & Mobility'],
            ['art-creations', 'Art & Créations', 'Art & Creations'],
        ];
        foreach ($roots as $i => [$slug, $fr, $en]) {
            ProviderCategory::updateOrCreate(['slug' => $slug], ['name_fr' => $fr, 'name_en' => $en, 'is_active' => true, 'parent_id' => null, 'sort_order' => $i + 1]);
        }
        ProviderCategory::create(['slug' => 'hotels-luxe', 'name_fr' => 'Hôtels de luxe', 'name_en' => 'Luxury', 'is_active' => true, 'parent_id' => ProviderCategory::where('slug', 'hotels')->value('id')]);
        $this->city = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true, 'region_administrative' => 'Lagunes']);
    }

    private function stay(string $name, array $over = []): Accommodation
    {
        return Accommodation::create($over + ['city_id' => $this->city->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'type' => 'hotel', 'is_active' => true, 'stars' => 4, 'room_types' => [['name' => 'Standard', 'price_xof' => 60000]]]);
    }

    public function test_sectors_lists_the_seven_root_sectors_in_order_with_counts(): void
    {
        $this->stay('Hôtel A');
        $this->stay('Hôtel B');
        $this->stay('Hôtel fermé', ['is_active' => false]);
        Restaurant::create(['city_id' => $this->city->id, 'name' => 'Maquis du Plateau', 'slug' => 'maquis-du-plateau', 'is_active' => true]);

        $res = $this->getJson('/api/v1/sectors', self::FR)->assertOk()->assertJsonStructure(['data' => [['slug', 'name', 'icon', 'count']]]);
        $this->assertSame(['hotels', 'restaurants', 'sites-touristiques', 'agences-voyages', 'loisirs-culture', 'transports', 'art-creations'], array_column($res->json('data'), 'slug'));
        $this->assertSame([2, 1, 0, 0, 0, 0, 0], array_column($res->json('data'), 'count'), 'établissements actifs seulement');
        $this->assertSame(['stay', 'food', 'site', 'agency', 'leisure', 'transport', 'art'], array_column($res->json('data'), 'icon'));
        $this->assertSame('Hôtels & Hébergements', $res->json('data.0.name'));

        $this->getJson('/api/v1/sectors', ['Accept-Language' => 'en'])->assertJsonPath('data.0.name', 'Hotels & Accommodations');
    }

    public function test_inactive_sector_is_hidden_and_unknown_sector_is_not_found(): void
    {
        ProviderCategory::where('slug', 'transports')->update(['is_active' => false]);
        $this->assertNotContains('transports', array_column($this->getJson('/api/v1/sectors')->json('data'), 'slug'));
        $this->getJson('/api/v1/sectors/transports/establishments')->assertNotFound();
        $this->getJson('/api/v1/sectors/inexistant/establishments')->assertNotFound();
        $this->getJson('/api/v1/sectors/hotels-luxe/establishments')->assertNotFound(); // sous-catégorie : pas un secteur
    }

    public function test_establishments_are_paginated_in_the_site_order_with_card_data(): void
    {
        foreach (range(1, 23) as $i) {
            $this->stay("Hôtel $i", ['views_count' => $i]);
        }
        $this->stay('Hôtel mis en avant', ['is_featured' => true, 'views_count' => 0, 'stars' => 5, 'room_types' => [['name' => 'Suite', 'price_xof' => 250000], ['name' => 'Supérieure', 'price_xof' => 150000]], 'amenities' => [['label' => 'Piscine'], ['label' => 'Wi-Fi']]]);

        $page1 = $this->getJson('/api/v1/sectors/hotels/establishments?per_page=10', self::FR)->assertOk()
            ->assertJsonStructure(['data' => [['id', 'slug', 'sector', 'name', 'badge', 'description', 'city', 'location', 'image', 'photo_count', 'stars', 'price_from', 'currency', 'rating', 'reviews', 'verified', 'free_cancellation', 'amenities', 'provider_id', 'web_url', 'path', 'map_url']], 'links', 'meta' => ['current_page', 'last_page', 'per_page', 'total']])
            ->assertJsonPath('meta.total', 24)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('sector', 'hotels');
        $first = $page1->json('data.0');
        $this->assertSame('Hôtel mis en avant', $first['name'], 'mis en avant d\'abord, comme sur le site');
        $this->assertSame(['Hôtel 23', 'Hôtel 22'], array_column(array_slice($page1->json('data'), 1, 2), 'name'), 'puis les plus consultés');
        $this->assertSame([5, 150000, 'hotels', 'Abidjan', 'Abidjan · Lagunes', ['Piscine', 'Wi-Fi']], [$first['stars'], $first['price_from'], $first['sector'], $first['city'], $first['location'], $first['amenities']]);
        $this->assertStringEndsWith('/residences-hotels/hotel-mis-en-avant', $first['web_url'], 'fiche de l\'établissement');
        $this->assertSame('/residences-hotels/hotel-mis-en-avant', $first['path']);

        $page3 = $this->getJson('/api/v1/sectors/hotels/establishments?per_page=10&page=3')->assertOk();
        $this->assertCount(4, $page3->json('data'));
        $all = array_merge($page1->json('data'), $this->getJson('/api/v1/sectors/hotels/establishments?per_page=10&page=2')->json('data'), $page3->json('data'));
        $this->assertCount(24, array_unique(array_column($all, 'id')), 'ni doublon ni oubli entre les pages');

        $this->getJson('/api/v1/sectors/hotels/establishments?per_page=51', self::FR)->assertUnprocessable()->assertJsonValidationErrors('per_page');
        $this->getJson('/api/v1/sectors/hotels/establishments?page=0', self::FR)->assertUnprocessable();
    }

    public function test_each_sector_links_to_its_own_site_page(): void
    {
        Restaurant::create(['city_id' => $this->city->id, 'name' => 'Maquis du Plateau', 'slug' => 'maquis-du-plateau', 'is_active' => true, 'short_description' => '<p>Cuisine <b>ivoirienne</b></p>']);
        TransportCompany::create(['city_id' => $this->city->id, 'name' => 'UTB', 'slug' => 'utb', 'is_active' => true]);

        $r = $this->getJson('/api/v1/sectors/restaurants/establishments')->assertOk()->json('data.0');
        $this->assertSame(['/restaurants/maquis-du-plateau', 'Cuisine ivoirienne', null, null], [$r['path'], $r['description'], $r['price_from'], $r['stars']]);
        $this->assertSame('/transports/utb', $this->getJson('/api/v1/sectors/transports/establishments')->json('data.0.path'));
    }

    public function test_art_sector_lists_active_artists_with_their_works(): void
    {
        $cat = ProviderCategory::where('slug', 'art-creations')->first();
        $ac = ArtworkCategory::create(['slug' => 'peinture', 'name_fr' => 'Peinture', 'name_en' => 'Painting', 'is_active' => true]);
        $make = function (string $name, string $status, int $works) use ($cat, $ac) {
            $p = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'status' => $status, 'is_verified' => true]);
            $profile = ArtistProfile::forProvider($p);
            for ($i = 0; $i < $works; $i++) {
                Artwork::create(['provider_id' => $p->id, 'category_id' => $ac->id, 'title' => "$name $i", 'slug' => \Illuminate\Support\Str::slug("$name $i"), 'price_xof' => 100000, 'stock_quantity' => 1, 'images' => [], 'status' => Artwork::STATUS_PUBLISHED]);
            }

            return $profile;
        };
        $make('Atelier Koffi', 'active', 1);
        $make('Galerie Aya', 'active', 3);
        $make('Artiste suspendu', 'suspended', 5);

        $this->assertSame(2, collect($this->getJson('/api/v1/sectors')->json('data'))->firstWhere('slug', 'art-creations')['count']);
        $res = $this->getJson('/api/v1/sectors/art-creations/establishments')->assertOk();
        $this->assertSame(['Galerie Aya', 'Atelier Koffi'], array_column($res->json('data'), 'name'), 'le plus d\'œuvres d\'abord');
        $this->assertSame([3, 'art-creations', true], [$res->json('data.0.photo_count'), $res->json('data.0.sector'), $res->json('data.0.verified')]);
        $this->assertStringStartsWith('/artistes/', $res->json('data.0.path'));
    }

    public function test_site_pages_using_the_shared_listing_still_render(): void
    {
        $this->stay('Hôtel A');
        $this->get('/nos-etablissements')->assertOk()->assertSee('Hôtel A');
    }
}
