<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\ProviderCategory;
use App\Models\Restaurant;
use App\Models\TouristCity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — recherche globale : suggestions pendant la saisie, résultats par type. */
class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $abidjan = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true]);
        $bassam = TouristCity::create(['name' => 'Grand-Bassam', 'slug' => 'grand-bassam', 'is_active' => true]);
        ProviderCategory::updateOrCreate(['slug' => 'hotels'], ['name_fr' => 'Hôtels', 'name_en' => 'Hotels', 'is_active' => true, 'parent_id' => null]);
        ProviderCategory::updateOrCreate(['slug' => 'restaurants'], ['name_fr' => 'Restaurants', 'name_en' => 'Restaurants', 'is_active' => true, 'parent_id' => null]);

        Accommodation::create(['city_id' => $bassam->id, 'name' => 'Résidence Lagune', 'slug' => 'residence-lagune', 'type' => 'hotel', 'is_active' => true]);
        Accommodation::create(['city_id' => $abidjan->id, 'name' => 'Lagune Hôtel', 'slug' => 'lagune-hotel', 'type' => 'hotel', 'is_active' => true]);
        Accommodation::create(['city_id' => $abidjan->id, 'name' => 'Hôtel fermé Lagune', 'slug' => 'ferme', 'type' => 'hotel', 'is_active' => false]);
        Restaurant::create(['city_id' => $abidjan->id, 'name' => 'Maquis du Plateau', 'slug' => 'maquis-du-plateau', 'is_active' => true, 'short_description' => 'Poisson braisé au bord de la lagune']);

        $author = User::factory()->create(['role' => 'editor']);
        $events = EventCategory::firstOrCreate(['slug' => 'divers'], ['name_fr' => 'Divers', 'sort_order' => 99]);
        foreach ([['Fête de la lagune 2025', -300], ['Fête de la lagune', 20], ['Nuit lagune', 5]] as [$title, $days]) {
            Event::create(['category_id' => $events->id, 'created_by' => $author->id, 'title_fr' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'starts_at' => now()->addDays($days), 'status' => 'published']);
        }
        Event::create(['category_id' => $events->id, 'created_by' => $author->id, 'title_fr' => 'Lagune brouillon', 'slug' => 'brouillon', 'starts_at' => now()->addDay(), 'status' => 'draft']);

        $cat = ArticleCategory::create(['slug' => 'destinations', 'name_fr' => 'Destinations', 'name_en' => 'Destinations', 'is_active' => true]);
        Article::create(['title_fr' => 'La lagune Ébrié', 'slug_fr' => 'lagune-ebrie', 'category_id' => $cat->id, 'author_id' => $author->id, 'status' => 'published', 'published_at' => now()->subDay()]);
        Article::create(['title_fr' => 'À paraître : la lagune', 'slug_fr' => 'a-paraitre', 'category_id' => $cat->id, 'author_id' => $author->id, 'status' => 'published', 'published_at' => now()->addDay()]);
    }

    public function test_suggestions_mix_types_name_matches_first_accent_insensitive(): void
    {
        $this->getJson('/api/v1/search/suggestions?q=l')->assertOk()->assertExactJson(['data' => []]);

        $items = $this->getJson('/api/v1/search/suggestions?q=LAGUNE', ['Accept-Language' => 'fr'])->assertOk()->json('data');
        $this->assertSame([
            ['establishment', 'Lagune Hôtel'],
            ['establishment', 'Résidence Lagune'],
            ['establishment', 'Maquis du Plateau'],
            ['event', 'Nuit lagune'],
            ['event', 'Fête de la lagune'],
            ['event', 'Fête de la lagune 2025'],
            ['article', 'La lagune Ébrié'],
        ], array_map(fn ($i) => [$i['type'], $i['title']], $items), 'nom en tête, puis description ; inactif, brouillon et article à paraître exclus ; à venir avant passé ; places libres données aux types suivants, regroupés par type');
        $this->assertSame(['Hôtels · Abidjan', 'hotels', '/residences-hotels/lagune-hotel'], [$items[0]['subtitle'], $items[0]['sector'], $items[0]['path']]);
        $this->assertSame('/evenements/nuit-lagune', $items[3]['path']);
        $this->assertSame(['Destinations', '/articles/lagune-ebrie'], [$items[6]['subtitle'], $items[6]['path']]);

        $this->assertSame(['Fête de la lagune', 'Fête de la lagune 2025'], array_column($this->getJson('/api/v1/search/suggestions?q=fete')->json('data'), 'title'), 'sans accent');
        $this->assertSame(['Résidence Lagune'], array_column($this->getJson('/api/v1/search/suggestions?q=bassam')->json('data'), 'title'), 'par ville');
        $this->assertSame([], $this->getJson('/api/v1/search/suggestions?q=%25%25')->json('data'), 'jokers SQL neutralisés');
    }

    public function test_search_grouped_then_one_type_page_by_page(): void
    {
        $res = $this->getJson('/api/v1/search?q=lagune')->assertOk();
        $this->assertSame(['query' => 'lagune', 'total' => 7, 'counts' => ['establishment' => 3, 'event' => 3, 'article' => 1], 'type' => null], $res->json('search'));
        $this->assertSame(['establishment', 'event', 'article'], array_column($res->json('data'), 'type'));
        $this->assertSame(['Lagune Hôtel', 'Résidence Lagune', 'Maquis du Plateau'], array_column($res->json('data.0.items'), 'name'), 'cartes de l\'annuaire');
        $this->assertSame('hotels', $res->json('data.0.items.0.sector'));
        $this->assertSame(['Nuit lagune', 'Fête de la lagune', 'Fête de la lagune 2025'], array_column($res->json('data.1.items'), 'title'));

        $page = $this->getJson('/api/v1/search?q=lagune&type=establishment&per_page=2&page=2')->assertOk();
        $this->assertSame(['Maquis du Plateau'], array_column($page->json('data'), 'name'));
        $this->assertSame([3, 2, 2], [$page->json('meta.total'), $page->json('meta.current_page'), $page->json('meta.last_page')]);
        $this->assertSame('establishment', $page->json('search.type'));
        $this->assertSame(7, $page->json('search.total'));

        $events = $this->getJson('/api/v1/search?q=lagune&type=event&per_page=2')->assertOk();
        $this->assertSame(['Nuit lagune', 'Fête de la lagune'], array_column($events->json('data'), 'title'));
        $this->assertNotNull($events->json('links.next'));
    }

    public function test_invalid_queries_are_refused(): void
    {
        $this->getJson('/api/v1/search?q=a', ['Accept-Language' => 'fr'])->assertUnprocessable()->assertJsonPath('message', 'Saisissez au moins 2 caractères pour lancer la recherche.')->assertJsonValidationErrors('q');
        $this->getJson('/api/v1/search?q=%20%20a%20')->assertUnprocessable();
        $this->getJson('/api/v1/search')->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/api/v1/search?q=lagune&type=photo')->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->getJson('/api/v1/search/suggestions?q='.str_repeat('a', 101))->assertUnprocessable()->assertJsonValidationErrors('q');
    }
}
