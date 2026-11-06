<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\ProviderCategory;
use App\Models\TouristCategory;
use App\Models\TouristCity;
use App\Models\TouristSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — tourisme : mêmes règles que les pages /tourisme et /sites-touristiques du site. */
class TourismApiTest extends TestCase
{
    use RefreshDatabase;

    private TouristCity $man;

    private TouristCategory $nature;

    private TouristCategory $plages;

    protected function setUp(): void
    {
        parent::setUp();
        ProviderCategory::updateOrCreate(['slug' => 'hotels'], ['name_fr' => 'Hôtels', 'name_en' => 'Hotels', 'is_active' => true, 'parent_id' => null]);
        $this->nature = TouristCategory::create(['name' => 'Parcs & Espaces Naturels', 'slug' => 'nature', 'sort_order' => 1, 'is_active' => true, 'color' => '#22C55E']);
        $this->plages = TouristCategory::create(['name' => 'Plages', 'slug' => 'plages', 'sort_order' => 2, 'is_active' => true]);
        TouristCategory::create(['name' => 'Cachée', 'slug' => 'cachee', 'sort_order' => 3, 'is_active' => false]);

        $this->man = TouristCity::create([
            'name' => 'Man', 'slug' => 'man', 'district' => 'Montagnes', 'region_administrative' => 'Tonkpi', 'is_active' => true,
            'description' => '  Cité des 18 montagnes.  ', 'sort_order' => 2,
            'thumbnail' => '/storage/man.jpg', 'cover_image' => '/storage/man-cover.jpg', 'banners' => ['/storage/man-2.jpg', '/storage/man-cover.jpg'],
            'website' => 'www.man.ci', 'sources' => [['label' => 'Wikipédia — Man', 'url' => 'https://fr.wikipedia.org/wiki/Man'], ['label' => 'Décret', 'url' => null], ['label' => '', 'url' => 'https://x.ci']],
        ]);
        // Traduction anglaise : saisie hors du formulaire principal (pas dans $fillable).
        $this->man->forceFill(['description_en' => 'City of the 18 mountains.'])->save();
        $bassam = TouristCity::create(['name' => 'Grand-Bassam', 'slug' => 'grand-bassam', 'is_active' => true, 'is_featured' => true, 'sort_order' => 9]);
        TouristCity::create(['name' => 'Fermée', 'slug' => 'fermee', 'is_active' => false]);

        TouristSite::create([
            'city_id' => $this->man->id, 'category_id' => $this->nature->id, 'name' => 'Cascades de Man', 'slug' => 'cascades-man', 'is_active' => true,
            'is_featured' => true, 'short_description' => 'Cascades en forêt.', 'description' => '   ', 'entrance_fee' => '500 FCFA', 'phone' => '07 07 07 07 07',
            'latitude' => 7.43, 'longitude' => -7.56, 'localite' => 'Périphérie', 'point_repere' => ' Route de Danané ', 'altitude_m' => 420,
            'acces_description' => 'En voiture : 15 minutes.',
            'schedules' => [['day' => 'Lundi', 'opens' => '08:00', 'closes' => '17:00', 'closed' => false], ['day' => 'Dimanche', 'closed' => true], ['day' => 'Tous les jours', 'opens' => '08:00', 'closes' => '17:00']],
            'practical_info' => [['icon' => 'fas fa-car', 'label' => 'Parking', 'value' => 'Gratuit'], ['label' => 'Vide', 'value' => '']],
        ]);
        TouristSite::create(['city_id' => $this->man->id, 'category_id' => $this->nature->id, 'name' => 'Dent de Man', 'slug' => 'dent-de-man', 'is_active' => true]);
        TouristSite::create(['city_id' => $this->man->id, 'category_id' => $this->nature->id, 'name' => 'Site fermé', 'slug' => 'site-ferme', 'is_active' => false]);
        TouristSite::create(['city_id' => $bassam->id, 'category_id' => $this->plages->id, 'name' => 'Plage de Bassam', 'slug' => 'plage-bassam', 'is_active' => true]);

        Accommodation::create(['city_id' => $this->man->id, 'name' => 'Hôtel des Cascades', 'slug' => 'hotel-cascades', 'type' => 'hotel', 'is_active' => true, 'category_ids' => [$this->plages->id]]);
        Accommodation::create(['city_id' => $this->man->id, 'name' => 'Hôtel fermé', 'slug' => 'hotel-ferme', 'type' => 'hotel', 'is_active' => false, 'category_ids' => [$this->plages->id]]);
    }

