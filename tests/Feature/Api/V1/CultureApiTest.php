<?php

namespace Tests\Feature\Api\V1;

use App\Models\CulturalDomain;
use App\Models\CulturalElement;
use App\Models\CulturalPeople;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — cultures : mêmes règles que les pages /cultures du site. */
class CultureApiTest extends TestCase
{
    use RefreshDatabase;

    private CulturalPeople $baoule;

    private CulturalPeople $dan;

    protected function setUp(): void
    {
        parent::setUp();
        $masques = CulturalDomain::create(['name' => 'Masques', 'slug' => 'masques', 'is_active' => true, 'sort_order' => 1, 'color' => '#F43F5E']);
        $rituels = CulturalDomain::create(['name' => 'Masques rituels', 'slug' => 'masques-rituels', 'parent_id' => $masques->id, 'is_active' => true]);
        $cuisine = CulturalDomain::create(['name' => 'Cuisine', 'slug' => 'cuisine', 'is_active' => true, 'sort_order' => 2]);
        CulturalDomain::create(['name' => 'Caché', 'slug' => 'cache', 'is_active' => false]);

        $this->baoule = CulturalPeople::create([
            'name' => 'Baoulé', 'slug' => 'baoule', 'zone_geographique' => 'Centre', 'famille_linguistique' => 'Kwa (Akan)',
            'langue_principale' => 'Baoulé', 'population_estimee' => 3200000, 'capitale_culturelle' => 'Bouaké', 'is_active' => true, 'sort_order' => 1,
            'description' => ' Peuple akan du centre. ', 'histoire' => 'Migration menée par la reine Abla Pokou.',
            'symboles' => [['label' => 'Grand groupe', 'valeur' => 'Kwa (Akan)'], ['label' => 'Vide', 'valeur' => '']],
            'thumbnail' => '/storage/baoule.jpg', 'cover_images' => ['/storage/b1.jpg', '/storage/b2.jpg', '/storage/b1.jpg'],
            'sources' => [['label' => 'Wikipédia — Baoulés', 'url' => 'https://fr.wikipedia.org/wiki/Baoulés']],
        ]);
        $this->baoule->forceFill(['description_en' => 'Akan people of the centre.'])->save();
        $this->dan = CulturalPeople::create(['name' => 'Dan', 'slug' => 'dan', 'zone_geographique' => 'Ouest', 'is_active' => true, 'is_featured' => true, 'sort_order' => 5]);
        CulturalPeople::create(['name' => 'Sénoufo', 'slug' => 'senoufo', 'zone_geographique' => 'Nord', 'is_active' => true, 'sort_order' => 3]);
        CulturalPeople::create(['name' => 'Caché', 'slug' => 'cache', 'zone_geographique' => 'Sud', 'is_active' => false]);

        $el = fn (string $name, CulturalDomain $d, array $roles, array $over = []) => CulturalElement::create($over + [
            'domain_id' => $d->id, 'name' => $name, 'slug' => str($name)->slug(), 'is_active' => true, 'people_roles' => $roles,
            'short_description' => '<p>Un <b>trésor</b></p>',
        ]);
        $el('Masque Goli', $rituels, [['people_id' => $this->baoule->id, 'role' => "peuple d'origine"]], ['is_featured' => true]);
        $el('Masque Gu', $masques, [['people_id' => $this->dan->id, 'role' => 'peuple d\'origine']]);
        $el('Kedjenou', $cuisine, [['people_id' => $this->baoule->id, 'role' => 'pratique adoptée'], ['people_id' => $this->dan->id]]);
        $el('Brouillon', $cuisine, [['people_id' => $this->baoule->id]], ['is_active' => false]);
    }

    public function test_peoples_featured_first_with_zone_key_and_filters(): void
    {
        $res = $this->getJson('/api/v1/cultural-peoples')->assertOk()
            ->assertJsonStructure(['data' => [['id', 'slug', 'name', 'zone', 'zone_key', 'language_family', 'language', 'population', 'cultural_capital', 'image', 'is_featured', 'web_url']]]);
        $this->assertSame(['dan', 'baoule', 'senoufo'], array_column($res->json('data'), 'slug'), 'mis en avant, puis ordre ; peuple caché absent');
        $this->assertSame(['west', 'centre', 'north'], array_column($res->json('data'), 'zone_key'));
        $this->assertSame(3200000, $res->json('data.1.population'));

        // Domaine : peuples cités par un élément actif du domaine ou de ses sous-domaines.
        $this->assertSame(['dan', 'baoule'], array_column($this->getJson('/api/v1/cultural-peoples?domaine=masques')->json('data'), 'slug'));
        $this->assertSame(['dan', 'baoule'], array_column($this->getJson('/api/v1/cultural-peoples?domaine=cuisine')->json('data'), 'slug'));
        $this->assertSame(['dan'], array_column($this->getJson('/api/v1/cultural-peoples?domaine=masques&zone=Ouest')->json('data'), 'slug'));
        $this->getJson('/api/v1/cultural-peoples?domaine=inconnu')->assertOk()->assertJsonCount(0, 'data');

        $this->assertSame(['masques', 'cuisine'], array_column($this->getJson('/api/v1/cultural-domains')->json('data'), 'slug'), 'racines actives');
    }

