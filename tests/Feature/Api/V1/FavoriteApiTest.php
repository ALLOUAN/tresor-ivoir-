<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\TouristCity;
use App\Models\User;
use App\Models\VisitorFavorite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** API mobile — favoris (établissements, articles, événements) : les mêmes que le cœur des cartes du site. */
class FavoriteApiTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private Provider $provider;

    private Event $event;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();
        $city = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true]);
        ProviderCategory::updateOrCreate(['slug' => 'hotels'], ['name_fr' => 'Hôtels', 'name_en' => 'Hotels', 'is_active' => true, 'parent_id' => null]);
        $this->provider = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => ProviderCategory::where('slug', 'hotels')->value('id'), 'name' => 'Lagune SARL', 'slug' => 'lagune', 'status' => 'active']);
        Accommodation::create(['city_id' => $city->id, 'provider_id' => $this->provider->id, 'name' => 'Hôtel Lagune', 'slug' => 'hotel-lagune', 'type' => 'hotel', 'is_active' => true, 'cover_image' => '/storage/lagune.jpg']);
        // Catégorie et auteur obligatoires en base.
        $this->author = User::factory()->create(['role' => 'editor']);
        $category = EventCategory::firstOrCreate(['slug' => 'divers'], ['name_fr' => 'Divers', 'sort_order' => 99]);
        $this->event = Event::create(['category_id' => $category->id, 'created_by' => $this->author->id, 'title_fr' => 'Fête des ignames', 'slug' => 'fete-des-ignames', 'starts_at' => now()->addDays(10), 'status' => 'published', 'cover_url' => '/storage/ignames.jpg']);
        $this->member = User::factory()->create();
    }

    public function test_member_adds_lists_and_removes_favorites(): void
    {
        $this->getJson('/api/v1/favorites')->assertUnauthorized();
        Sanctum::actingAs($this->member);

        $this->postJson('/api/v1/favorites', ['type' => 'provider', 'id' => $this->provider->id])->assertCreated()->assertJsonPath('favorited', true);
        $this->postJson('/api/v1/favorites', ['type' => 'provider', 'id' => $this->provider->id])->assertCreated();
        $this->travel(1)->seconds();
        $this->postJson('/api/v1/favorites', ['type' => 'event', 'id' => $this->event->id])->assertCreated();
        $this->assertSame(2, VisitorFavorite::count(), 'pas de doublon');

        $this->assertSame(['provider' => [$this->provider->id], 'article' => [], 'event' => [$this->event->id]], $this->getJson('/api/v1/favorites/ids')->assertOk()->json('data'));

        $items = $this->getJson('/api/v1/favorites')->assertOk()->json('data');
        $this->assertSame(['event', 'provider'], array_column($items, 'type'), 'les plus récents d\'abord');
        $this->assertSame(['Fête des ignames', '/evenements/fete-des-ignames'], [$items[0]['title'], $items[0]['path']]);
        $this->assertSame(['Hôtel Lagune', 'Abidjan', '/residences-hotels/hotel-lagune', url('/storage/lagune.jpg')], [$items[1]['title'], $items[1]['subtitle'], $items[1]['path'], $items[1]['image']], 'prestataire : son établissement');
        $this->assertSame(['provider'], array_column($this->getJson('/api/v1/favorites?type=provider')->json('data'), 'type'));

        $this->deleteJson('/api/v1/favorites/provider/'.$this->provider->id)->assertOk()->assertJsonPath('favorited', false);
        $this->deleteJson('/api/v1/favorites/provider/'.$this->provider->id)->assertOk();
        $this->assertSame([$this->event->id], $this->getJson('/api/v1/favorites/ids')->json('data.event'));
        $this->assertSame([], $this->getJson('/api/v1/favorites/ids')->json('data.provider'));
    }

    public function test_unknown_content_is_refused_and_unpublished_content_is_hidden(): void
    {
        Sanctum::actingAs($this->member);
        $this->postJson('/api/v1/favorites', ['type' => 'event', 'id' => 999999], ['Accept-Language' => 'fr'])->assertUnprocessable()->assertJsonPath('message', 'Contenu introuvable.');
        $this->postJson('/api/v1/favorites', ['type' => 'photo', 'id' => 1])->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->deleteJson('/api/v1/favorites/photo/1')->assertNotFound();

        $this->postJson('/api/v1/favorites', ['type' => 'event', 'id' => $this->event->id])->assertCreated();
        $this->event->update(['status' => 'draft']);
        $this->assertSame([], $this->getJson('/api/v1/favorites')->json('data'), 'retiré du site : plus listé');

        $cat = ArticleCategory::create(['slug' => 'destinations-'.uniqid(), 'name_fr' => 'Destinations', 'name_en' => 'Destinations', 'is_active' => true]);
        $article = Article::create(['title_fr' => 'Grand-Bassam', 'slug_fr' => 'grand-bassam', 'category_id' => $cat->id, 'author_id' => $this->author->id, 'status' => 'published', 'reading_time' => 6]);
        $this->postJson('/api/v1/favorites', ['type' => 'article', 'id' => $article->id])->assertCreated();
        $this->assertSame(['Grand-Bassam', '6 min de lecture', '/articles/grand-bassam'], array_values(array_intersect_key($this->getJson('/api/v1/favorites?type=article', ['Accept-Language' => 'fr'])->json('data.0'), ['title' => 1, 'subtitle' => 1, 'path' => 1])));
    }

    public function test_favorites_are_private_to_each_member(): void
    {
        VisitorFavorite::create(['user_id' => User::factory()->create()->id, 'favoritable_type' => Event::class, 'favoritable_id' => $this->event->id]);
        Sanctum::actingAs($this->member);
        $this->assertSame([], $this->getJson('/api/v1/favorites')->json('data'));
        $this->deleteJson('/api/v1/favorites/event/'.$this->event->id)->assertOk();
        $this->assertSame(1, VisitorFavorite::count(), 'le favori d\'un autre membre reste');
    }
}