    public function test_cities_list_featured_first_with_site_counts_and_filters(): void
    {
        $res = $this->getJson('/api/v1/tourist-cities')->assertOk()
            ->assertJsonStructure(['data' => [['id', 'slug', 'name', 'district', 'region', 'image', 'is_featured', 'sites_count', 'web_url']]]);
        $this->assertSame(['grand-bassam', 'man'], array_column($res->json('data'), 'slug'), 'mise en avant, puis ordre ; ville fermée absente');
        $this->assertSame(2, $res->json('data.1.sites_count'), 'site fermé non compté');
        $this->assertStringStartsWith('http', $res->json('data.1.image'));

        // Catégorie : villes avec un site OU un hébergement de cette catégorie (comme le site).
        $this->assertSame(['man'], array_column($this->getJson('/api/v1/tourist-cities?categorie=nature')->json('data'), 'slug'));
        $this->assertSame(['grand-bassam', 'man'], array_column($this->getJson('/api/v1/tourist-cities?categorie=plages')->json('data'), 'slug'));
        $this->getJson('/api/v1/tourist-cities?categorie=inconnue')->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame(['man'], array_column($this->getJson('/api/v1/tourist-cities?q=tonk')->json('data'), 'slug'), 'recherche dans la région');

        $this->assertSame(['nature', 'plages'], array_column($this->getJson('/api/v1/tourist-categories')->json('data'), 'slug'));
    }

    public function test_city_page_has_banners_categories_sites_and_accommodations(): void
    {
        $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/tourist-cities/man')->assertOk()
            ->assertJsonPath('data.description', 'Cité des 18 montagnes.')
            ->assertJsonPath('data.website', null)
            ->assertJsonCount(2, 'data.banners')
            ->assertJsonPath('data.sources', [['label' => 'Wikipédia — Man', 'url' => 'https://fr.wikipedia.org/wiki/Man'], ['label' => 'Décret', 'url' => null]])
            ->assertJsonPath('data.categories', [
                ['id' => $this->nature->id, 'slug' => 'nature', 'name' => 'Parcs & Espaces Naturels', 'color' => '#22C55E', 'image' => null, 'sites_count' => 2, 'accommodations_count' => 0],
                ['id' => $this->plages->id, 'slug' => 'plages', 'name' => 'Plages', 'color' => null, 'image' => null, 'sites_count' => 0, 'accommodations_count' => 1],
            ])
            ->assertJsonPath('data.sites.0.slug', 'cascades-man')
            ->assertJsonPath('data.sites.0.short_description', 'Cascades en forêt.')
            ->assertJsonCount(2, 'data.sites')
            ->assertJsonPath('data.accommodations.0.slug', 'hotel-cascades')
            ->assertJsonPath('data.accommodations_count', 1);

        $this->getJson('/api/v1/tourist-cities/man', ['Accept-Language' => 'en'])->assertJsonPath('data.description', 'City of the 18 mountains.');
        $this->getJson('/api/v1/tourist-cities/fermee')->assertNotFound();
        $this->getJson('/api/v1/tourist-cities/inconnue')->assertNotFound();
    }

    public function test_site_page_details_hours_info_and_related(): void
    {
        $res = $this->getJson('/api/v1/tourist-sites/cascades-man')->assertOk()
            ->assertJsonPath('data.description', 'Cascades en forêt.')
            ->assertJsonPath('data.entrance_fee', '500 FCFA')
            ->assertJsonPath('data.city.slug', 'man')
            ->assertJsonPath('data.phone_e164', '+2250707070707')
            ->assertJsonPath('data.whatsapp_url', 'https://wa.me/2250707070707')
            ->assertJsonPath('data.location.landmark', 'Route de Danané')
            ->assertJsonPath('data.location.altitude_m', 420)
            ->assertJsonPath('data.access', 'En voiture : 15 minutes.')
            ->assertJsonPath('data.practical_info', [['label' => 'Parking', 'value' => 'Gratuit']])
            ->assertJsonPath('data.related.0.slug', 'dent-de-man')
            ->assertJsonCount(1, 'data.related');
        $this->assertSame([1, 7, 0], array_column($res->json('data.schedules'), 'day_index'));
        $this->assertTrue($res->json('data.schedules.1.closed'));
        $this->assertSame(1, TouristSite::where('slug', 'cascades-man')->value('views_count'), 'consultation comptée comme sur le site');

        $this->getJson('/api/v1/tourist-sites/site-ferme')->assertNotFound();
        TouristCity::where('slug', 'man')->update(['is_active' => false]);
        $this->getJson('/api/v1/tourist-sites/dent-de-man')->assertNotFound();
    }
}
