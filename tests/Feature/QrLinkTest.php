<?php

namespace Tests\Feature;

use App\Models\CulturalDomain;
use App\Models\CulturalElement;
use App\Models\QrLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** QR codes imprimés : création par l'administration, lien court du site, lecture par l'application. */
class QrLinkTest extends TestCase
{
    use RefreshDatabase;

    private CulturalElement $balafon;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $domain = CulturalDomain::create(['name' => 'Musique', 'slug' => 'musique', 'is_active' => true]);
        $this->balafon = CulturalElement::create(['domain_id' => $domain->id, 'name' => 'Balafon sénoufo', 'slug' => 'balafon-senoufo', 'is_active' => true]);
        CulturalElement::create(['domain_id' => $domain->id, 'name' => 'Balafon brouillon', 'slug' => 'brouillon', 'is_active' => false]);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_creates_a_printable_qr_code_for_a_published_content(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/qr-codes')->assertForbidden();

        $this->actingAs($this->admin);
        $this->getJson('/admin/qr-codes/contenus?type=cultural_element&q=bala')->assertOk()
            ->assertExactJson(['data' => [['id' => $this->balafon->id, 'sector' => null, 'name' => 'Balafon sénoufo']]]);
        $this->get('/admin/qr-codes/creer')->assertOk()->assertSee('Élément culturel');

        $res = $this->post('/admin/qr-codes', ['target_type' => 'cultural_element', 'target_id' => $this->balafon->id, 'label' => 'Balafon — écoutez son histoire']);
        $qr = QrLink::sole();
        $res->assertRedirect(route('admin.qr-codes.show', $qr));
        $this->assertMatchesRegularExpression('/^[2-9A-HJ-NP-Z]{8}$/', $qr->code);

        $this->get(route('admin.qr-codes.show', $qr))->assertOk()->assertSee($qr->code)->assertSee('Balafon — écoutez son histoire')->assertSee('data:image/png;base64,', false);
        $png = $this->get(route('admin.qr-codes.png', $qr))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $png->getContent());
        $this->get('/admin/qr-codes')->assertOk()->assertSee('Balafon — écoutez son histoire');

        $this->post('/admin/qr-codes', ['target_type' => 'cultural_element', 'target_id' => CulturalElement::where('slug', 'brouillon')->value('id'), 'label' => 'X'])
            ->assertSessionHasErrors('target_id');
        $this->post('/admin/qr-codes', ['target_type' => 'page', 'target_path' => 'https://ailleurs.test/cultures?x=1', 'label' => 'Cultures'])->assertRedirect();
        $this->assertSame('/cultures', QrLink::where('label', 'Cultures')->value('target_path'), 'adresse complète ramenée au chemin du site');
        $this->post('/admin/qr-codes', ['target_type' => 'cultural_element', 'label' => 'Sans contenu'])->assertSessionHasErrors('target_id');
    }

    public function test_short_link_and_app_lookup_count_scans_and_respect_status(): void
    {
        $qr = QrLink::create(['code' => 'ABCD2345', 'label' => 'Balafon', 'target_type' => 'cultural_element', 'target_id' => $this->balafon->id]);

        $this->get('/q/ABCD2345')->assertRedirect(route('cultural.element', 'balafon-senoufo'));
        $this->getJson('/api/v1/qr/abcd2345')->assertOk()->assertExactJson(['data' => [
            'code' => 'ABCD2345', 'label' => 'Balafon', 'type' => 'cultural_element', 'title' => 'Balafon sénoufo',
            'path' => '/elements-culturels/balafon-senoufo', 'web_url' => route('cultural.element', 'balafon-senoufo'),
        ]]);
        $qr->refresh();
        $this->assertSame([1, 1], [$qr->scans_web, $qr->scans_app]);
        $this->assertNotNull($qr->last_scanned_at);

        $this->getJson('/api/v1/qr/ZZZZ9999')->assertNotFound();
        $this->get('/q/ZZZZ9999')->assertRedirect(route('home'));

        $this->actingAs($this->admin)->patch(route('admin.qr-codes.toggle', $qr))->assertRedirect();
        $this->getJson('/api/v1/qr/ABCD2345')->assertNotFound();
        $this->actingAs($this->admin)->patch(route('admin.qr-codes.toggle', $qr));
        $this->getJson('/api/v1/qr/ABCD2345')->assertOk();

        $this->balafon->update(['is_active' => false]);
        $this->getJson('/api/v1/qr/ABCD2345')->assertNotFound(); // contenu retiré : l'application affiche son propre message

        $this->actingAs($this->admin)->delete(route('admin.qr-codes.destroy', $qr))->assertRedirect(route('admin.qr-codes.index'));
        $this->assertSame(0, QrLink::count());
    }
}
