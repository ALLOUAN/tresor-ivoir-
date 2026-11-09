<?php

namespace Tests\Feature\Api\V1;

use App\Mail\ContactFormMail;
use App\Models\ContactMessage;
use App\Models\InformationPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** API mobile — centre d'information et formulaire de contact. */
class InformationApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    /** Ligne n° 1 posée à la main : singleton() cherche cet identifiant, que l'auto-incrément dépasse entre deux tests. */
    private function contactEmail(?string $email): void
    {
        DB::table('site_contact_settings')->updateOrInsert(['id' => 1], ['email_primary' => $email, 'contact_form_email' => null]);
    }

    private function body(array $over = []): array
    {
        return $over + ['name' => 'Awa', 'email' => 'awa@exemple.ci', 'subject' => 'Question', 'message' => 'Bonjour'];
    }

    public function test_pages_are_listed_and_localized(): void
    {
        InformationPage::query()->delete();
        InformationPage::create(['slug' => 'legal-notice', 'title_fr' => 'Mentions légales', 'title_en' => 'Legal notice', 'body_fr' => '<p>Éditeur</p>', 'body_en' => '<p>Publisher</p>', 'sort_order' => 2]);
        InformationPage::create(['slug' => 'about', 'title_fr' => 'À propos', 'body_fr' => '<p>Mission</p>', 'sort_order' => 1]);

        $this->assertSame(['about', 'legal-notice'], array_column($this->getJson('/api/v1/information-pages', self::FR)->assertOk()->json('data'), 'slug'));
        $this->getJson('/api/v1/information-pages/legal-notice', ['Accept-Language' => 'en'])->assertOk()
            ->assertJsonPath('data.title', 'Legal notice')->assertJsonPath('data.html', '<p>Publisher</p>')->assertJsonPath('data.faq', []);
        $this->getJson('/api/v1/information-pages/inconnue')->assertNotFound();
    }

    public function test_faq_questions_are_split_and_links_made_absolute(): void
    {
        InformationPage::query()->delete();
        InformationPage::create(['slug' => 'faq', 'title_fr' => 'FAQ', 'sort_order' => 1, 'body_fr' => '<section><h2>Questions</h2><details><summary>Comment s&rsquo;<b>inscrire</b> ?</summary><p>Voir <a href="/inscription">ici</a>.</p></details><details class="x"><summary>Payer ?</summary><p>En ligne.</p></details></section>']);

        $res = $this->getJson('/api/v1/information-pages/faq', self::FR)->assertOk()
            ->assertJsonCount(2, 'data.faq')
            ->assertJsonPath('data.faq.1.question', 'Payer ?')
            ->assertJsonPath('data.faq.1.answer_html', '<p>En ligne.</p>');
        $this->assertSame('Comment s’inscrire ?', $res->json('data.faq.0.question'));
        $this->assertStringContainsString('href="'.url('/').'/inscription"', $res->json('data.faq.0.answer_html'));
        $this->assertStringNotContainsString('<details', $res->json('data.html'));
        $this->assertStringContainsString('Questions', $res->json('data.html'));
    }

    public function test_contact_saves_and_mails_the_team_with_the_site_rules(): void
    {
        Mail::fake();
        $this->contactEmail('equipe@exemple.ci');

        $this->postJson('/api/v1/contact', $this->body(), self::FR)->assertCreated()->assertJsonPath('message', 'Votre message a bien été envoyé. Nous vous répondrons dès que possible.');
        $this->assertSame('Question', ContactMessage::firstOrFail()->subject);
        Mail::assertSent(ContactFormMail::class, fn ($m) => $m->hasTo('equipe@exemple.ci'));

        $this->postJson('/api/v1/contact', $this->body(['email' => 'pas-un-mail']))->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/contact', $this->body(['message' => '']))->assertUnprocessable()->assertJsonValidationErrors('message');
    }

    public function test_contact_not_configured_or_mail_failure(): void
    {
        Mail::fake();
        $this->contactEmail(null);
        $this->postJson('/api/v1/contact', $this->body(), self::FR)->assertStatus(503);
        $this->assertSame(0, ContactMessage::count());

        $this->contactEmail('equipe@exemple.ci');
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp'));
        $this->postJson('/api/v1/contact', $this->body(), self::FR)->assertCreated()->assertJsonPath('message', 'Votre message a bien été enregistré : notre équipe vous répondra dès que possible.');
        $this->assertSame(1, ContactMessage::count());
    }
}
