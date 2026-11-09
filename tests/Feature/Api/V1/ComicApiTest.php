<?php

namespace Tests\Feature\Api\V1;

use App\Models\Comic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — « Les Astuces de Mian » : mêmes règles que la page /astuces-de-mian du site. */
class ComicApiTest extends TestCase
{
    use RefreshDatabase;

    private function comic(string $title, array $over = []): Comic
    {
        return Comic::create($over + [
            'title' => $title, 'category' => 'educatif', 'summary' => ' Une astuce. ', 'age_label' => 'Dès 7 ans',
            'pages' => ['comics/x/p1.jpg', 'comics/x/p2.jpg', '', 'comics/x/p3.jpg'], 'is_published' => true, 'published_at' => now()->subDay(),
        ]);
    }

    public function test_comics_list_with_category_counts_and_filter(): void
    {
        $this->comic('Mian et le kedjenou', ['is_featured' => true]);
        $this->comic('Mian au marché', ['category' => 'ludique']);
        $this->comic('Brouillon', ['is_published' => false]);

        $res = $this->getJson('/api/v1/comics', ['Accept-Language' => 'fr'])->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.slug', 'mian-et-le-kedjenou')
            ->assertJsonPath('data.0.pages_count', 3)
            ->assertJsonPath('data.0.summary', 'Une astuce.')
            ->assertJsonPath('data.0.category.label', 'Éducatif');
        $this->assertStringEndsWith('/storage/comics/x/p1.jpg', $res->json('data.0.cover'), 'sans couverture : la première planche');
        $this->assertSame([1, 1, 0], array_column($res->json('meta.categories'), 'count'));

        $this->assertSame(['mian-au-marche'], array_column($this->getJson('/api/v1/comics?rubrique=ludique')->json('data'), 'slug'));
        $this->getJson('/api/v1/comics?rubrique=inconnue')->assertStatus(422);
    }

    public function test_reader_pages_in_order_next_comic_and_view_counted(): void
    {
        $a = $this->comic('Mian et le kedjenou', ['is_featured' => true]);
        $this->comic('Mian au marché', ['category' => 'ludique']);
        $this->comic('Mian et le pagne');
        $this->comic('Brouillon', ['is_published' => false]);

        $res = $this->getJson('/api/v1/comics/mian-et-le-kedjenou')->assertOk()
            ->assertJsonCount(3, 'data.pages')
            ->assertJsonPath('data.next.slug', 'mian-et-le-pagne', 'même rubrique d\'abord')
            ->assertJsonCount(2, 'data.others');
        $this->assertStringEndsWith('/storage/comics/x/p3.jpg', $res->json('data.pages.2'));
        $this->assertSame(1, $a->fresh()->views_count);

        $this->assertSame('mian-et-le-kedjenou', $this->getJson('/api/v1/comics/mian-au-marche')->json('data.next.slug'), 'autre rubrique à défaut');
        $this->getJson('/api/v1/comics/brouillon')->assertNotFound();
    }
}
