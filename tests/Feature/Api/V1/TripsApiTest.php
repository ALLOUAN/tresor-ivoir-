<?php

namespace Tests\Feature\Api\V1;

use App\Models\TouristCity;
use App\Models\User;
use App\Services\Ai\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** API mobile — « Mon séjour » : même planificateur que la page /mon-sejour du site. */
class TripsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true, 'latitude' => 5.345, 'longitude' => -4.024]);
        TouristCity::create(['name' => 'Grand-Bassam', 'slug' => 'grand-bassam', 'is_active' => true, 'latitude' => 5.2, 'longitude' => -3.74]);
        TouristCity::create(['name' => 'Ville inactive', 'slug' => 'inactive', 'is_active' => false]);
        Catalog::forget();
    }

    public function test_options_expose_the_planner_cities_limits_and_paces(): void
    {
        $res = $this->getJson('/api/v1/trips/options')->assertOk()
            ->assertJsonStructure(['data' => ['cities' => [['id', 'name', 'slug']], 'max_cities', 'max_days', 'max_travelers', 'budget' => ['min', 'max', 'default', 'currency'], 'paces' => [['key', 'activities_per_day', 'max_km']]]]);

        $this->assertSame(['Abidjan', 'Grand-Bassam'], array_column($res->json('data.cities'), 'name'), 'villes actives du catalogue');
        $this->assertSame([config('ai.planner.max_cities'), config('ai.planner.max_days'), 12], [$res->json('data.max_cities'), $res->json('data.max_days'), $res->json('data.max_travelers')]);
        $this->assertSame(['calme', 'modere', 'soutenu'], array_column($res->json('data.paces'), 'key'));
        $this->assertSame(250000, $res->json('data.budget.default'), 'budget moyen par défaut');
    }

    public function test_default_budget_follows_the_declared_profile(): void
    {
        $this->getJson('/api/v1/trips/options?budget=eco')->assertJsonPath('data.budget.default', 100000);

        $user = User::factory()->create();
        DB::table('ai_profiles')->insert(['user_id' => $user->id, 'interests' => '[]', 'budget' => 'confort', 'created_at' => now(), 'updated_at' => now()]);
        $this->getJson('/api/v1/trips/options', ['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken])
            ->assertJsonPath('data.budget.default', 500000);
    }
}
