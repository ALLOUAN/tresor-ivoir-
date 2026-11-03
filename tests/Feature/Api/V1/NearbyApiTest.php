<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\ProviderHour;
use App\Models\Restaurant;
use App\Models\TouristCity;
use App\Models\TouristSite;
use App\Services\Ai\Catalog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** API mobile — « Autour de moi » (même calcul que la page web) et villes de repli. */
class NearbyApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $city = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true, 'latitude' => 5.345, 'longitude' => -4.024]);
        TouristCity::create(['name' => 'Sans coordonnées', 'slug' => 'sans-gps', 'is_active' => true]);

        $category = ProviderCategory::create(['slug' => 'resto-'.uniqid(), 'name_fr' => 'Restaurants', 'name_en' => 'Restaurants', 'is_active' => true]);
        $provider = Provider::create(['user_id' => \App\Models\User::factory()->provider()->create()->id, 'category_id' => $category->id, 'name' => 'Maquis du Plateau', 'slug' => 'maquis-plateau', 'status' => 'active']);
        Restaurant::create(['city_id' => $city->id, 'provider_id' => $provider->id, 'name' => 'Maquis du Plateau', 'slug' => 'maquis-du-plateau', 'is_active' => true, 'latitude' => 5.3250, 'longitude' => -4.0200]);
        foreach (range(0, 6) as $dow) {
            ProviderHour::create(['provider_id' => $provider->id, 'day_of_week' => $dow, 'open_time' => '11:00', 'close_time' => '23:00', 'is_closed' => false]);
        }
        $siteCat = \App\Models\TouristCategory::create(['name' => 'Musées', 'slug' => 'musees-'.uniqid()]);
        TouristSite::create(['city_id' => $city->id, 'category_id' => $siteCat->id, 'name' => 'Musée des Civilisations', 'slug' => 'musee-civilisations', 'is_active' => true,
            'latitude' => 5.3300, 'longitude' => -4.0180,
            'schedules' => array_map(fn ($d) => ['day' => $d, 'opens' => '09:00', 'closes' => '17:00', 'closed' => false], ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'])]);
        Accommodation::create(['city_id' => $city->id, 'name' => 'Hôtel Lagune', 'slug' => 'hotel-lagune', 'type' => 'hotel', 'is_active' => true, 'latitude' => 5.3400, 'longitude' => -4.0100]);
        Accommodation::create(['city_id' => $city->id, 'name' => 'Résidence Sans GPS', 'slug' => 'residence-sans-gps', 'type' => 'residence', 'is_active' => true]);
        Catalog::forget();
    }

    private function nearby(array $q = [])
    {
        return $this->getJson('/api/v1/nearby?'.http_build_query($q + ['lat' => 5.33, 'lng' => -4.02]));
    }

    public function test_places_are_sorted_open_first_then_by_travel_time_with_api_format(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-04 12:00', 'Africa/Abidjan'));

        $res = $this->nearby(['radius' => 5])->assertOk()
            ->assertJsonStructure(['data' => [['key', 'type', 'type_label', 'title', 'lat', 'lng', 'distance_km', 'walk_minutes', 'drive_minutes',
                'open_status', 'open_until', 'rating', 'price', 'currency', 'verified', 'image', 'web_url', 'path', 'directions_url']],
                'meta' => ['count', 'radius', 'category', 'open_now', 'now']]);

        $titles = array_column($res->json('data'), 'title');
        $this->assertNotContains('Résidence Sans GPS', $titles, 'sans position exacte : jamais de distance trompeuse');
        $this->assertSame('open', $res->json('data.0.open_status'));
        $kms = array_column(array_filter($res->json('data'), fn ($p) => $p['open_status'] === 'open'), 'distance_km');
        $this->assertSame($kms, collect($kms)->sort()->values()->all(), 'parmi les lieux ouverts, les plus proches d\'abord');
        $musee = collect($res->json('data'))->firstWhere('title', 'Musée des Civilisations');
        $this->assertSame('17:00', $musee['open_until']);
        $this->assertStringStartsWith('/', $musee['path']);
        $this->assertGreaterThanOrEqual($musee['drive_minutes'], $musee['walk_minutes']);
    }

    public function test_category_open_now_and_radius_filters(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-04 08:00', 'Africa/Abidjan')); // restaurant (11 h) et musée (9 h) fermés

        $this->assertSame(['Maquis du Plateau'], array_column($this->nearby(['category' => 'eat'])->json('data'), 'title'));
        $openNow = array_column($this->nearby(['open_now' => 1])->json('data'), 'title');
        $this->assertSame(['Hôtel Lagune'], $openNow, 'à 8 h, seul l\'hôtel (réception continue) est ouvert');
        $this->assertSame([], $this->nearby(['lat' => 6.82, 'lng' => -5.28, 'radius' => 5])->json('data'), 'Yamoussoukro : rien à moins de 5 km');
    }

    public function test_invalid_parameters_are_refused(): void
    {
        $this->getJson('/api/v1/nearby')->assertStatus(422)->assertJsonValidationErrors(['lat', 'lng']);
        $this->nearby(['radius' => 80])->assertStatus(422)->assertJsonValidationErrors('radius');
        $this->nearby(['category' => 'shopping'])->assertStatus(422)->assertJsonValidationErrors('category');
    }

    public function test_cities_with_coordinates_only(): void
    {
        $this->getJson('/api/v1/cities')->assertOk()
            ->assertJsonPath('data.0.name', 'Abidjan')
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'lat', 'lng']]]);
    }
}
