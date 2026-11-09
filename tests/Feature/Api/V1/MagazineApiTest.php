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

    public function test_full_article_with_content_author_photos_and_related(): void
    {
        $a = Article::where('slug_fr', 'le-kedjenou')->first();
        $a->update(['content_fr' => '<p>Texte</p><img src="/storage/plat.jpg"><a href="https://exemple.ci/x">lien</a>', 'cover_url' => '/storage/cover.jpg']);
        $a->author->forceFill(['first_name' => 'Awa', 'last_name' => 'Koné'])->save();
        $media = fn (string $url, array $over = []) => $a->media()->create($over + ['collection' => 'gallery', 'type' => 'image', 'mime_type' => 'image/jpeg', 'original_name' => 'p.jpg', 'file_path' => ltrim($url, '/'), 'url' => $url, 'size_bytes' => 10, 'uploaded_by' => $a->author_id]);
        $media('/storage/galerie.jpg', ['alt_text' => 'Marmite']);
        $media('/storage/cover.jpg');

        $res = $this->getJson('/api/v1/articles/le-kedjenou', ['Accept-Language' => 'fr'])->assertOk()
            ->assertJsonPath('data.slug', 'le-kedjenou')
            ->assertJsonPath('data.reading_time', 5)
            ->assertJsonPath('data.author', 'Awa Koné')
            ->assertJsonPath('data.sponsor', null)
            ->assertJsonCount(1, 'data.photos', 'la couverture n\'est pas répétée dans la galerie')
            ->assertJsonPath('data.photos.0.alt', 'Marmite')
            ->assertJsonPath('data.related.0.slug', 'attieke')
            ->assertJsonCount(1, 'data.related');
        $this->assertStringContainsString('src="'.url('/').'/storage/plat.jpg"', $res->json('data.content_html'));
        $this->assertStringContainsString('href="https://exemple.ci/x"', $res->json('data.content_html'));
        $this->assertSame(1, (int) Article::where('slug_fr', 'le-kedjenou')->value('views_count'), 'consultation comptée');

        $a->author->forceFill(['first_name' => 'Super', 'last_name' => 'Admin'])->save();
        $this->getJson('/api/v1/articles/le-kedjenou')->assertJsonPath('data.author', null);

        $this->getJson('/api/v1/articles/brouillon')->assertNotFound();
        $this->getJson('/api/v1/articles/a-paraitre')->assertNotFound();
        $this->getJson('/api/v1/articles/inconnu')->assertNotFound();
    }
}