    public function test_people_page_with_facts_banners_elements_roles_and_others(): void
    {
        $this->getJson('/api/v1/cultural-peoples/baoule', ['Accept-Language' => 'fr'])->assertOk()
            ->assertJsonPath('data.description', 'Peuple akan du centre.')
            ->assertJsonPath('data.history', 'Migration menée par la reine Abla Pokou.')
            ->assertJsonPath('data.facts', [['label' => 'Grand groupe', 'value' => 'Kwa (Akan)']])
            ->assertJsonCount(2, 'data.banners')
            ->assertJsonPath('data.sources.0.url', 'https://fr.wikipedia.org/wiki/Baoul%C3%A9s')
            ->assertJsonPath('data.elements.0.slug', 'masque-goli')
            ->assertJsonPath('data.elements.0.role', "peuple d'origine")
            ->assertJsonPath('data.elements.0.short_description', 'Un trésor')
            ->assertJsonPath('data.elements.0.domain.slug', 'masques-rituels')
            ->assertJsonPath('data.elements.1.role', 'pratique adoptée')
            ->assertJsonCount(2, 'data.elements')
            ->assertJsonPath('data.domains.0.elements_count', 1)
            ->assertJsonCount(2, 'data.others');

        $this->getJson('/api/v1/cultural-peoples/baoule', ['Accept-Language' => 'en'])->assertJsonPath('data.description', 'Akan people of the centre.');
        $this->getJson('/api/v1/cultural-peoples/dan')->assertJsonPath('data.elements.1.role', null)->assertJsonPath('data.banners', []);
        $this->getJson('/api/v1/cultural-peoples/cache')->assertNotFound();
    }

    public function test_elements_list_by_domain_and_search_paginated(): void
    {
        $this->getJson('/api/v1/cultural-elements')->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.slug', 'masque-goli')
            ->assertJsonPath('data.0.short_description', 'Un trésor');
        $this->assertSame(['masque-goli', 'masque-gu'], array_column($this->getJson('/api/v1/cultural-elements?domaine=masques')->json('data'), 'slug'), 'sous-domaines compris');
        $this->assertSame(['kedjenou'], array_column($this->getJson('/api/v1/cultural-elements?q=kedj')->json('data'), 'slug'));
        $this->getJson('/api/v1/cultural-elements?domaine=inconnu')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/cultural-elements?per_page=1')->assertJsonPath('meta.last_page', 3);
        $this->getJson('/api/v1/cultural-elements?per_page=99')->assertStatus(422);
    }

    public function test_element_page_with_safeguard_periods_media_peoples_cities_and_related(): void
    {
        $man = \App\Models\TouristCity::create(['name' => 'Man', 'slug' => 'man', 'is_active' => true]);
        $closed = \App\Models\TouristCity::create(['name' => 'Fermée', 'slug' => 'fermee', 'is_active' => false]);
        $goli = CulturalElement::where('slug', 'masque-goli')->first();
        $goli->update([
            'description' => '<p>Masque <b>sacré</b> baoulé.</p>', 'origine_historique' => 'Venu des Wan.', 'niveau_risque' => 'vulnerable',
            'unesco_status' => ' ', 'meilleure_periode' => ['Décembre', 'Pâques', ''], 'city_ids' => [$man->id, $closed->id],
            'practical_info' => [['label' => 'Occasions', 'value' => 'Funérailles'], ['label' => 'Vide', 'value' => '']],
            'sources' => [['label' => 'Musée', 'url' => 'https://musee.ci']],
        ]);
        \App\Models\CulturalElementMedia::create(['element_id' => $goli->id, 'type' => 'photo', 'url' => '/storage/goli.jpg', 'caption' => 'Goli', 'sort_order' => 1]);
        \App\Models\CulturalElementMedia::create(['element_id' => $goli->id, 'type' => 'audio', 'url' => '/storage/goli.mp3', 'caption' => 'Chant du Goli', 'duree_secondes' => 80]);

        $this->getJson('/api/v1/cultural-elements/masque-goli', ['Accept-Language' => 'fr'])->assertOk()
            ->assertJsonPath('data.description', 'Masque sacré baoulé.')
            ->assertJsonPath('data.origin', 'Venu des Wan.')
            ->assertJsonPath('data.risk', 'vulnerable')
            ->assertJsonPath('data.unesco_status', null)
            ->assertJsonPath('data.best_periods', [['label' => 'Décembre', 'month' => 12], ['label' => 'Pâques', 'month' => null]])
            ->assertJsonPath('data.practical_info', [['label' => 'Occasions', 'value' => 'Funérailles']])
            ->assertJsonPath('data.photos.0.caption', 'Goli')
            ->assertJsonPath('data.audio_guides.0.title', 'Chant du Goli')
            ->assertJsonPath('data.audio_guides.0.duration', 80)
            ->assertJsonPath('data.audio_guides.0.element.path', '/elements-culturels/masque-goli')
            ->assertJsonPath('data.peoples.0.slug', 'baoule')
            ->assertJsonPath('data.peoples.0.role', "peuple d'origine")
            ->assertJsonPath('data.cities.0.slug', 'man')
            ->assertJsonCount(1, 'data.cities')
            ->assertJsonPath('data.sources.0.url', 'https://musee.ci')
            ->assertJsonCount(0, 'data.related', 'seul élément du sous-domaine');
        $this->assertSame(1, CulturalElement::where('slug', 'masque-goli')->value('views_count'));

        // Éléments d'une ville touristique (filtre de sa page) ; ville fermée ou inconnue : aucun.
        $this->assertSame(['masque-goli'], array_column($this->getJson('/api/v1/cultural-elements?ville=man')->json('data'), 'slug'));
        $this->getJson('/api/v1/cultural-elements?ville=fermee')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/cultural-elements?ville=inconnue')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/cultural-elements/brouillon')->assertNotFound();
        $this->getJson('/api/v1/audio-guides')->assertOk()->assertJsonPath('data.0.title', 'Chant du Goli');
    }
}
