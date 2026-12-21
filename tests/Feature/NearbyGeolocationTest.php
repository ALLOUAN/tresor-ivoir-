<?php

namespace Tests\Feature;

use App\Models\Accommodation;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\ProviderHour;
use App\Models\Restaurant;
use App\Models\TouristCity;
use App\Services\Ai\Catalog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** « Autour de moi » (page web) : ville et quartier détectés, tri par proximité, rayon élargi automatiquement. */
class NearbyGeolocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-11-04 12:00', 'Africa/Abidjan'));
        config(['services.google_maps.server_key' => null]);

        $abidjan = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true, 'latitude' => 5.345, 'longitude' => -4.024]);
        $bassam = TouristCity::create(['name' => 'Grand-Bassam', 'slug' => 'grand-bassam', 'is_active' => true, 'latitude' => 5.211, 'longitude' => -3.738]);
        TouristCity::create(['name' => 'Korhogo', 'slug' => 'korhogo', 'is_active' => true, 'latitude' => 9.458, 'longitude' => -5.629]);

        $category = ProviderCategory::create(['slug' => 'resto-'.uniqid(), 'name_fr' => 'Restaurants', 'name_en' => 'Restaurants', 'is_active' => true]);
        $provider = Provider::create(['user_id' => \App\Models\User::factory()->provider()->create()->id, 'category_id' => $category->id, 'name' => 'Maquis Cocody', 'slug' => 'maquis-cocody', 'status' => 'active']);
        Restaurant::create(['city_id' => $abidjan->id, 'provider_id' => $provider->id, 'name' => 'Maquis Cocody', 'slug' => 'maquis-cocody', 'is_active' => true, 'latitude' => 5.3600, 'longitude' => -3.9900]);
        foreach (range(0, 6) as $dow) {
            ProviderHour::create(['provider_id' => $provider->id, 'day_of_week' => $dow, 'open_time' => '11:00', 'close_time' => '23:00', 'is_closed' => false]);
        }
        Accommodation::create(['city_id' => $abidjan->id, 'name' => 'Hôtel Plateau', 'slug' => 'hotel-plateau', 'type' => 'hotel', 'is_active' => true, 'latitude' => 5.3200, 'longitude' => -4.0200]);
        Accommodation::create(['city_id' => $bassam->id, 'name' => 'Hôtel de la Plage', 'slug' => 'hotel-plage', 'type' => 'hotel', 'is_active' => true, 'latitude' => 5.2000, 'longitude' => -3.7400]);
        Catalog::forget();
    }

    private function places(array $q)
    {
        return $this->getJson('/autour-de-moi/lieux?'.http_build_query($q));
    }

    public function test_gps_position_is_sorted_by_distance_and_marks_the_users_city(): void
    {
        // Riviera (Cocody) : le maquis est à ~1 km, l'hôtel du Plateau à ~5 km, Grand-Bassam à ~30 km.
        $res = $this->places(['lat' => 5.3650, 'lng' => -3.9800, 'radius' => 50, 'gps' => 1])->assertOk();

        $kms = array_column($res->json('places'), 'km');
        $this->assertSame($kms, collect($kms)->sort()->values()->all(), 'strictement du plus proche au plus éloigné');
        $this->assertSame('Maquis Cocody', $res->json('places.0.title'));
        $this->assertSame('Abidjan', $res->json('where.city.name'));
        $this->assertSame('local', $res->json('where.source'), 'sans clé Google : repli sur la ville la plus proche');
        $this->assertSame(2, $res->json('in_city'));

        $bassam = collect($res->json('places'))->firstWhere('title', 'Hôtel de la Plage');
        $this->assertFalse($bassam['in_city'], 'les lieux hors de la ville restent proposés, sans être « dans votre ville »');
        $this->assertSame(['Grand-Bassam'], array_column($res->json('where.nearby_cities'), 'name'), 'Korhogo est trop loin pour être voisine');
    }

    public function test_radius_is_widened_automatically_only_when_asked(): void
    {
        $res = $this->places(['lat' => 5.3650, 'lng' => -3.9800, 'radius' => 2, 'auto' => 1])->assertOk();
        $this->assertTrue($res->json('widened'));
        $this->assertEquals(50, $res->json('radius_used'), 'moins de 6 lieux : on va jusqu\'au rayon maximal');
        $this->assertCount(3, $res->json('places'));

        $fixed = $this->places(['lat' => 5.3650, 'lng' => -3.9800, 'radius' => 2])->assertOk();
        $this->assertFalse($fixed->json('widened'));
        $this->assertSame(['Maquis Cocody'], array_column($fixed->json('places'), 'title'));
    }

    public function test_google_reverse_geocoding_gives_neighbourhood_and_city_and_is_cached(): void
    {
        config(['services.google_maps.server_key' => 'test-key']);
        Http::fake(['maps.googleapis.com/maps/api/geocode/*' => Http::response(['status' => 'OK', 'results' => [[
            'address_components' => [
                ['long_name' => 'Riviera 3', 'types' => ['neighborhood', 'political']],
                ['long_name' => 'Cocody', 'types' => ['sublocality_level_1', 'sublocality', 'political']],
                ['long_name' => 'Abidjan', 'types' => ['locality', 'political']],
                ['long_name' => 'District Autonome d\'Abidjan', 'types' => ['administrative_area_level_1', 'political']],
            ],
        ]]])]);

        $res = $this->places(['lat' => 5.3650, 'lng' => -3.9800, 'radius' => 10, 'gps' => 1])->assertOk();
        $this->assertSame('google', $res->json('where.source'));
        $this->assertSame('Riviera 3, Cocody, Abidjan', $res->json('where.label'));
        $this->assertSame('Riviera 3', $res->json('where.locality'));
        $this->assertSame('Cocody', $res->json('where.commune'));
        $this->assertSame('Abidjan', $res->json('where.city.name'));

        $this->places(['lat' => 5.3651, 'lng' => -3.9801, 'radius' => 10, 'gps' => 1])->assertOk();
        Http::assertSentCount(1); // même position à ~100 m près : réponse en cache

        $this->places(['lat' => 5.211, 'lng' => -3.738, 'radius' => 10])->assertOk();
        Http::assertSentCount(1); // ville choisie à la main : pas d'appel à Google
    }

    public function test_google_failure_falls_back_to_the_nearest_city(): void
    {
        config(['services.google_maps.server_key' => 'test-key']);
        Http::fake(['maps.googleapis.com/*' => Http::response(['status' => 'REQUEST_DENIED', 'error_message' => 'API not enabled'])]);

        $res = $this->places(['lat' => 5.2050, 'lng' => -3.7390, 'radius' => 10, 'gps' => 1])->assertOk();
        $this->assertSame('local', $res->json('where.source'));
        $this->assertSame('Grand-Bassam', $res->json('where.city.name'));
        $this->assertSame('Hôtel de la Plage', $res->json('places.0.title'));
    }
}
