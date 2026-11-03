<?php

namespace Tests\Feature\Api\V1;

use App\Models\TouristCategory;
use App\Models\TouristCity;
use App\Models\TouristSite;
use App\Models\TripPlan;
use App\Models\User;
use App\Services\Ai\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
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

    private function seedPlaces(): void
    {
        $city = TouristCity::where('slug', 'abidjan')->first();
        $cat = TouristCategory::create(['name' => 'Musées', 'slug' => 'musees']);
        TouristSite::create(['city_id' => $city->id, 'category_id' => $cat->id, 'name' => 'Musée des Civilisations', 'slug' => 'musee-civilisations', 'is_active' => true, 'latitude' => 5.33, 'longitude' => -4.018]);
        TouristSite::create(['city_id' => $city->id, 'category_id' => $cat->id, 'name' => 'Cathédrale Saint-Paul', 'slug' => 'cathedrale', 'is_active' => true, 'latitude' => 5.335, 'longitude' => -4.02]);
        Catalog::forget();
    }

    private function request(array $over = []): array
    {
        return $over + ['city_ids' => [TouristCity::where('slug', 'abidjan')->value('id')], 'days' => 2, 'travelers' => 2, 'budget_xof' => 250000, 'interests' => ['culture'], 'pace' => 'modere', 'start_date' => now()->addWeek()->toDateString()];
    }

    public function test_plan_is_computed_narrated_and_saved_like_on_the_website(): void
    {
        $this->seedPlaces();
        $res = $this->postJson('/api/v1/trips', $this->request())->assertCreated()
            ->assertJsonStructure(['data' => ['uuid', 'url', 'created_at', 'engine', 'plan' => ['ok', 'params', 'warnings', 'summary' => ['days', 'travelers', 'total_cost', 'cities'], 'days' => [['index', 'date', 'city', 'stops']]], 'story' => ['intro', 'days']]]);

        $this->assertSame('template', $res->json('data.engine'), 'sans modèle de langage configuré : rédaction déterministe');
        $this->assertCount(2, $res->json('data.plan.days'));
        $this->assertCount(2, $res->json('data.story.days'), 'un texte par jour');
        $titles = collect($res->json('data.plan.days'))->flatMap(fn ($d) => array_column($d['stops'], 'title'))->all();
        $this->assertContains('Musée des Civilisations', $titles, 'étapes tirées du catalogue publié');

        $trip = TripPlan::where('uuid', $res->json('data.uuid'))->firstOrFail();
        $this->assertNull($trip->user_id, 'visiteur sans compte');
        $this->assertStringEndsWith('/mon-sejour/'.$trip->uuid, $res->json('data.url'), 'même page que sur le site (partage)');

        $this->getJson('/api/v1/trips/'.$trip->uuid)->assertOk()
            ->assertJsonPath('data.uuid', $trip->uuid)
            ->assertJsonPath('data.story', $res->json('data.story'));
    }

    public function test_plan_is_attached_to_the_account_when_signed_in(): void
    {
        $this->seedPlaces();
        $user = User::factory()->create();
        $uuid = $this->postJson('/api/v1/trips', $this->request(), ['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken])->assertCreated()->json('data.uuid');
        $this->assertSame($user->id, TripPlan::where('uuid', $uuid)->value('user_id'));
    }

    public function test_invalid_requests_are_refused_with_field_errors(): void
    {
        $this->postJson('/api/v1/trips', $this->request(['city_ids' => []]))->assertUnprocessable()->assertJsonValidationErrors('city_ids');
        $this->postJson('/api/v1/trips', $this->request(['budget_xof' => 500, 'pace' => 'vite', 'days' => 99]))->assertUnprocessable()
            ->assertJsonValidationErrors(['budget_xof', 'pace', 'days']);
        // Ville inexistante ou inactive : refusée par le planificateur, message en clair sur le champ.
        $inactive = TouristCity::where('slug', 'inactive')->value('id');
        $this->postJson('/api/v1/trips', $this->request(['city_ids' => [$inactive]]), ['Accept-Language' => 'fr'])->assertUnprocessable()
            ->assertJsonPath('errors.city_ids.0', 'Choisissez au moins une destination.');
        $this->assertSame(0, TripPlan::count());
    }

    public function test_language_model_failure_falls_back_to_the_deterministic_text(): void
    {
        $this->seedPlaces();
        config(['ai.llm.driver' => 'anthropic', 'ai.llm.api_key' => 'k']);
        Http::fake(['api.anthropic.com/*' => Http::response([], 529)]);

        $this->postJson('/api/v1/trips', $this->request())->assertCreated()->assertJsonPath('data.engine', 'template');
        Http::assertSentCount(1);
    }

    public function test_texts_follow_the_language_of_the_request(): void
    {
        $this->seedPlaces();
        $fr = $this->postJson('/api/v1/trips', $this->request(), ['Accept-Language' => 'fr'])->assertCreated();
        $this->assertStringStartsWith('Votre séjour de 2 jours à Abidjan pour 2 personnes, avec un coût estimé à', $fr->json('data.story.intro'));
        $this->assertStringContainsString('Le matin, rendez-vous à', $fr->json('data.story.days.0'));
        $this->assertContains('Aucun hébergement publié à Abidjan : prévoyez votre logement séparément.', $fr->json('data.plan.warnings'));

        $en = $this->postJson('/api/v1/trips', $this->request(), ['Accept-Language' => 'en'])->assertCreated();
        $this->assertStringStartsWith('Your trip to Abidjan: 2 days for 2 people, with an estimated cost of', $en->json('data.story.intro'));
        $this->assertStringContainsString('In the morning, head to', $en->json('data.story.days.0'));
        $this->assertContains('No accommodation listed in Abidjan: arrange your stay separately.', $en->json('data.plan.warnings'));
        $meal = collect($en->json('data.plan.days.0.stops'))->firstWhere('kind', 'free_meal');
        $this->assertSame('Free meal', $meal['title']);
        $site = collect($en->json('data.plan.days.0.stops'))->firstWhere('kind', 'activity');
        $this->assertSame('Tourist site', $site['item']['type_label'], 'type traduit à la lecture');
        $this->getJson('/api/v1/trips/'.$en->json('data.uuid'), ['Accept-Language' => 'fr'])
            ->assertJsonPath('data.plan.days.0.stops.0.item.type_label', 'Site touristique');
        $this->assertSame('Déjeuner', $meal['slot'], 'créneau : identifiant stable, traduit par l\'application');
        // Même programme dans les deux langues : seule la rédaction change.
        $this->assertSame(
            collect($fr->json('data.plan.days'))->flatMap(fn ($d) => array_column($d['stops'], 'item'))->pluck('key')->all(),
            collect($en->json('data.plan.days'))->flatMap(fn ($d) => array_column($d['stops'], 'item'))->pluck('key')->all(),
        );
    }

    public function test_account_lists_saves_and_removes_trips(): void
    {
        $this->seedPlaces();
        $user = User::factory()->create();
        $auth = ['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken, 'Accept-Language' => 'fr'];

        // Composé connecté : déjà dans le compte.
        $mine = $this->postJson('/api/v1/trips', $this->request(), $auth)->assertCreated()->assertJsonPath('data.saved', true)->json('data.uuid');
        // Composé sans compte, puis enregistré après connexion.
        $this->app['auth']->forgetGuards();
        $guest = $this->postJson('/api/v1/trips', $this->request(['days' => 1]))->assertCreated()->assertJsonPath('data.saved', false)->json('data.uuid');
        $this->getJson('/api/v1/trips/'.$guest, $auth)->assertJsonPath('data.saved', false);
        $this->postJson('/api/v1/trips/'.$guest.'/save', [], $auth)->assertOk()->assertJsonPath('data.saved', true);
        $this->postJson('/api/v1/trips/'.$guest.'/save', [], $auth)->assertOk(); // sans effet la seconde fois
        $this->assertSame($user->id, TripPlan::where('uuid', $guest)->value('user_id'));

        $list = $this->getJson('/api/v1/trips', $auth)->assertOk()
            ->assertJsonStructure(['data' => [['uuid', 'created_at', 'start_date', 'days', 'travelers', 'cities', 'total_cost', 'budget']]])
            ->json('data');
        $this->assertSame([$guest, $mine], array_column($list, 'uuid'), 'les plus récents d\'abord');
        $this->assertSame([1, 2], array_column($list, 'days'));
        $this->assertSame(['Abidjan'], $list[0]['cities']);

        // Retiré du compte : n'apparaît plus, mais le lien reste valable.
        $this->deleteJson('/api/v1/trips/'.$mine.'/save', [], $auth)->assertNoContent();
        $this->assertSame([$guest], array_column($this->getJson('/api/v1/trips', $auth)->json('data'), 'uuid'));
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/trips/'.$mine)->assertOk()->assertJsonPath('data.saved', false);
    }

    public function test_account_trips_are_private_to_their_owner(): void
    {
        $this->seedPlaces();
        $owner = ['Authorization' => 'Bearer '.User::factory()->create()->createToken('t')->plainTextToken];
        $uuid = $this->postJson('/api/v1/trips', $this->request(), $owner)->json('data.uuid');
        $this->app['auth']->forgetGuards();

        $other = ['Authorization' => 'Bearer '.User::factory()->create()->createToken('t')->plainTextToken, 'Accept-Language' => 'fr'];
        $this->getJson('/api/v1/trips', $other)->assertOk()->assertExactJson(['data' => []]);
        $this->postJson('/api/v1/trips/'.$uuid.'/save', [], $other)->assertForbidden()->assertJsonPath('message', 'Ce séjour est enregistré dans un autre compte.');
        $this->deleteJson('/api/v1/trips/'.$uuid.'/save', [], $other)->assertNotFound();
        $this->getJson('/api/v1/trips/'.$uuid, $other)->assertOk()->assertJsonPath('data.saved', false);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/trips')->assertUnauthorized();
        $this->postJson('/api/v1/trips/'.$uuid.'/save')->assertUnauthorized();
        $this->deleteJson('/api/v1/trips/'.$uuid.'/save')->assertUnauthorized();
    }

    public function test_unknown_trip_is_not_found(): void
    {
        $this->getJson('/api/v1/trips/'.Str::uuid())->assertNotFound();
        $this->getJson('/api/v1/trips/pas-un-uuid')->assertNotFound();
    }

    public function test_website_form_still_creates_the_same_trip(): void
    {
        $this->seedPlaces();
        $res = $this->post('/mon-sejour', $this->request());
        $trip = TripPlan::firstOrFail();
        $res->assertRedirect(route('trip.show', $trip->uuid));
        $this->assertSame('template', $trip->engine);
    }
}
