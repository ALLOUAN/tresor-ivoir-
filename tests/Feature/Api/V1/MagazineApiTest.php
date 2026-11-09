<?php

namespace Tests\Feature\Api\V1;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — magazine : mêmes règles que la page /articles du site. */
class MagazineApiTest extends TestCase
{
    use RefreshDatabase;

    private ArticleCategory $culture;

    private ArticleCategory $cuisine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->culture = ArticleCategory::create(['slug' => 'culture', 'name_fr' => 'Culture', 'name_en' => 'Culture EN', 'is_active' => true, 'sort_order' => 2]);
        $this->cuisine = ArticleCategory::create(['slug' => 'cuisine', 'name_fr' => 'Cuisine', 'name_en' => 'Food', 'is_active' => true, 'sort_order' => 1]);
        ArticleCategory::create(['slug' => 'cachee', 'name_fr' => 'Cachée', 'name_en' => 'Hidden', 'is_active' => false, 'sort_order' => 3]);

        $author = User::factory()->create(['role' => 'editor']);
        $add = fn (string $title, ArticleCategory $c, int $daysAgo, array $over = []) => Article::create($over + [
            'title_fr' => $title, 'slug_fr' => str($title)->slug(), 'excerpt_fr' => 'Résumé de '.$title, 'category_id' => $c->id, 'author_id' => $author->id,
            'status' => 'published', 'published_at' => now()->subDays($daysAgo), 'reading_time' => 5,
        ]);
        $add('Masques du Ouest', $this->culture, 1, ['is_featured' => true, 'reading_time' => 8]);
        $add('Le Kedjenou', $this->cuisine, 2);
        $add('Attieke', $this->cuisine, 3);
        $add('A paraitre', $this->culture, -2, ['is_featured' => true]);
        $add('Brouillon', $this->culture, 1, ['status' => 'draft']);
    }

    public function test_categories_are_ordered_with_visible_article_counts(): void
    {
        $data = $this->getJson('/api/v1/article-categories', ['Accept-Language' => 'en'])->assertOk()->json('data');

        $this->assertSame([
            ['slug' => 'cuisine', 'name' => 'Food', 'articles_count' => 2],
            ['slug' => 'culture', 'name' => 'Culture EN', 'articles_count' => 1],
        ], $data, 'catégorie cachée absente ; ni brouillon ni parution programmée comptés');
    }

    public function test_articles_newest_first_with_reading_time_and_filters(): void
    {
        $res = $this->getJson('/api/v1/articles', ['Accept-Language' => 'fr'])->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.reading_time', 8)
            ->assertJsonPath('data.0.category.slug', 'culture');
        $this->assertSame(['masques-du-ouest', 'le-kedjenou', 'attieke'], array_column($res->json('data'), 'slug'));

        $this->assertSame(['le-kedjenou', 'attieke'], array_column($this->getJson('/api/v1/articles?categorie=cuisine')->json('data'), 'slug'));
        $this->assertSame(['attieke'], array_column($this->getJson('/api/v1/articles?q=attieke')->json('data'), 'slug'));
        $this->assertSame(['masques-du-ouest'], array_column($this->getJson('/api/v1/articles?a_la_une=1')->json('data'), 'slug'), 'parution programmée exclue');
        $this->getJson('/api/v1/articles?categorie=inconnue')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/articles?per_page=1')->assertJsonPath('meta.last_page', 3);
        $this->getJson('/api/v1/articles?per_page=99')->assertStatus(422);
    }
}
