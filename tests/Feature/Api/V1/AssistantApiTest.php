<?php

namespace Tests\Feature\Api\V1;

use App\Models\TouristCategory;
use App\Models\TouristCity;
use App\Models\TouristSite;
use App\Services\Ai\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** API mobile — assistant : même service que le widget du site. */
class AssistantApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['ai.maps_grounding' => ['enabled' => false, 'api_key' => null, 'model' => 'x'], 'ai.chat.driver' => 'extractive']);
        $city = TouristCity::create(['name' => 'Grand-Bassam', 'slug' => 'grand-bassam', 'is_active' => true, 'latitude' => 5.2, 'longitude' => -3.74]);
        $cat = TouristCategory::create(['name' => 'Musées', 'slug' => 'musees']);
        TouristSite::create([
            'city_id' => $city->id, 'category_id' => $cat->id, 'name' => 'Musée national du Costume', 'slug' => 'musee-costume', 'is_active' => true,
            'short_description' => 'Le Musée national du Costume de Grand-Bassam présente les costumes traditionnels des peuples de Côte d\'Ivoire.',
            'description' => 'Installé dans l\'ancien palais des gouverneurs, le Musée national du Costume expose masques, parures et costumes traditionnels. Ouvert du mardi au dimanche.',
            'latitude' => 5.197, 'longitude' => -3.738,
        ]);
        Catalog::forget();
    }

    public function test_answer_cites_published_listings_like_the_site_widget(): void
    {
        $res = $this->postJson('/api/v1/assistant/messages', ['message' => 'Que présente le Musée national du Costume de Grand-Bassam ?'], self::FR)->assertOk()
            ->assertJsonStructure(['data' => ['id', 'status', 'answer', 'sources', 'handoff', 'suggestions', 'lang', 'engine', 'maps_widget']]);

        $this->assertSame('answered', $res->json('data.status'), $res->json('data.answer'));
        $this->assertSame('fr', $res->json('data.lang'));
        $this->assertNotEmpty($res->json('data.sources'));
        $this->assertSame('Musée national du Costume', $res->json('data.sources.0.title'));
        $this->assertStringContainsString('/musee-costume', $res->json('data.sources.0.url'));
        $this->assertSame(1, $res->json('data.sources.0.n'), 'numéro cité dans la réponse : [1]');
        $this->assertDatabaseHas('ai_chat_logs', ['id' => $res->json('data.id'), 'status' => 'answered']);

        // Même réponse que le widget du site (même service).
        $site = $this->postJson(route('ai.chat.ask'), ['message' => 'Que présente le Musée national du Costume de Grand-Bassam ?'], self::FR)->json();
        $this->assertSame($site['answer'], $res->json('data.answer'));
    }

    public function test_unknown_question_is_not_invented_and_offers_the_team(): void
    {
        Http::fake();
        $res = $this->postJson('/api/v1/assistant/messages', ['message' => 'Un bon garage pour réparer un pneu près du stade ?'], self::FR)->assertOk();
        $this->assertSame('no_source', $res->json('data.status'));
        $this->assertTrue($res->json('data.handoff'));
        $this->assertNotEmpty($res->json('data.suggestions'));
        $this->assertSame([], $res->json('data.sources'));
        Http::assertNothingSent();

        $this->postJson('/api/v1/assistant/messages', ['message' => 'je veux parler à un humain'], self::FR)->assertJsonPath('data.status', 'handoff');
    }

    public function test_history_sent_by_the_device_links_a_short_follow_up(): void
    {
        $history = [
            ['role' => 'user', 'text' => 'Que présente le Musée national du Costume de Grand-Bassam ?'],
            ['role' => 'assistant', 'text' => 'Des costumes traditionnels [1].'],
        ];
        $this->postJson('/api/v1/assistant/messages', ['message' => 'horaires ?', 'history' => $history], self::FR)->assertOk()
            ->assertJsonPath('data.status', 'answered');
    }

    public function test_language_follows_the_question(): void
    {
        $this->postJson('/api/v1/assistant/messages', ['message' => 'Hello, who are you?'])->assertOk()->assertJsonPath('data.lang', 'en');
        $this->postJson('/api/v1/assistant/messages', ['message' => 'Quels sont les horaires du musée ?'], ['Accept-Language' => 'en'])->assertJsonPath('data.lang', 'fr');
        // Trop court pour trancher : langue de l'application.
        $this->postJson('/api/v1/assistant/messages', ['message' => 'Opening hours?'], ['Accept-Language' => 'en'])->assertJsonPath('data.lang', 'en');
        $this->postJson('/api/v1/assistant/messages', ['message' => 'Horaires ?'], self::FR)->assertJsonPath('data.lang', 'fr');
    }

    public function test_invalid_questions_are_refused(): void
    {
        $this->postJson('/api/v1/assistant/messages', [], self::FR)->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->postJson('/api/v1/assistant/messages', ['message' => str_repeat('a', 301)], self::FR)->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->postJson('/api/v1/assistant/messages', ['message' => 'ok', 'history' => [['role' => 'robot', 'text' => 'x']]], self::FR)
            ->assertUnprocessable()->assertJsonValidationErrors('history.0.role');
        $this->postJson('/api/v1/assistant/messages', ['message' => 'ok', 'history' => array_fill(0, 7, ['role' => 'user', 'text' => 'x'])], self::FR)
            ->assertUnprocessable()->assertJsonValidationErrors('history');
    }

    public function test_feedback_is_recorded_on_the_answer(): void
    {
        $id = $this->postJson('/api/v1/assistant/messages', ['message' => 'Que présente le Musée national du Costume de Grand-Bassam ?'], self::FR)->json('data.id');
        $this->postJson("/api/v1/assistant/messages/{$id}/feedback", ['rating' => -1])->assertNoContent();
        $this->assertSame(-1, (int) DB::table('ai_chat_logs')->where('id', $id)->value('rating'));
        $this->postJson("/api/v1/assistant/messages/{$id}/feedback", ['rating' => 5], self::FR)->assertUnprocessable();
    }

    public function test_assistant_has_its_own_rate_limit_separate_from_trip_planning(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/assistant/messages', ['message' => 'bonjour'], self::FR)->assertOk();
        }
        $this->postJson('/api/v1/assistant/messages', ['message' => 'bonjour'], self::FR)->assertTooManyRequests();
        // Compteurs distincts : les questions n'épuisent pas la limite du calcul de séjour (10 par minute).
        $this->postJson('/api/v1/trips', [], self::FR)->assertUnprocessable();
    }

    public function test_assistant_can_be_switched_off(): void
    {
        config(['ai.chat.enabled' => false]);
        $this->postJson('/api/v1/assistant/messages', ['message' => 'bonjour'])->assertNotFound();
    }
}
