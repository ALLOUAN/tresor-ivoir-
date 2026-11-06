<?php

namespace Tests\Feature\Api\V1;

use App\Models\CulturalDomain;
use App\Models\CulturalElement;
use App\Models\CulturalElementMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — audioguides : enregistrements audio des éléments culturels. */
class AudioGuideApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_audio_tracks_of_active_elements_featured_first(): void
    {
        $domain = CulturalDomain::create(['name' => 'Musique', 'slug' => 'musique', 'is_active' => true]);
        $el = fn (string $name, array $over = []) => CulturalElement::create($over + [
            'domain_id' => $domain->id, 'name' => $name, 'slug' => str($name)->slug(), 'is_active' => true,
            'short_description' => '<p>Le <b>balafon</b> sénoufo</p>', 'cover_image' => '/storage/'.str($name)->slug().'.jpg',
        ]);
        $balafon = $el('Balafon');
        $zaouli = $el('Zaouli', ['is_featured' => true]);
        $hidden = $el('Brouillon', ['is_active' => false]);
        $gone = $el('Supprimé');
        $gone->delete();

        CulturalElementMedia::create(['element_id' => $balafon->id, 'type' => 'audio', 'url' => '/storage/balafon-2.mp3', 'caption' => 'Rythme du soir', 'duree_secondes' => 95, 'sort_order' => 2]);
        CulturalElementMedia::create(['element_id' => $balafon->id, 'type' => 'audio', 'url' => '/storage/balafon-1.mp3', 'sort_order' => 1]);
        CulturalElementMedia::create(['element_id' => $balafon->id, 'type' => 'photo', 'url' => '/storage/balafon.jpg']);
        CulturalElementMedia::create(['element_id' => $zaouli->id, 'type' => 'audio', 'url' => 'https://cdn.test/zaouli.mp3', 'thumbnail_url' => 'https://cdn.test/zaouli-vignette.jpg']);
        CulturalElementMedia::create(['element_id' => $hidden->id, 'type' => 'audio', 'url' => '/storage/x.mp3']);
        CulturalElementMedia::create(['element_id' => $gone->id, 'type' => 'audio', 'url' => '/storage/y.mp3']);

        $res = $this->getJson('/api/v1/audio-guides')->assertOk();
        $this->assertSame(['Zaouli', 'Balafon', 'Rythme du soir'], array_column($res->json('data'), 'title'), 'mis en avant d\'abord ; titre : légende, sinon l\'élément');
        $this->assertSame(3, $res->json('meta.total'));

        $first = $res->json('data.1');
        $this->assertSame([url('/storage/balafon-1.mp3'), null, 'Musique', 'Le balafon sénoufo', url('/storage/balafon.jpg'), '/elements-culturels/balafon'],
            [$first['audio_url'], $first['duration'], $first['element']['domain'], $first['element']['summary'], $first['element']['image'], $first['element']['path']]);
        $this->assertSame(95, $res->json('data.2.duration'));
        $this->assertSame('https://cdn.test/zaouli-vignette.jpg', $res->json('data.0.element.image'), 'vignette propre à l\'enregistrement');

        $this->assertSame(['Zaouli'], array_column($this->getJson('/api/v1/audio-guides?per_page=1')->json('data'), 'title'));
        $this->getJson('/api/v1/audio-guides?per_page=99')->assertUnprocessable();
    }
}
