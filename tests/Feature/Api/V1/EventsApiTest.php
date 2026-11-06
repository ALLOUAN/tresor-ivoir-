<?php

namespace Tests\Feature\Api\V1;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\TouristCity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/** API mobile — événements : mêmes règles que la page /evenements du site. */
class EventsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function event(string $title, string $starts, ?string $ends = null, array $extra = []): Event
    {
        // Catégorie et auteur sont obligatoires en base.
        $category = EventCategory::firstOrCreate(['slug' => 'divers'], ['name_fr' => 'Divers', 'sort_order' => 99]);
        $author = \App\Models\User::firstOrCreate(['email' => 'redaction@exemple.ci'], [
            'first_name' => 'Rédaction', 'last_name' => 'TI', 'password_hash' => bcrypt('x'), 'role' => 'editor', 'is_active' => true,
        ]);

        return Event::create($extra + [
            'category_id' => $category->id, 'created_by' => $author->id,
            'title_fr' => $title, 'slug' => Str::slug($title), 'description_fr' => '<p>Texte</p>',
            'starts_at' => $starts, 'ends_at' => $ends, 'status' => 'published', 'city' => 'Abidjan',
            'is_free' => true, 'price' => 0, 'published_at' => now(), 'cover_url' => '/storage/events/cover.jpg',
        ]);
    }

    public function test_list_shows_upcoming_and_ongoing_with_pagination(): void
    {
        Carbon::setTestNow('2026-10-27 15:00:00');
        $this->event('Concert à venir', '2026-11-02 20:00:00');
        $this->event('Festival en cours', '2026-10-25 09:00:00', '2026-10-29 18:00:00');
        $this->event('Salon terminé', '2026-10-10 09:00:00', '2026-10-12 18:00:00');
        $this->event('Brouillon', '2026-11-05 10:00:00', null, ['status' => 'draft']);

        $res = $this->getJson('/api/v1/events')->assertOk()
            ->assertJsonStructure(['data' => [['id', 'slug', 'title', 'cover' => ['url'], 'starts_at', 'is_ongoing', 'web_url']], 'links', 'meta' => ['current_page', 'total']])
            ->assertJsonPath('meta.total', 2);

        $this->assertSame(['Festival en cours', 'Concert à venir'], array_column($res->json('data'), 'title'));
        $this->assertTrue($res->json('data.0.is_ongoing'));
        $this->assertStringStartsWith('http', $res->json('data.0.cover.url'));

        $this->getJson('/api/v1/events?periode=past')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Salon terminé');
    }

    public function test_filters_by_category_city_and_search(): void
    {
        Carbon::setTestNow('2026-10-27 15:00:00');
        $music = EventCategory::create(['slug' => 'musique', 'name_fr' => 'Musique', 'sort_order' => 1]);
        $this->event('Concert Zouglou', '2026-11-02 20:00:00', null, ['category_id' => $music->id]);
        $this->event('Fête des Ignames', '2026-11-08 09:00:00', null, ['city' => 'Bondoukou']);

        $this->getJson('/api/v1/events?categorie=musique')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.category.slug', 'musique');
        $this->getJson('/api/v1/events?ville=Bondoukou')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/events?q=Zouglou')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/events?periode=demain')->assertStatus(422);

        $this->getJson('/api/v1/event-categories')->assertOk()->assertJsonPath('data.0.events_count', 1);
    }

    public function test_detail_and_unknown_or_draft_event_return_404(): void
    {
        Carbon::setTestNow('2026-10-27 15:00:00');
        $this->event('Festival des Masques', '2026-11-10 09:00:00', '2026-11-12 20:00:00', ['organizer_name' => 'Ville de Man', 'organizer_phone' => '07 07 07 07 07', 'latitude' => 7.41, 'longitude' => -7.55]);
        $this->event('Brouillon', '2026-11-05 10:00:00', null, ['status' => 'draft']);

        $this->getJson('/api/v1/events/festival-des-masques')->assertOk()
            ->assertJsonPath('data.organizer.name', 'Ville de Man')
            ->assertJsonPath('data.organizer.phone_e164', '+2250707070707')
            ->assertJsonPath('data.organizer.whatsapp_url', 'https://wa.me/2250707070707')
            ->assertJsonPath('data.latitude', 7.41)
            ->assertJsonStructure(['data' => ['description_html', 'photos', 'videos', 'program']]);

        $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/events/brouillon')->assertStatus(404)->assertJsonPath('message', 'Ressource introuvable.');
        $this->getJson('/api/v1/events/inconnu')->assertStatus(404);
    }

    public function test_detail_status_and_registration_for_each_case(): void
    {
        Carbon::setTestNow('2026-10-27 15:00:00');
        $this->event('A venir', '2026-11-10 09:00:00', null, ['audience' => 'Tout public', 'capacity' => 300, 'registration_deadline' => '2026-11-05 23:59:00']);
        $this->event('Inscriptions closes', '2026-11-10 09:00:00', null, ['registration_deadline' => '2026-10-20 23:59:00']);
        $this->event('En cours', '2026-10-25 09:00:00', '2026-10-29 18:00:00');
        $this->event('Ce matin', '2026-10-27 09:00:00');
        $this->event('Fini', '2026-10-10 09:00:00', '2026-10-12 18:00:00');
        $this->event('Archive', '2026-11-20 09:00:00', null, ['status' => 'past']);
        $this->event('Annule', '2026-11-15 09:00:00', null, ['status' => 'cancelled']);

        $this->getJson('/api/v1/events/a-venir')->assertOk()
            ->assertJsonPath('data.status', 'upcoming')->assertJsonPath('data.registration_open', true)
            ->assertJsonPath('data.audience', 'Tout public')->assertJsonPath('data.capacity', 300)
            ->assertJsonPath('data.on_website', true);
        $this->getJson('/api/v1/events/inscriptions-closes')->assertJsonPath('data.status', 'upcoming')->assertJsonPath('data.registration_open', false);
        $this->getJson('/api/v1/events/en-cours')->assertJsonPath('data.status', 'ongoing')->assertJsonPath('data.registration_open', true);
        $this->getJson('/api/v1/events/ce-matin')->assertJsonPath('data.status', 'ongoing');
        $this->getJson('/api/v1/events/fini')->assertJsonPath('data.status', 'past')->assertJsonPath('data.registration_open', false);
        $this->getJson('/api/v1/events/archive')->assertOk()->assertJsonPath('data.status', 'past');
        // Ville touristique du même nom (seulement si elle est active).
        TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true]);
        $this->getJson('/api/v1/events/a-venir')->assertJsonPath('data.tourist_city', ['slug' => 'abidjan', 'name' => 'Abidjan', 'sites_count' => 0]);
        TouristCity::where('slug', 'abidjan')->update(['is_active' => false]);
        $this->getJson('/api/v1/events/a-venir')->assertJsonPath('data.tourist_city', null);
        $this->getJson('/api/v1/events/annule')->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.registration_open', false)
            ->assertJsonPath('data.on_website', false);

        // Les listes ne montrent toujours que les événements publiés.
        $this->getJson('/api/v1/events?periode=all')->assertJsonPath('meta.total', 5);
    }

    public function test_date_range_keeps_events_taking_place_at_least_partly_in_it(): void
    {
        Carbon::setTestNow('2026-11-06 10:00:00');
        $this->event('Concert du samedi', '2026-11-07 20:00:00');                      // dans le week-end
        $this->event('Festival de la semaine', '2026-11-04 09:00:00', '2026-11-08 18:00:00'); // déborde sur le week-end
        $this->event('Expo de décembre', '2026-12-01 09:00:00', '2026-12-20 18:00:00');
        $this->event('Marché du lundi', '2026-11-09 08:00:00');

        $week = fn (string $q) => array_column($this->getJson('/api/v1/events?'.$q)->assertOk()->json('data'), 'title');
        $this->assertSame(['Festival de la semaine', 'Concert du samedi'], $week('du=2026-11-07&au=2026-11-08'));
        $this->assertSame(['Expo de décembre'], $week('du=2026-12-15'), 'sans fin : tout ce qui finit après');
        $this->assertSame(['Festival de la semaine', 'Concert du samedi'], $week('au=2026-11-08'));
        $this->getJson('/api/v1/events?du=2026-11-08&au=2026-11-07')->assertUnprocessable()->assertJsonValidationErrors('au');
        $this->getJson('/api/v1/events?du=07/11/2026')->assertUnprocessable()->assertJsonValidationErrors('du');
    }

    public function test_cities_of_the_period_with_their_count(): void
    {
        Carbon::setTestNow('2026-11-06 10:00:00');
        $this->event('A', '2026-11-20 20:00:00', null, ['city' => 'Grand-Bassam']);
        $this->event('B', '2026-11-21 20:00:00');
        $this->event('C', '2026-11-22 20:00:00');
        $this->event('Passé', '2026-10-01 20:00:00', null, ['city' => 'Man']);
        $this->event('Brouillon', '2026-11-22 20:00:00', null, ['city' => 'Korhogo', 'status' => 'draft']);

        $this->getJson('/api/v1/event-cities')->assertOk()->assertExactJson(['data' => [['name' => 'Abidjan', 'count' => 2], ['name' => 'Grand-Bassam', 'count' => 1]]]);
        $this->assertSame(['Man'], array_column($this->getJson('/api/v1/event-cities?periode=past')->json('data'), 'name'));
        $this->assertCount(3, $this->getJson('/api/v1/event-cities?periode=all')->json('data'));
    }
}
