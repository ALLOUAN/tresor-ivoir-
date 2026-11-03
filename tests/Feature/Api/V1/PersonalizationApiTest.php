<?php

namespace Tests\Feature\Api\V1;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Personnalisation « Pour vous » : consultations de fiches (site et application) et préférences déclarées.
 * Les consultations alimentent le filtrage collaboratif ; une même fiche n'est comptée qu'une fois par demi-heure.
 */
class PersonalizationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Carbon::setTestNow('2026-11-03 10:00:00');
    }

    private function event(string $title = 'Festival des masques'): Event
    {
        $category = EventCategory::firstOrCreate(['slug' => 'divers'], ['name_fr' => 'Divers', 'sort_order' => 99]);
        $author = User::firstOrCreate(['email' => 'redaction@exemple.ci'], [
            'first_name' => 'Rédaction', 'last_name' => 'TI', 'password_hash' => bcrypt('x'), 'role' => 'editor', 'is_active' => true,
        ]);

        return Event::create([
            'category_id' => $category->id, 'created_by' => $author->id,
            'title_fr' => $title, 'slug' => Str::slug($title), 'description_fr' => '<p>Texte</p>',
            'starts_at' => '2026-11-20 20:00:00', 'status' => 'published', 'city' => 'Abidjan',
            'is_free' => true, 'price' => 0, 'published_at' => now(),
        ]);
    }

    private function views(): array
    {
        return DB::table('ai_interactions')->get(['user_id', 'session_key', 'item_type', 'item_id', 'action'])
            ->map(fn ($r) => (array) $r)->all();
    }

    // ── Site web (comportement existant, protégé avant la mise en commun avec l'API) ──

    public function test_website_records_views_once_per_half_hour_and_respects_do_not_track(): void
    {
        $e = $this->event();

        // Visiteur anonyme : rattaché à sa session.
        $this->get('/evenements/'.$e->slug)->assertOk();
        $this->assertNotNull($this->views()[0]['session_key'] ?? null);
        DB::table('ai_interactions')->delete();

        // Compte connecté : identité stable d'une requête à l'autre, d'où le dédoublonnage.
        $user = User::factory()->create();
        $this->actingAs($user)->get('/evenements/'.$e->slug)->assertOk();
        $this->actingAs($user)->get('/evenements/'.$e->slug)->assertOk();
        $views = $this->views();
        $this->assertCount(1, $views);
        $this->assertSame([$user->id, 'event', $e->id, 'view'], [(int) $views[0]['user_id'], $views[0]['item_type'], (int) $views[0]['item_id'], $views[0]['action']]);

        DB::table('ai_interactions')->delete();
        $this->withHeader('DNT', '1')->get('/evenements/'.$e->slug)->assertOk();
        $this->assertCount(0, $this->views());
    }

    // ── Application mobile ──

    private const DEVICE = '3f2b8c1e-7a4d-4e9b-9c21-5d6e7f8a9b0c';

    private function token(?User $user = null): array
    {
        $user ??= User::factory()->create();

        return [$user, ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken]];
    }

    public function test_app_views_are_tied_to_the_installation_or_the_account_once_per_half_hour(): void
    {
        $e = $this->event();

        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], ['X-Device-Id' => self::DEVICE])
            ->assertStatus(202)->assertJsonPath('data.recorded', true);
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], ['X-Device-Id' => self::DEVICE])->assertStatus(202);
        $views = $this->views();
        $this->assertCount(1, $views, 'une seule fois par demi-heure');
        $this->assertNull($views[0]['user_id']);
        $this->assertSame(16, strlen($views[0]['session_key']));
        $this->assertStringNotContainsString(substr(self::DEVICE, 0, 8), $views[0]['session_key'], 'identifiant jamais stocké en clair');

        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], ['X-Device-Id' => 'autre-installation-0001'])->assertStatus(202);
        $this->assertCount(2, $this->views(), 'autre installation, autre visiteur');

        [$user, $auth] = $this->token();
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], $auth + ['X-Device-Id' => self::DEVICE])->assertStatus(202);
        $this->assertSame(1, DB::table('ai_interactions')->where('user_id', $user->id)->count(), 'connecté : rattaché au compte');
    }

    public function test_app_views_are_not_recorded_without_identity_or_with_do_not_track_and_are_validated(): void
    {
        $e = $this->event();
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id])->assertStatus(202)->assertJsonPath('data.recorded', false);
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], ['X-Device-Id' => 'court'])->assertJsonPath('data.recorded', false);
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], ['X-Device-Id' => self::DEVICE, 'DNT' => '1'])->assertJsonPath('data.recorded', false);
        $this->assertCount(0, $this->views());

        $this->postJson('/api/v1/interactions', ['item_key' => 'article:1'], ['X-Device-Id' => self::DEVICE])->assertStatus(422)->assertJsonValidationErrors('item_key');
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:999999'], ['X-Device-Id' => self::DEVICE])->assertStatus(404);
    }

    public function test_guest_preferences_sent_with_the_request_and_installation_history_personalize_suggestions(): void
    {
        $this->getJson('/api/v1/recommendations')->assertOk()->assertJsonPath('data.personalized', false);
        $this->getJson('/api/v1/recommendations?interests=nature,inconnu&budget=eco&travel_type=couple')->assertOk()->assertJsonPath('data.personalized', true);
        $this->getJson('/api/v1/home?interests=plage')->assertOk()->assertJsonPath('data.for_you.personalized', true);
        $this->getJson('/api/v1/recommendations?interests=inconnu&budget=luxe')->assertOk()->assertJsonPath('data.personalized', false);

        $e = $this->event();
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], ['X-Device-Id' => self::DEVICE]);
        Cache::forget('ai.matrix');
        $this->getJson('/api/v1/recommendations', ['X-Device-Id' => self::DEVICE])->assertOk()->assertJsonPath('data.personalized', true);
    }

    public function test_reasons_are_given_in_the_visitor_language_with_unchanged_french_wording(): void
    {
        $city = \App\Models\TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true, 'latitude' => 5.345, 'longitude' => -4.024]);
        $cat = \App\Models\TouristCategory::create(['name' => 'Musées', 'slug' => 'musees']);
        \App\Models\TouristSite::create(['city_id' => $city->id, 'category_id' => $cat->id, 'name' => 'Musée des Civilisations', 'slug' => 'musee-civilisations',
            'is_active' => true, 'description' => 'Musée du patrimoine et des traditions : masques, histoire et culture ivoirienne.']);
        \App\Services\Ai\Catalog::forget();

        $reasons = fn (string $lang) => collect($this->getJson('/api/v1/recommendations?interests=culture', ['Accept-Language' => $lang])->assertOk()->json('data.items'))
            ->firstWhere('title', 'Musée des Civilisations')['reasons'] ?? [];

        $this->assertContains('Correspond à votre goût : Culture & traditions', $reasons('fr'), 'texte français identique à celui du site');
        $this->assertContains('Matches your taste: Culture & traditions', $reasons('en'));

        $label = fn (string $lang) => collect($this->getJson('/api/v1/recommendations?interests=culture', ['Accept-Language' => $lang])->json('data.items'))
            ->firstWhere('title', 'Musée des Civilisations')['type_label'] ?? null;
        $this->assertSame(['Site touristique', 'Tourist site'], [$label('fr'), $label('en')], 'type traduit aussi');
    }

    public function test_account_preferences_are_shared_with_the_website_and_validated(): void
    {
        $this->getJson('/api/v1/preferences')->assertUnauthorized();
        [$user, $auth] = $this->token();
        $this->getJson('/api/v1/preferences', $auth)->assertOk()
            ->assertExactJson(['data' => ['interests' => [], 'budget' => null, 'travel_type' => null, 'home_city_id' => null]]);

        $this->putJson('/api/v1/preferences', ['interests' => ['culture', 'plage'], 'budget' => 'confort', 'travel_type' => 'famille'], $auth)
            ->assertOk()->assertJsonPath('data.interests', ['culture', 'plage'])->assertJsonPath('data.budget', 'confort');
        $stored = json_decode((string) DB::table('ai_profiles')->where('user_id', $user->id)->value('interests'), true);
        $this->assertSame(['culture', 'plage'], $stored, 'même table que la page /pour-vous du site');
        $this->getJson('/api/v1/preferences', $auth)->assertJsonPath('data.travel_type', 'famille');
        $this->getJson('/api/v1/recommendations', $auth)->assertJsonPath('data.personalized', true);

        $this->putJson('/api/v1/preferences', ['interests' => ['inconnu'], 'budget' => 'luxe', 'home_city_id' => 99999], $auth)
            ->assertStatus(422)->assertJsonValidationErrors(['interests.0', 'budget', 'home_city_id']);
    }

    public function test_erasing_personalization_data_for_an_account_or_an_installation(): void
    {
        // Visiteurs d'abord : dans les tests, l'utilisateur d'un jeton reste résolu pour les requêtes suivantes.
        $e = $this->event();
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], ['X-Device-Id' => self::DEVICE]);
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], ['X-Device-Id' => 'autre-installation-0001']);
        $this->assertCount(2, $this->views());
        $this->deleteJson('/api/v1/preferences', [], ['X-Device-Id' => self::DEVICE])->assertNoContent();
        $this->assertCount(1, $this->views(), 'seules les consultations de cette installation');

        [$user, $auth] = $this->token();
        $this->putJson('/api/v1/preferences', ['interests' => ['nature']], $auth)->assertOk();
        $this->postJson('/api/v1/interactions', ['item_key' => 'event:'.$e->id], $auth);
        $this->assertCount(2, $this->views());

        $this->deleteJson('/api/v1/preferences', [], $auth)->assertNoContent();
        $this->assertSame(0, DB::table('ai_interactions')->where('user_id', $user->id)->count());
        $this->assertSame(0, DB::table('ai_profiles')->where('user_id', $user->id)->count());
        $this->assertCount(1, $this->views(), 'les autres visiteurs ne sont pas touchés');
    }
}
