<?php

namespace Tests\Feature\Api\V1;

use App\Models\Film;
use App\Models\TouristCity;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — médiathèque : vidéos et « Cinéma d'Ivoire », mêmes règles que le site. */
class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    private function video(string $title, array $over = []): Video
    {
        return Video::create($over + [
            'title' => $title, 'category' => 'culture', 'source' => 'upload', 'video_url' => '/storage/videos/'.str($title)->slug().'.mp4',
            'status' => Video::STATUS_PUBLISHED, 'published_at' => now()->subDay(), 'duration_sec' => 75, 'orientation' => 'landscape',
        ]);
    }

    private function film(string $title, array $over = []): Film
    {
        return Film::create($over + [
            'title' => $title, 'kind' => 'documentaire', 'genre' => 'Histoire', 'director' => 'Awa Koné', 'year' => 2024,
            'duration_minutes' => 92, 'country' => "Côte d'Ivoire", 'synopsis' => str_repeat('Un récit. ', 6),
            'status' => 'published', 'published_at' => now()->subDays(3),
        ]);
    }

    public function test_videos_by_category_with_playable_or_external_source(): void
    {
        $man = TouristCity::create(['name' => 'Man', 'slug' => 'man', 'is_active' => true]);
        $this->video('Danse des masques', ['city_id' => $man->id, 'is_featured' => true, 'description' => ' Les masques de Man. ']);
        $this->video('Garba', ['category' => 'gastronomie', 'source' => 'youtube', 'external_id' => 'abcdefghijk', 'video_url' => null]);
        $this->video('Brouillon', ['status' => Video::STATUS_PENDING]);

        $cats = collect($this->getJson('/api/v1/video-categories', ['Accept-Language' => 'fr'])->assertOk()->json('data'))->keyBy('key');
        $this->assertSame(1, $cats['culture']['count']);
        $this->assertSame(0, $cats['destinations']['count']);

        $this->getJson('/api/v1/videos')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.slug', 'danse-des-masques')
            ->assertJsonPath('data.0.city', 'Man')
            ->assertJsonPath('data.0.description', 'Les masques de Man.')
            ->assertJsonPath('data.0.external_url', null)
            ->assertJsonPath('data.0.duration_sec', 75);
        $this->assertStringEndsWith('/storage/videos/danse-des-masques.mp4', $this->getJson('/api/v1/videos')->json('data.0.video_url'));

        $this->getJson('/api/v1/videos?rubrique=gastronomie')->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.video_url', null)
            ->assertJsonPath('data.0.external_url', 'https://www.youtube.com/watch?v=abcdefghijk')
            ->assertJsonPath('data.0.poster', 'https://i.ytimg.com/vi/abcdefghijk/hqdefault.jpg');
        $this->getJson('/api/v1/videos?rubrique=inconnue')->assertStatus(422);

        $this->getJson('/api/v1/videos/garba')->assertOk()->assertJsonPath('data.title', 'Garba');
        $this->getJson('/api/v1/videos/brouillon')->assertNotFound();

        $this->postJson('/api/v1/videos/garba/vue')->assertOk()->assertJsonPath('data.views', 1);
        $this->postJson('/api/v1/videos/brouillon/vue')->assertNotFound();
    }

    public function test_films_with_filters_sort_and_detail(): void
    {
        $this->film('Les Masques', ['is_featured' => true, 'trailer_url' => 'https://youtu.be/abcdefghijk', 'watch_url' => 'https://vod.exemple.ci/masques',
            'screenings' => [['date' => now()->addDays(5)->format('Y-m-d H:i'), 'place' => 'Institut français, Abidjan', 'url' => 'https://billets.ci'], ['date' => '2020-01-01', 'place' => 'Passée']]]);
        // views_count n'est pas modifiable par le formulaire () : posé à part.
        $this->film('Abidjan la nuit', ['kind' => 'fiction', 'genre' => 'Drame', 'year' => 2022])->forceFill(['views_count' => 50])->save();
        $this->film('Le Retour', ['kind' => 'fiction', 'genre' => 'Comédie', 'country' => 'Sénégal']);
        $this->film('Refusé', ['status' => 'rejected']);

        $this->assertSame(['les-masques', 'le-retour', 'abidjan-la-nuit'], array_column($this->getJson('/api/v1/films')->assertOk()->json('data'), 'slug'), 'mis en avant puis récents');
        $this->assertSame('abidjan-la-nuit', $this->getJson('/api/v1/films?tri=populaires')->json('data.0.slug'));
        $this->assertSame(['le-retour', 'abidjan-la-nuit'], array_column($this->getJson('/api/v1/films?type=fiction')->json('data'), 'slug'));
        $this->assertSame(['abidjan-la-nuit'], array_column($this->getJson('/api/v1/films?genre=Drame')->json('data'), 'slug'));
        $this->assertSame(['le-retour'], array_column($this->getJson('/api/v1/films?pays=S%C3%A9n%C3%A9gal')->json('data'), 'slug'));
        $this->assertSame(['abidjan-la-nuit'], array_column($this->getJson('/api/v1/films?annee=2022')->json('data'), 'slug'));
        $this->assertSame(['les-masques'], array_column($this->getJson('/api/v1/films?q=Kon%C3%A9&a_la_une=1')->json('data'), 'slug'));
        $this->getJson('/api/v1/films?type=serie')->assertStatus(422);

        $this->getJson('/api/v1/film-filters?type=fiction')->assertOk()
            ->assertJsonPath('data.counts', ['all' => 3, 'documentaire' => 1, 'fiction' => 2])
            ->assertJsonPath('data.genres', ['Comédie', 'Drame'])
            ->assertJsonPath('data.years', [2024, 2022]);

        $this->getJson('/api/v1/films/les-masques', ['Accept-Language' => 'fr'])->assertOk()
            ->assertJsonPath('data.kind_label', 'Documentaire')
            ->assertJsonPath('data.duration_minutes', 92)
            ->assertJsonPath('data.trailer.provider', 'youtube')
            ->assertJsonPath('data.trailer.url', 'https://youtu.be/abcdefghijk')
            ->assertJsonPath('data.watch_url', route('films.watch', 'les-masques'))
            ->assertJsonCount(1, 'data.screenings', 'projection passée retirée')
            ->assertJsonPath('data.screenings.0.place', 'Institut français, Abidjan')
            ->assertJsonPath('data.screenings.0.url', 'https://billets.ci')
            ->assertJsonCount(2, 'data.related');
        $this->assertSame(1, Film::where('slug', 'les-masques')->value('views_count'));
        $this->getJson('/api/v1/films/le-retour')->assertJsonPath('data.watch_url', null)->assertJsonPath('data.trailer', null);
        $this->getJson('/api/v1/films/refuse')->assertNotFound();
    }
}
