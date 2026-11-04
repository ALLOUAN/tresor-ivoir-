<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\AccommodationMedia;
use App\Models\Activity;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\TourCategory;
use App\Models\TourPackage;
use App\Models\TransportOffer;
use App\Models\ArtistProfile;
use App\Models\Artwork;
use App\Models\ArtworkCategory;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\TouristCity;
use App\Models\TransportCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — annuaire : les 7 secteurs et leurs établissements, comme les pages de liste du site. */
class DirectoryApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    private TouristCity $city;

    protected function setUp(): void
    {
        parent::setUp();
        $roots = [
            ['hotels', 'Hôtels & Hébergements', 'Hotels & Accommodations'], ['restaurants', 'Restaurants & Gastronomie', 'Restaurants & Gastronomy'],
            ['sites-touristiques', 'Sites Touristiques', 'Tourist Sites'], ['agences-voyages', 'Agences de Voyages & Tours', 'Travel Agencies & Tours'],
            ['loisirs-culture', 'Loisirs & Culture', 'Leisure & Culture'], ['transports', 'Transports & Mobilité', 'Transport & Mobility'],
            ['art-creations', 'Art & Créations', 'Art & Creations'],
        ];
        foreach ($roots as $i => [$slug, $fr, $en]) {
            ProviderCategory::updateOrCreate(['slug' => $slug], ['name_fr' => $fr, 'name_en' => $en, 'is_active' => true, 'parent_id' => null, 'sort_order' => $i + 1]);
        }
        ProviderCategory::create(['slug' => 'hotels-luxe', 'name_fr' => 'Hôtels de luxe', 'name_en' => 'Luxury', 'is_active' => true, 'parent_id' => ProviderCategory::where('slug', 'hotels')->value('id')]);
        $this->city = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true, 'region_administrative' => 'Lagunes']);
    }

    private function stay(string $name, array $over = []): Accommodation
    {
        return Accommodation::create($over + ['city_id' => $this->city->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'type' => 'hotel', 'is_active' => true, 'stars' => 4, 'room_types' => [['name' => 'Standard', 'price_xof' => 60000]]]);
    }

    public function test_sectors_lists_the_seven_root_sectors_in_order_with_counts(): void
    {
        $this->stay('Hôtel A');
        $this->stay('Hôtel B');
        $this->stay('Hôtel fermé', ['is_active' => false]);
        Restaurant::create(['city_id' => $this->city->id, 'name' => 'Maquis du Plateau', 'slug' => 'maquis-du-plateau', 'is_active' => true]);

        $res = $this->getJson('/api/v1/sectors', self::FR)->assertOk()->assertJsonStructure(['data' => [['slug', 'name', 'icon', 'count']]]);
        $this->assertSame(['hotels', 'restaurants', 'sites-touristiques', 'agences-voyages', 'loisirs-culture', 'transports', 'art-creations'], array_column($res->json('data'), 'slug'));
        $this->assertSame([2, 1, 0, 0, 0, 0, 0], array_column($res->json('data'), 'count'), 'établissements actifs seulement');
        $this->assertSame(['stay', 'food', 'site', 'agency', 'leisure', 'transport', 'art'], array_column($res->json('data'), 'icon'));
        $this->assertSame('Hôtels & Hébergements', $res->json('data.0.name'));

        $this->getJson('/api/v1/sectors', ['Accept-Language' => 'en'])->assertJsonPath('data.0.name', 'Hotels & Accommodations');
    }

    public function test_inactive_sector_is_hidden_and_unknown_sector_is_not_found(): void
    {
        ProviderCategory::where('slug', 'transports')->update(['is_active' => false]);
        $this->assertNotContains('transports', array_column($this->getJson('/api/v1/sectors')->json('data'), 'slug'));
        $this->getJson('/api/v1/sectors/transports/establishments')->assertNotFound();
        $this->getJson('/api/v1/sectors/inexistant/establishments')->assertNotFound();
        $this->getJson('/api/v1/sectors/hotels-luxe/establishments')->assertNotFound(); // sous-catégorie : pas un secteur
    }

    public function test_establishments_are_paginated_in_the_site_order_with_card_data(): void
    {
        foreach (range(1, 23) as $i) {
            $this->stay("Hôtel $i", ['views_count' => $i]);
        }
        $this->stay('Hôtel mis en avant', ['is_featured' => true, 'views_count' => 0, 'stars' => 5, 'room_types' => [['name' => 'Suite', 'price_xof' => 250000], ['name' => 'Supérieure', 'price_xof' => 150000]], 'amenities' => [['label' => 'Piscine'], ['label' => 'Wi-Fi']]]);

        $page1 = $this->getJson('/api/v1/sectors/hotels/establishments?per_page=10', self::FR)->assertOk()
            ->assertJsonStructure(['data' => [['id', 'slug', 'sector', 'name', 'badge', 'description', 'city', 'location', 'image', 'photo_count', 'stars', 'price_from', 'currency', 'rating', 'reviews', 'verified', 'free_cancellation', 'amenities', 'provider_id', 'web_url', 'path', 'map_url']], 'links', 'meta' => ['current_page', 'last_page', 'per_page', 'total']])
            ->assertJsonPath('meta.total', 24)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('sector', 'hotels');
        $first = $page1->json('data.0');
        $this->assertSame('Hôtel mis en avant', $first['name'], 'mis en avant d\'abord, comme sur le site');
        $this->assertSame(['Hôtel 23', 'Hôtel 22'], array_column(array_slice($page1->json('data'), 1, 2), 'name'), 'puis les plus consultés');
        $this->assertSame([5, 150000, 'hotels', 'Abidjan', 'Abidjan · Lagunes', ['Piscine', 'Wi-Fi']], [$first['stars'], $first['price_from'], $first['sector'], $first['city'], $first['location'], $first['amenities']]);
        $this->assertStringEndsWith('/residences-hotels/hotel-mis-en-avant', $first['web_url'], 'fiche de l\'établissement');
        $this->assertSame('/residences-hotels/hotel-mis-en-avant', $first['path']);

        $page3 = $this->getJson('/api/v1/sectors/hotels/establishments?per_page=10&page=3')->assertOk();
        $this->assertCount(4, $page3->json('data'));
        $all = array_merge($page1->json('data'), $this->getJson('/api/v1/sectors/hotels/establishments?per_page=10&page=2')->json('data'), $page3->json('data'));
        $this->assertCount(24, array_unique(array_column($all, 'id')), 'ni doublon ni oubli entre les pages');

        $this->getJson('/api/v1/sectors/hotels/establishments?per_page=51', self::FR)->assertUnprocessable()->assertJsonValidationErrors('per_page');
        $this->getJson('/api/v1/sectors/hotels/establishments?page=0', self::FR)->assertUnprocessable();
    }

    public function test_each_sector_links_to_its_own_site_page(): void
    {
        Restaurant::create(['city_id' => $this->city->id, 'name' => 'Maquis du Plateau', 'slug' => 'maquis-du-plateau', 'is_active' => true, 'short_description' => '<p>Cuisine <b>ivoirienne</b></p>']);
        TransportCompany::create(['city_id' => $this->city->id, 'name' => 'UTB', 'slug' => 'utb', 'is_active' => true]);

        $r = $this->getJson('/api/v1/sectors/restaurants/establishments')->assertOk()->json('data.0');
        $this->assertSame(['/restaurants/maquis-du-plateau', 'Cuisine ivoirienne', null, null], [$r['path'], $r['description'], $r['price_from'], $r['stars']]);
        $this->assertSame('/transports/utb', $this->getJson('/api/v1/sectors/transports/establishments')->json('data.0.path'));
    }

    public function test_art_sector_lists_active_artists_with_their_works(): void
    {
        $cat = ProviderCategory::where('slug', 'art-creations')->first();
        $ac = ArtworkCategory::create(['slug' => 'peinture', 'name_fr' => 'Peinture', 'name_en' => 'Painting', 'is_active' => true]);
        $make = function (string $name, string $status, int $works) use ($cat, $ac) {
            $p = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'status' => $status, 'is_verified' => true]);
            $profile = ArtistProfile::forProvider($p);
            for ($i = 0; $i < $works; $i++) {
                Artwork::create(['provider_id' => $p->id, 'category_id' => $ac->id, 'title' => "$name $i", 'slug' => \Illuminate\Support\Str::slug("$name $i"), 'price_xof' => 100000, 'stock_quantity' => 1, 'images' => [], 'status' => Artwork::STATUS_PUBLISHED]);
            }

            return $profile;
        };
        $make('Atelier Koffi', 'active', 1);
        $make('Galerie Aya', 'active', 3);
        $make('Artiste suspendu', 'suspended', 5);

        $this->assertSame(2, collect($this->getJson('/api/v1/sectors')->json('data'))->firstWhere('slug', 'art-creations')['count']);
        $res = $this->getJson('/api/v1/sectors/art-creations/establishments')->assertOk();
        $this->assertSame(['Galerie Aya', 'Atelier Koffi'], array_column($res->json('data'), 'name'), 'le plus d\'œuvres d\'abord');
        $this->assertSame([3, 'art-creations', true], [$res->json('data.0.photo_count'), $res->json('data.0.sector'), $res->json('data.0.verified')]);
        $this->assertStringStartsWith('/artistes/', $res->json('data.0.path'));
    }

    /** Prestataire noté / vérifié, rattaché à un établissement. */
    private function provider(float $rating, bool $verified): Provider
    {
        $p = Provider::create([
            'user_id' => User::factory()->provider()->create()->id, 'category_id' => ProviderCategory::where('slug', 'hotels')->value('id'),
            'name' => 'P'.uniqid(), 'slug' => 'p-'.uniqid(), 'status' => 'active', 'is_verified' => $verified,
        ]);
        // Note calculée à partir des avis (non modifiable en masse) : fixée directement pour le test.
        $p->forceFill(['rating_avg' => $rating, 'rating_count' => 10])->save();

        return $p;
    }

    private function seedFilterable(): TouristCity
    {
        $bassam = TouristCity::create(['name' => 'Grand-Bassam', 'slug' => 'grand-bassam', 'is_active' => true]);
        $room = fn (int $p) => ['room_types' => [['name' => 'Chambre', 'price_xof' => $p]]];
        $this->stay('Petit budget', $room(30000) + ['provider_id' => $this->provider(3.2, false)->id]);
        $this->stay('Pile 50 000', $room(50000) + ['provider_id' => $this->provider(4.1, true)->id]);
        $this->stay('Confort Bassam', $room(150000) + ['city_id' => $bassam->id, 'provider_id' => $this->provider(4.6, true)->id]);
        $this->stay('Luxe', $room(320000) + ['provider_id' => $this->provider(4.8, false)->id]);
        $this->stay('Sans prix', ['room_types' => [], 'city_id' => $bassam->id]);

        return $bassam;
    }

    private function names(string $query): array
    {
        return collect($this->getJson('/api/v1/sectors/hotels/establishments?'.$query, self::FR)->assertOk()->json('data'))->pluck('name')->sort()->values()->all();
    }

    public function test_filters_list_useful_choices_with_counts(): void
    {
        $bassam = $this->seedFilterable();
        $f = $this->getJson('/api/v1/sectors/hotels/filters')->assertOk()
            ->assertJsonStructure(['data' => ['total', 'cities' => [['id', 'name', 'count']], 'prices' => [['key', 'min', 'max', 'count']], 'ratings' => [['min', 'count']], 'verified']])
            ->json('data');
        $this->assertSame(5, $f['total']);
        $this->assertSame([['id' => $this->city->id, 'name' => 'Abidjan', 'count' => 3], ['id' => $bassam->id, 'name' => 'Grand-Bassam', 'count' => 2]], $f['cities'], 'villes qui ont des établissements, par ordre alphabétique');
        $this->assertSame(['low' => 1, 'mid' => 1, 'high' => 1, 'luxury' => 1], array_column($f['prices'], 'count', 'key'), 'mêmes tranches que /residences-hotels ; sans prix : dans aucune');
        $this->assertEquals([3, 4, 4.5], array_column($f['ratings'], 'min'));
        $this->assertSame([4, 3, 2], array_column($f['ratings'], 'count'), 'au moins 3, 4, 4,5 étoiles');
        $this->assertSame(2, $f['verified']);

        $this->assertSame([], $this->getJson('/api/v1/sectors/restaurants/filters')->json('data.prices'), 'pas de budget hors hébergements');
        $this->getJson('/api/v1/sectors/inconnu/filters')->assertNotFound();
    }

    public function test_filter_counts_take_the_other_chosen_filters_into_account(): void
    {
        $bassam = $this->seedFilterable();
        $f = $this->getJson('/api/v1/sectors/hotels/filters?city='.$bassam->id)->assertOk()->json('data');
        $this->assertSame(2, $f['total'], 'résultats avec les filtres choisis');
        $this->assertSame(['low' => 0, 'mid' => 0, 'high' => 1, 'luxury' => 0], array_column($f['prices'], 'count', 'key'), 'budgets comptés à Grand-Bassam');
        $this->assertSame([1, 1, 1], array_column($f['ratings'], 'count'));
        $this->assertSame(1, $f['verified']);
        $this->assertSame([3, 2], array_column($f['cities'], 'count'), 'la ville choisie ne réduit pas les autres villes proposées');

        $f = $this->getJson('/api/v1/sectors/hotels/filters?price=low&city='.$bassam->id)->assertOk()->json('data');
        $this->assertSame(0, $f['total']);
        $this->assertSame([['id' => $this->city->id, 'name' => 'Abidjan', 'count' => 1], ['id' => $bassam->id, 'name' => 'Grand-Bassam', 'count' => 0]], $f['cities'], 'toutes les villes du secteur, comptées avec le budget choisi (0 : choix grisé)');
        $this->assertSame(1, array_column($f['prices'], 'count', 'key')['high'], 'budgets comptés sans le budget choisi');

        $this->assertSame([2, 2, 1], array_column($this->getJson('/api/v1/sectors/hotels/filters?verified=1&rating=4')->json('data.ratings'), 'count'), 'note comptée parmi les vérifiés');
        $this->getJson('/api/v1/sectors/hotels/filters?rating=2', self::FR)->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->getJson('/api/v1/sectors/restaurants/filters?price=low', self::FR)->assertUnprocessable()->assertJsonValidationErrors('price');
    }

    public function test_each_filter_narrows_the_list_and_they_combine(): void
    {
        $bassam = $this->seedFilterable();
        $this->assertSame(['Confort Bassam', 'Sans prix'], $this->names('city='.$bassam->id));
        $this->assertSame(['Petit budget'], $this->names('price=low'));
        $this->assertSame(['Pile 50 000'], $this->names('price=mid'), 'borne basse incluse, haute exclue, comme sur le site');
        $this->assertSame(['Luxe'], $this->names('price=luxury'));
        $this->assertSame(['Confort Bassam', 'Luxe', 'Pile 50 000'], $this->names('rating=4'));
        $this->assertSame(['Confort Bassam', 'Luxe'], $this->names('rating=4.5'));
        $this->assertSame(['Confort Bassam', 'Pile 50 000'], $this->names('verified=1'));
        $this->assertSame(['Confort Bassam'], $this->names('verified=1&rating=4.5&city='.$bassam->id));
        $this->assertSame([], $this->names('price=low&verified=1'));

        // Pagination sur la liste filtrée.
        $res = $this->getJson('/api/v1/sectors/hotels/establishments?rating=3&per_page=2')->assertOk();
        $this->assertSame([4, 2], [$res->json('meta.total'), $res->json('meta.last_page')]);
        $this->assertStringContainsString('rating=3', $res->json('links.next'), 'filtres gardés dans le lien de la page suivante');
    }

    public function test_invalid_filters_are_refused_with_a_clear_message(): void
    {
        $this->getJson('/api/v1/sectors/hotels/establishments?city=999999', self::FR)->assertUnprocessable()->assertJsonValidationErrors('city');
        $this->getJson('/api/v1/sectors/hotels/establishments?rating=2', self::FR)->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->getJson('/api/v1/sectors/hotels/establishments?price=gratuit', self::FR)->assertUnprocessable()->assertJsonValidationErrors('price');
        $this->getJson('/api/v1/sectors/restaurants/establishments?price=low', self::FR)->assertUnprocessable()
            ->assertJsonPath('errors.price.0', 'Le filtre de budget ne concerne que les hébergements.');
        $this->getJson('/api/v1/sectors/restaurants/establishments?price=low', ['Accept-Language' => 'en'])
            ->assertJsonPath('errors.price.0', 'The budget filter only applies to accommodation.');
    }

    public function test_art_sector_filters_artists_by_city(): void
    {
        $cat = ProviderCategory::where('slug', 'art-creations')->first();
        foreach ([['Atelier Koffi', 'Abidjan'], ['Galerie Aya', 'Grand-Bassam']] as [$name, $city]) {
            $p = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'status' => 'active']);
            ArtistProfile::forProvider($p)->update(['city' => $city]);
        }
        TouristCity::create(['name' => 'Grand-Bassam', 'slug' => 'grand-bassam', 'is_active' => true]);
        $cities = $this->getJson('/api/v1/sectors/art-creations/filters')->json('data.cities');
        $this->assertSame(['Abidjan', 'Grand-Bassam'], array_column($cities, 'name'));
        $bassam = collect($cities)->firstWhere('name', 'Grand-Bassam')['id'];
        $this->assertSame(['Galerie Aya'], array_column($this->getJson('/api/v1/sectors/art-creations/establishments?city='.$bassam)->json('data'), 'name'));
    }

    /** Avis approuvé (sauf $status), créé à $daysAgo jours. */
    private function review(Provider $p, int $rating, int $daysAgo, array $over = []): Review
    {
        $r = Review::create($over + ['provider_id' => $p->id, 'rating' => $rating, 'comment' => "Avis $daysAgo", 'status' => 'approved', 'author_name' => 'Awa Koné']);
        $r->forceFill(['created_at' => now()->subDays($daysAgo)])->save();

        return $r;
    }

    public function test_establishment_page_has_photos_description_facilities_rating_and_latest_reviews(): void
    {
        $p = $this->provider(4.6, true);
        $stay = $this->stay('Hôtel Ivoire', [
            'provider_id' => $p->id, 'cover_image' => '/storage/cover.jpg',
            'short_description' => 'Palace sur la lagune.', 'description' => "<p>Grand hôtel.</p>\n\n\n\nVue sur la lagune &amp; le Plateau.",
            'adresse' => 'Boulevard Hassan II, Cocody', 'quartier' => 'Cocody', 'latitude' => 5.36, 'longitude' => -4.0,
            'amenities' => [['icon' => 'fas fa-wifi', 'label' => 'Wi-Fi gratuit'], ['icon' => 'fa-solid fa-person-swimming', 'label' => 'Piscine'], ['label' => ''], ['label' => 'Navette']],
        ]);
        $stay->forceFill(['description_en' => 'Grand hotel on the lagoon.'])->save();
        AccommodationMedia::create(['accommodation_id' => $stay->id, 'type' => 'photo', 'url' => '/storage/b.jpg', 'sort_order' => 2]);
        AccommodationMedia::create(['accommodation_id' => $stay->id, 'type' => 'photo', 'url' => 'https://cdn.test/a.jpg', 'sort_order' => 1]);
        AccommodationMedia::create(['accommodation_id' => $stay->id, 'type' => 'video', 'url' => '/storage/v.mp4', 'sort_order' => 0]);

        $user = User::factory()->create(['first_name' => 'Koffi']);
        for ($d = 1; $d <= 6; $d++) {
            $this->review($p, $d % 5 + 1, $d * 10, ['rating_quality' => 4, 'rating_clean' => $d === 1 ? 5 : 3]);
        }
        $newest = $this->review($p, 5, 0, ['user_id' => $user->id, 'author_name' => 'Koffi Yao Kouassi', 'title' => 'Parfait', 'is_verified' => true]);
        ReviewReply::create(['review_id' => $newest->id, 'provider_id' => $p->id, 'reply_text' => 'Merci !', 'is_visible' => true, 'replied_by' => $p->user_id]);
        $hidden = $this->review($p, 4, 1);
        ReviewReply::create(['review_id' => $hidden->id, 'provider_id' => $p->id, 'reply_text' => 'Masquée', 'is_visible' => false, 'replied_by' => $p->user_id]);
        $this->review($p, 1, 0, ['status' => 'pending', 'comment' => 'En attente']);

        $d = $this->getJson('/api/v1/sectors/hotels/establishments/hotel-ivoire', self::FR)->assertOk()->json('data');
        $this->assertSame(['https://cdn.test/a.jpg', url('/storage/b.jpg'), url('/storage/cover.jpg')], $d['photos'], 'galerie dans l\'ordre, couverture, sans vidéo');
        $this->assertSame('Palace sur la lagune.', $d['summary']);
        $this->assertSame("Grand hôtel.\n\nVue sur la lagune & le Plateau.", $d['description'], 'texte simple');
        $this->assertSame([['label' => 'Wi-Fi gratuit', 'icon' => 'wifi'], ['label' => 'Piscine', 'icon' => 'person-swimming'], ['label' => 'Navette', 'icon' => null]], $d['facilities']);
        $this->assertSame('Boulevard Hassan II, Cocody', $d['address'], 'quartier déjà dans l\'adresse');
        $this->assertEquals([5.36, -4.0], [$d['latitude'], $d['longitude']]);
        $this->assertSame([4.6, 'hotels', true, 60000], [$d['rating'], $d['sector'], $d['verified'], $d['price_from']], 'données de la carte aussi');
        $this->assertEquals(['quality' => 4.0, 'price' => null, 'welcome' => null, 'clean' => 3.3], $d['rating_details']);

        $this->assertCount(5, $d['latest_reviews'], 'les 5 plus récents, comme le site');
        $this->assertSame([$newest->id, $hidden->id], array_column(array_slice($d['latest_reviews'], 0, 2), 'id'));
        $first = $d['latest_reviews'][0];
        $this->assertSame(['Koffi', 5, 'Parfait', true, 'Merci !'], [$first['author'], $first['rating'], $first['title'], $first['verified'], $first['reply']['text']], 'prénom seulement');
        $this->assertSame('Awa', $d['latest_reviews'][1]['author']);
        $this->assertNull($d['latest_reviews'][1]['reply'], 'réponse masquée par le prestataire');
        $this->assertNotContains('En attente', array_column($d['latest_reviews'], 'comment'));
        $this->assertSame(1, $stay->fresh()->views_count, 'consultation comptée comme sur le site');

        $this->assertSame('Grand hotel on the lagoon.', $this->getJson('/api/v1/sectors/hotels/establishments/hotel-ivoire', ['Accept-Language' => 'en'])->json('data.description'));
    }

    public function test_establishment_page_gives_phone_for_calls_and_whatsapp_only_for_mobiles(): void
    {
        $contact = fn (?string $phone) => array_values(array_intersect_key(
            $this->getJson('/api/v1/sectors/hotels/establishments/'.$this->stay('Hôtel '.uniqid(), ['phone' => $phone])->slug)->assertOk()->json('data'),
            ['phone' => 1, 'phone_e164' => 1, 'whatsapp_url' => 1],
        ));
        $this->assertSame(['07 08 09 10 11', '+2250708091011', 'https://wa.me/2250708091011'], $contact('07 08 09 10 11'), 'mobile ivoirien : indicatif ajouté');
        $this->assertSame(['+225 27 22 48 26 00', '+2252722482600', null], $contact('+225 27 22 48 26 00'), 'fixe : appel, pas de WhatsApp');
        $this->assertSame(['+33 6 12 34 56 78', '+33612345678', 'https://wa.me/33612345678'], $contact('+33 6 12 34 56 78'));
        $this->assertSame([null, null, null], $contact('123'), 'numéro inutilisable : rien');
        $this->assertSame([null, null, null], $contact(null));
    }

    public function test_establishment_page_without_provider_or_content_and_not_found_cases(): void
    {
        $this->stay('Hôtel simple');
        $this->stay('Hôtel fermé', ['is_active' => false]);
        $d = $this->getJson('/api/v1/sectors/hotels/establishments/hotel-simple')->assertOk()->json('data');
        $this->assertSame([[], null, null, [], null, null, []], [$d['photos'], $d['summary'], $d['description'], $d['facilities'], $d['address'], $d['rating_details'], $d['latest_reviews']]);
        $this->assertSame(0, $this->getJson('/api/v1/sectors/hotels/establishments/hotel-simple/reviews')->assertOk()->json('meta.total'));

        $this->getJson('/api/v1/sectors/hotels/establishments/hotel-ferme')->assertNotFound();
        $this->getJson('/api/v1/sectors/restaurants/establishments/hotel-simple')->assertNotFound()->assertJsonPath('message', fn ($m) => is_string($m));
        $this->getJson('/api/v1/sectors/inconnu/establishments/hotel-simple')->assertNotFound();
        $this->getJson('/api/v1/sectors/hotels/establishments/inconnu/reviews')->assertNotFound();
    }

    public function test_all_reviews_are_paginated_newest_first(): void
    {
        $p = $this->provider(4.0, false);
        $this->stay('Hôtel Avis', ['provider_id' => $p->id]);
        for ($d = 1; $d <= 12; $d++) {
            $this->review($p, 4, $d);
        }
        $this->review($p, 1, 0, ['status' => 'rejected']);
        $res = $this->getJson('/api/v1/sectors/hotels/establishments/hotel-avis/reviews?per_page=5&page=3')->assertOk()
            ->assertJsonStructure(['data' => [['id', 'author', 'rating', 'title', 'comment', 'verified', 'visited_at', 'created_at', 'reply']], 'meta' => ['total', 'last_page']]);
        $this->assertSame([12, 3], [$res->json('meta.total'), $res->json('meta.last_page')]);
        $this->assertSame(['Avis 11', 'Avis 12'], array_column($res->json('data'), 'comment'));
        $this->assertSame(10, count($this->getJson('/api/v1/sectors/hotels/establishments/hotel-avis/reviews')->json('data')), '10 par page par défaut');
        $this->getJson('/api/v1/sectors/hotels/establishments/hotel-avis/reviews?per_page=99')->assertUnprocessable();
    }

    public function test_artist_page_uses_the_profile_and_works(): void
    {
        $cat = ProviderCategory::where('slug', 'art-creations')->first();
        $ac = ArtworkCategory::create(['slug' => 'peinture', 'name_fr' => 'Peinture', 'name_en' => 'Painting', 'is_active' => true]);
        $p = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => 'Galerie Aya', 'slug' => 'galerie-aya', 'status' => 'active']);
        $profile = ArtistProfile::forProvider($p);
        $profile->update(['tagline' => 'Peintre de la lagune', 'bio' => 'Née à Bassam.', 'statement' => 'La couleur avant tout.', 'photo' => '/storage/aya.jpg', 'studio_photo' => '/storage/atelier.jpg']);
        Artwork::create(['provider_id' => $p->id, 'category_id' => $ac->id, 'title' => 'Lagune', 'slug' => 'lagune', 'price_xof' => 100000, 'stock_quantity' => 1, 'images' => ['/storage/lagune.jpg'], 'status' => Artwork::STATUS_PUBLISHED]);
        Artwork::create(['provider_id' => $p->id, 'category_id' => $ac->id, 'title' => 'Brouillon', 'slug' => 'brouillon', 'price_xof' => 100000, 'stock_quantity' => 1, 'images' => ['/storage/brouillon.jpg'], 'status' => Artwork::STATUS_DRAFT]);
        $this->review($p, 5, 2);

        $d = $this->getJson('/api/v1/sectors/art-creations/establishments/'.$profile->slug)->assertOk()->json('data');
        $this->assertSame([url('/storage/aya.jpg'), url('/storage/atelier.jpg'), url('/storage/lagune.jpg')], $d['photos'], 'œuvres visibles seulement');
        $this->assertSame(['Peintre de la lagune', "Née à Bassam.\n\nLa couleur avant tout."], [$d['summary'], $d['description']]);
        $this->assertCount(1, $d['latest_reviews']);
        $this->assertStringStartsWith('/artistes/', $d['path']);
    }

    private function offers(string $sector, string $slug, string $lang = 'fr'): array
    {
        return $this->getJson("/api/v1/sectors/$sector/establishments/$slug/offers", ['Accept-Language' => $lang])->assertOk()
            ->assertJsonStructure(['data' => ['kind', 'total', 'web_url', 'groups']])->json('data');
    }

    /** Prestataire actif du secteur $sector. */
    private function sectorProvider(string $sector): Provider
    {
        return Provider::create([
            'user_id' => User::factory()->provider()->create()->id, 'category_id' => ProviderCategory::where('slug', $sector)->value('id'),
            'name' => 'P'.uniqid(), 'slug' => 'p-'.uniqid(), 'status' => 'active',
        ]);
    }

    public function test_rooms_tab_lists_room_types_with_capacity_size_amenities_and_booking_link(): void
    {
        $this->stay('Hôtel Lagune', ['room_types' => [
            ['name' => 'Chambre Supérieure', 'max_adults' => 2, 'max_children' => 1, 'area_m2' => 32, 'price_xof' => 120000, 'amenities' => ['Climatisation', ''], 'photos' => ['/storage/r1.jpg'], 'description' => '<p>Vue jardin.</p>'],
            ['name' => 'Suite', 'max_adults' => 1, 'price_xof' => 0],
            ['max_adults' => 2],
        ]]);
        $d = $this->offers('hotels', 'hotel-lagune');
        $this->assertSame(['rooms', 2], [$d['kind'], $d['total']], 'chambre sans nom écartée');
        $this->assertStringEndsWith('/residences-hotels/hotel-lagune/chambres', $d['web_url']);
        [$room, $suite] = $d['groups'][0]['items'];
        $this->assertSame(['Chambre Supérieure', 'Vue jardin.', 120000, 'night', url('/storage/r1.jpg')], [$room['name'], $room['description'], $room['price'], $room['price_unit'], $room['image']]);
        $this->assertSame(['2 adultes · 1 enfant', '32 m²'], $room['facts']);
        $this->assertSame(['Climatisation'], $room['tags']);
        $this->assertStringContainsString('/residences-hotels/hotel-lagune?room=Chambre%20Sup%C3%A9rieure#booking-module', $room['web_url'], 'même lien que « Réserver » sur le site');
        $this->assertSame([null, null, ['1 adulte']], [$suite['price'], $suite['price_unit'], $suite['facts']], 'prix nul : pas de prix affiché');
        $this->assertSame(['2 adults · 1 child', '32 m²'], $this->offers('hotels', 'hotel-lagune', 'en')['groups'][0]['items'][0]['facts']);
    }

    public function test_menu_activities_tours_and_transport_offers_grouped_by_category(): void
    {
        $resto = $this->sectorProvider('restaurants');
        Restaurant::create(['city_id' => $this->city->id, 'provider_id' => $resto->id, 'name' => 'Maquis', 'slug' => 'maquis', 'is_active' => true]);
        $mains = MenuCategory::create(['slug' => 'plats-'.uniqid(), 'name_fr' => 'Plats', 'name_en' => 'Mains', 'sort_order' => 2, 'is_active' => true]);
        $starters = MenuCategory::create(['slug' => 'entrees-'.uniqid(), 'name_fr' => 'Entrées', 'name_en' => 'Starters', 'sort_order' => 1, 'is_active' => true]);
        MenuItem::create(['provider_id' => $resto->id, 'category_id' => $mains->id, 'name' => 'Garba', 'price_xof' => 1500, 'is_available' => true, 'images' => ['/storage/garba.jpg']]);
        MenuItem::create(['provider_id' => $resto->id, 'category_id' => $starters->id, 'name' => 'Alloco', 'price_xof' => 1000, 'is_available' => true, 'is_featured' => true]);
        MenuItem::create(['provider_id' => $resto->id, 'category_id' => $mains->id, 'name' => 'Épuisé', 'price_xof' => 1000, 'is_available' => false]);
        $menu = $this->offers('restaurants', 'maquis');
        $this->assertSame(['menu', 2], [$menu['kind'], $menu['total']], 'plats indisponibles absents');
        $this->assertSame(['Entrées', 'Plats'], array_column($menu['groups'], 'name'), 'ordre des catégories du site');
        $this->assertSame(['Alloco', 1000, 'item', true], [$menu['groups'][0]['items'][0]['name'], $menu['groups'][0]['items'][0]['price'], $menu['groups'][0]['items'][0]['price_unit'], $menu['groups'][0]['items'][0]['featured']]);
        $this->assertSame(url('/storage/garba.jpg'), $menu['groups'][1]['items'][0]['image']);
        $this->assertSame(['Starters', 'Mains'], array_column($this->offers('restaurants', 'maquis', 'en')['groups'], 'name'), 'catégories traduites');

        $leisure = $this->sectorProvider('loisirs-culture');
        \App\Models\LeisureVenue::create(['city_id' => $this->city->id, 'provider_id' => $leisure->id, 'name' => 'Parc Aqua', 'slug' => 'parc-aqua', 'is_active' => true]);
        $cat = \App\Models\ActivityCategory::create(['slug' => 'eau-'.uniqid(), 'name_fr' => 'Sports nautiques', 'name_en' => 'Water sports', 'is_active' => true]);
        Activity::create(['provider_id' => $leisure->id, 'category_id' => $cat->id, 'name' => 'Kayak', 'slug' => 'kayak', 'price_xof' => 5000, 'duration_minutes' => 90, 'max_participants' => 8, 'min_age' => 10, 'is_available' => true]);
        $visits = \App\Models\ActivityCategory::create(['slug' => 'visites-'.uniqid(), 'name_fr' => 'Visites', 'name_en' => 'Tours', 'is_active' => true]);
        Activity::create(['provider_id' => $leisure->id, 'category_id' => $visits->id, 'sort_order' => 2, 'name' => 'Visite libre', 'slug' => 'visite-libre', 'price_xof' => 2000, 'duration_minutes' => 120, 'is_available' => true]);
        $acts = $this->offers('loisirs-culture', 'parc-aqua');
        $this->assertSame(['activities', ['Sports nautiques', 'Visites']], [$acts['kind'], array_column($acts['groups'], 'name')], 'une catégorie par groupe, dans l\'ordre des activités');
        $this->assertSame(['1 h 30', 'Jusqu\'à 8 personnes', 'Dès 10 ans'], $acts['groups'][0]['items'][0]['facts']);
        $this->assertSame(['person', url('/activites/kayak')], [$acts['groups'][0]['items'][0]['price_unit'], $acts['groups'][0]['items'][0]['web_url']]);
        $this->assertSame(['2 h'], $acts['groups'][1]['items'][0]['facts']);

        $agency = $this->sectorProvider('agences-voyages');
        \App\Models\TravelAgency::create(['city_id' => $this->city->id, 'provider_id' => $agency->id, 'name' => 'Ivoire Tours', 'slug' => 'ivoire-tours', 'is_active' => true]);
        $tc = TourCategory::create(['slug' => 'balneaire-'.uniqid(), 'name_fr' => 'Balnéaire', 'name_en' => 'Seaside']);
        TourPackage::create(['provider_id' => $agency->id, 'category_id' => $tc->id, 'name' => 'Circuit Assinie', 'slug' => 'circuit-assinie', 'summary' => 'Plages et lagune.', 'price_xof' => 45000, 'duration_days' => 3, 'max_participants' => 10, 'is_available' => true]);
        $tours = $this->offers('agences-voyages', 'ivoire-tours');
        $tour = $tours['groups'][0]['items'][0];
        $this->assertSame(['tours', 'Plages et lagune.', ['3 jours', 'Jusqu\'à 10 personnes']], [$tours['kind'], $tour['description'], $tour['facts']]);
        $this->assertSame(url('/agences-voyages/ivoire-tours/circuits/circuit-assinie'), $tour['web_url']);

        $transport = $this->sectorProvider('transports');
        TransportCompany::create(['city_id' => $this->city->id, 'provider_id' => $transport->id, 'name' => 'Navette Express', 'slug' => 'navette-express', 'is_active' => true]);
        $shuttles = \App\Models\TransportCategory::create(['slug' => 'navettes-'.uniqid(), 'name_fr' => 'Navettes', 'name_en' => 'Shuttles', 'is_active' => true]);
        TransportOffer::create(['provider_id' => $transport->id, 'category_id' => $shuttles->id, 'name' => 'Abidjan – Yamoussoukro', 'slug' => 'abj-yakro', 'price_xof' => 0, 'minimum_xof' => 8000, 'route_from' => 'Abidjan', 'route_to' => 'Yamoussoukro', 'trip_minutes' => 180, 'max_passengers' => 14, 'is_available' => true]);
        $offer = $this->offers('transports', 'navette-express')['groups'][0]['items'][0];
        $this->assertSame([8000, 'trip', ['Abidjan → Yamoussoukro', '3 h', 'Jusqu\'à 14 passagers']], [$offer['price'], $offer['price_unit'], $offer['facts']], 'prix minimum à défaut de prix fixe');
    }

    public function test_offers_tab_for_artist_without_provider_and_not_found(): void
    {
        $cat = ProviderCategory::where('slug', 'art-creations')->first();
        $ac = ArtworkCategory::create(['slug' => 'peinture', 'name_fr' => 'Peinture', 'name_en' => 'Painting', 'is_active' => true]);
        $p = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => 'Galerie Aya', 'slug' => 'galerie-aya', 'status' => 'active']);
        $profile = ArtistProfile::forProvider($p);
        Artwork::create(['provider_id' => $p->id, 'category_id' => $ac->id, 'title' => 'Lagune', 'slug' => 'lagune', 'medium' => 'Acrylique', 'dimensions' => '60 × 80 cm', 'year_created' => 2025, 'price_xof' => 250000, 'stock_quantity' => 1, 'images' => ['/storage/lagune.jpg'], 'status' => Artwork::STATUS_PUBLISHED]);
        Artwork::create(['provider_id' => $p->id, 'category_id' => $ac->id, 'title' => 'Vendue', 'slug' => 'vendue', 'price_xof' => 90000, 'stock_quantity' => 0, 'images' => [], 'status' => Artwork::STATUS_SOLD]);
        Artwork::create(['provider_id' => $p->id, 'category_id' => $ac->id, 'title' => 'Brouillon', 'slug' => 'brouillon', 'price_xof' => 1, 'stock_quantity' => 1, 'images' => [], 'status' => Artwork::STATUS_DRAFT]);
        $works = $this->offers('art-creations', $profile->slug);
        $this->assertSame(['works', 2], [$works['kind'], $works['total']]);
        [$on, $sold] = $works['groups'][0]['items'];
        $this->assertSame(['Lagune', 250000, ['Acrylique', '60 × 80 cm', '2025'], url('/art-creations/lagune')], [$on['name'], $on['price'], $on['facts'], $on['web_url']]);
        $this->assertSame([null, ['Vendue']], [$sold['price'], $sold['facts']], 'œuvre vendue : sans prix, marquée');

        $this->stay('Hôtel sans chambre', ['room_types' => []]);
        $this->assertSame([0, []], array_values(array_intersect_key($this->offers('hotels', 'hotel-sans-chambre'), ['total' => 1, 'groups' => 1])));
        Restaurant::create(['city_id' => $this->city->id, 'name' => 'Sans prestataire', 'slug' => 'sans-prestataire', 'is_active' => true]);
        $this->assertSame(0, $this->offers('restaurants', 'sans-prestataire')['total']);
        $this->getJson('/api/v1/sectors/hotels/establishments/inconnu/offers')->assertNotFound();
    }

    public function test_member_leaves_a_review_pending_moderation_once_per_establishment(): void
    {
        $p = $this->provider(4.0, true);
        $this->stay('Hôtel Avis', ['provider_id' => $p->id]);
        $url = '/api/v1/sectors/hotels/establishments/hotel-avis/reviews';
        $review = ['rating' => 4, 'rating_clean' => 5, 'title' => 'Très bien', 'comment' => 'Chambre propre, accueil chaleureux, petit-déjeuner copieux.'];

        $this->postJson($url, $review, self::FR)->assertUnauthorized();
        $this->getJson($url.'/mine')->assertUnauthorized();

        $user = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Koné']);
        \Laravel\Sanctum\Sanctum::actingAs($user);
        $this->assertNull($this->getJson($url.'/mine')->assertOk()->json('data'));

        $this->postJson($url, ['rating' => 6, 'comment' => 'Trop court'], self::FR)->assertUnprocessable()->assertJsonValidationErrors(['rating', 'comment']);
        $res = $this->postJson($url, $review, self::FR)->assertCreated()
            ->assertJsonPath('message', 'Votre avis a été soumis et sera publié après modération. Merci !');
        $this->assertSame(['Awa', 4, 'Très bien', 'pending', false], [$res->json('data.author'), $res->json('data.rating'), $res->json('data.title'), $res->json('data.status'), $res->json('data.verified')]);
        $this->assertDatabaseHas('reviews', ['provider_id' => $p->id, 'user_id' => $user->id, 'status' => 'pending', 'author_name' => 'Awa Koné', 'rating_clean' => 5]);
        $this->assertSame(0, $this->getJson($url)->json('meta.total'), 'pas publié avant modération');

        $this->postJson($url, $review, self::FR)->assertStatus(409)->assertJsonPath('message', 'Vous avez déjà laissé un avis pour cet établissement.');
        $this->assertSame('pending', $this->getJson($url.'/mine')->assertOk()->json('data.status'));
        Review::where('user_id', $user->id)->update(['status' => 'approved']);
        $this->assertSame([1, 'approved'], [$this->getJson($url)->json('meta.total'), $this->getJson($url.'/mine')->json('data.status')]);

        $this->stay('Sans prestataire');
        $this->postJson('/api/v1/sectors/hotels/establishments/sans-prestataire/reviews', $review, self::FR)->assertUnprocessable()
            ->assertJsonPath('message', 'Cet établissement ne reçoit pas encore d\'avis.');
        $this->postJson('/api/v1/sectors/hotels/establishments/inconnu/reviews', $review)->assertNotFound();
    }

    public function test_review_after_a_paid_stay_is_marked_verified_and_rate_limited_separately(): void
    {
        $p = $this->provider(4.0, true);
        $this->stay('Hôtel Vérifié', ['provider_id' => $p->id]);
        $user = User::factory()->create();
        \Laravel\Sanctum\Sanctum::actingAs($user);
        // Réservation confirmée et passée : même règle que le site (Review::verifiedStayFor).
        $stay = Accommodation::where('slug', 'hotel-verifie')->first();
        \App\Models\BookingRequest::create([
            'provider_id' => $p->id, 'user_id' => $user->id, 'bookable_type' => 'accommodation', 'bookable_id' => $stay->id,
            'bookable_name' => $stay->name, 'booking_date' => now()->subDay()->toDateString(), 'party_size' => 2,
            'full_name' => 'Client', 'email' => $user->email, 'status' => \App\Models\BookingRequest::STATUS_CONFIRMED,
        ]);
        $res = $this->postJson('/api/v1/sectors/hotels/establishments/hotel-verifie/reviews', ['rating' => 5, 'comment' => 'Séjour parfait du début à la fin, je recommande.'])->assertCreated();
        $this->assertTrue($res->json('data.verified'), 'passage vérifié');

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/v1/sectors/hotels/establishments/hotel-verifie/reviews', ['rating' => 5, 'comment' => 'x'])->assertStatus(422);
        }
        $this->postJson('/api/v1/sectors/hotels/establishments/hotel-verifie/reviews', ['rating' => 5, 'comment' => 'x'])->assertStatus(429);
        $this->getJson('/api/v1/sectors/hotels/establishments/hotel-verifie')->assertOk();
    }

    public function test_site_pages_using_the_shared_listing_still_render(): void
    {
        $this->stay('Hôtel A');
        $this->get('/nos-etablissements')->assertOk()->assertSee('Hôtel A');
    }
}
