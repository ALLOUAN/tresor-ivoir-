<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\ProviderCategory;
use App\Models\TouristCity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/** API mobile — accueil en un appel (À la une, Pour vous, événements) et sélection « Pour vous ». */
class HomeApiTest extends TestCase
{
    use RefreshDatabase;

    private function article(string $title, array $attrs = []): Article
    {
        $category = ArticleCategory::firstOrCreate(['slug' => 'voyage'], ['name_fr' => 'Voyage']);

        return Article::create($attrs + [
            'category_id' => $category->id, 'author_id' => $this->author()->id,
            'title_fr' => $title, 'slug_fr' => Str::slug($title), 'excerpt_fr' => 'Résumé', 'content_fr' => '<p>Texte</p>',
            'status' => 'published', 'published_at' => now()->subDay(), 'reading_time' => 4,
        ]);
    }

    private function author(): User
    {
        return User::firstOrCreate(['email' => 'redaction@exemple.ci'], [
            'first_name' => 'Rédaction', 'last_name' => 'TI', 'password_hash' => bcrypt('x'), 'role' => 'editor', 'is_active' => true,
        ]);
    }

    private function event(string $title, string $startsIn): Event
    {
        $category = EventCategory::firstOrCreate(['slug' => 'divers'], ['name_fr' => 'Divers', 'sort_order' => 99]);

        return Event::create([
            'category_id' => $category->id, 'created_by' => $this->author()->id, 'description_fr' => '<p>Texte</p>', 'price' => 0, 'published_at' => now(),
            'title_fr' => $title, 'slug' => Str::slug($title), 'status' => 'published',
            'starts_at' => now()->modify($startsIn), 'ends_at' => now()->modify($startsIn)->addHours(4),
            'city' => 'Abidjan', 'is_free' => true,
        ]);
    }

    public function test_home_returns_featured_for_you_and_upcoming_in_one_call(): void
    {
        $this->article('Ancien article', ['published_at' => now()->subDays(30)]);
        $this->article('Choix de la rédaction', ['is_featured' => true, 'featured_position' => 1, 'published_at' => now()->subDays(60)]);
        $this->article('Brouillon', ['status' => 'draft']);
        $this->article('Programmé', ['published_at' => now()->addDay()]);
        $this->event('Fête des Ignames', '+10 days');
        $this->event('Festival passé', '-30 days');

        $res = $this->getJson('/api/v1/home')->assertOk()
            ->assertJsonStructure(['data' => [
                'featured' => [['id', 'slug', 'title', 'excerpt', 'cover' => ['url', 'alt'], 'reading_time', 'published_at', 'web_url']],
                'for_you' => ['personalized', 'collaborative_share', 'items'],
                'upcoming_events' => [['slug', 'title', 'starts_at']],
            ]]);

        // Position choisie par la rédaction d'abord, puis les plus récents ; ni brouillon ni article programmé.
        $this->assertSame(['Choix de la rédaction', 'Ancien article'], array_column($res->json('data.featured'), 'title'));
        $this->assertSame(['Fête des Ignames'], array_column($res->json('data.upcoming_events'), 'title'));
        $this->assertFalse($res->json('data.for_you.personalized'));
    }

    public function test_home_lists_the_offers_of_each_sector_like_the_site_directory_tabs(): void
    {
        ProviderCategory::create(['slug' => 'hotels', 'name_fr' => 'Hôtels & Hébergements', 'name_en' => 'Hotels & Accommodations', 'is_active' => true, 'sort_order' => 1]);
        ProviderCategory::create(['slug' => 'restaurants', 'name_fr' => 'Restaurants', 'name_en' => 'Restaurants', 'is_active' => true, 'sort_order' => 2]);
        ProviderCategory::create(['slug' => 'inactif', 'name_fr' => 'Inactif', 'name_en' => 'Inactive', 'is_active' => false, 'sort_order' => 3]);
        $city = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true]);
        $stay = fn (string $name, array $rooms) => Accommodation::create([
            'city_id' => $city->id, 'name' => $name, 'slug' => Str::slug($name), 'type' => 'hotel', 'is_active' => true, 'room_types' => $rooms,
        ]);
        $stay('Hôtel Lagune', [['name' => 'Suite', 'price_xof' => 90000, 'max_adults' => 2, 'area_m2' => 40], ['name' => 'Standard', 'price_xof' => 45000]]);
        $stay('Chez Awa', [['name' => 'Case', 'price_xof' => 20000]]);

        $offers = $this->getJson('/api/v1/home', ['Accept-Language' => 'fr'])->assertOk()->json('data.sector_offers');

        $this->assertSame(['hotels', 'restaurants'], array_column($offers, 'slug'), 'secteurs actifs, dans l\'ordre du site');
        [$hotels, $restaurants] = $offers;
        $this->assertSame(['Hôtels & Hébergements', 'stay'], [$hotels['name'], $hotels['icon']]);
        $this->assertStringEndsWith('/residences-hotels', $hotels['web_url']);
        $this->assertSame([], $restaurants['items'], 'secteur sans offre : onglet vide');

        // Une offre par établissement d'abord, puis la suivante : la 2e chambre de l'Hôtel Lagune arrive en dernier.
        $this->assertSame('Standard', $hotels['items'][2]['name']);
        $suite = collect($hotels['items'])->firstWhere('name', 'Suite');
        $this->assertSame(['Chambre', '2 adultes · 40 m²', 90000, '/ nuit', 'Chez Hôtel Lagune · Abidjan'], [$suite['badge'], $suite['description'], $suite['price'], $suite['price_unit'], $suite['location']]);
        $this->assertStringContainsString('/residences-hotels/hotel-lagune/chambres', $suite['web_url']);
        $this->assertSame('Chez Awa · Abidjan', collect($hotels['items'])->firstWhere('name', 'Case')['location'], 'pas de « Chez Chez Awa »');

        $this->assertSame('Hotels & Accommodations', $this->getJson('/api/v1/home', ['Accept-Language' => 'en'])->json('data.sector_offers.0.name'));
    }

    public function test_home_is_public_and_ignores_an_invalid_token(): void
    {
        $this->withToken('1|jeton-invalide')->getJson('/api/v1/home')->assertOk();

        $user = User::create([
            'first_name' => 'Awa', 'last_name' => 'Koné', 'email' => 'awa@exemple.ci',
            'password_hash' => Hash::make('MotDePasse123!'), 'role' => 'visitor', 'is_active' => true,
        ]);
        app('auth')->forgetGuards();
        $this->withToken($user->createToken('Pixel 8')->plainTextToken)->getJson('/api/v1/recommendations?k=4')
            ->assertOk()->assertJsonStructure(['data' => ['personalized', 'collaborative_share', 'items']]);
    }

    public function test_recommendations_limit_is_bounded(): void
    {
        $this->getJson('/api/v1/recommendations?k=500')->assertOk();
        $this->getJson('/api/v1/recommendations?k=-3')->assertOk();
    }
}
