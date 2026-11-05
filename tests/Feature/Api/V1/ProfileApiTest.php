<?php

namespace Tests\Feature\Api\V1;

use App\Models\AccountSecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** API mobile — profil du membre : identité et mot de passe, mêmes règles que « Mon profil » du site. */
class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Koné', 'email' => 'awa@exemple.ci', 'phone' => null, 'locale' => 'fr', 'password_hash' => 'Ancien-mot-2026']);
    }

    private function events(): array
    {
        return AccountSecurityEvent::where('user_id', $this->user->id)->pluck('event_type')->sort()->values()->all();
    }

    public function test_member_updates_identity_with_the_site_rules_and_security_log(): void
    {
        $this->putJson('/api/v1/auth/me', [])->assertUnauthorized();
        Sanctum::actingAs($this->user);

        $res = $this->putJson('/api/v1/auth/me', ['first_name' => 'Awa', 'last_name' => 'Kouassi', 'email' => 'Awa.K@Exemple.CI', 'phone' => '0708091011', 'locale' => 'en'], self::FR)->assertOk();
        $this->assertSame(['Kouassi', 'awa.k@exemple.ci', '0708091011', 'en', 'Profil mis à jour avec succès.'], [
            $res->json('data.last_name'), $res->json('data.email'), $res->json('data.phone'), $res->json('data.locale'), $res->json('message'),
        ], 'e-mail en minuscules, comme sur le site');
        $this->assertSame([AccountSecurityEvent::TYPE_EMAIL_CHANGED, AccountSecurityEvent::TYPE_PHONE_CHANGED], $this->events(), 'changements sensibles journalisés');

        $this->putJson('/api/v1/auth/me', ['first_name' => 'Awa', 'last_name' => 'Kouassi', 'email' => 'awa.k@exemple.ci', 'phone' => '0708091011'])->assertOk()
            ->assertJsonPath('data.locale', 'en', 'langue absente : inchangée');
        $this->assertCount(2, $this->events(), 'rien de nouveau à journaliser');
    }

    public function test_identity_is_validated_and_email_must_stay_unique(): void
    {
        User::factory()->create(['email' => 'pris@exemple.ci']);
        Sanctum::actingAs($this->user);
        $this->putJson('/api/v1/auth/me', ['first_name' => '', 'last_name' => 'K', 'email' => 'pris@exemple.ci', 'phone' => str_repeat('1', 21)], self::FR)
            ->assertUnprocessable()->assertJsonValidationErrors(['first_name', 'email', 'phone']);
        $this->assertSame('awa@exemple.ci', $this->user->fresh()->email);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        Sanctum::actingAs($this->user);
        $this->putJson('/api/v1/auth/password', ['current_password' => 'faux', 'new_password' => 'Nouveau-mot-2026', 'new_password_confirmation' => 'Nouveau-mot-2026'], self::FR)
            ->assertUnprocessable()->assertJsonPath('errors.current_password.0', 'Mot de passe actuel incorrect.');
        $this->putJson('/api/v1/auth/password', ['current_password' => 'Ancien-mot-2026', 'new_password' => 'court', 'new_password_confirmation' => 'autre'], self::FR)
            ->assertUnprocessable()->assertJsonValidationErrors('new_password');
        $this->putJson('/api/v1/auth/password', [], self::FR)->assertUnprocessable()->assertJsonValidationErrors(['current_password', 'new_password']);

        $this->putJson('/api/v1/auth/password', ['current_password' => 'Ancien-mot-2026', 'new_password' => 'Nouveau-mot-2026', 'new_password_confirmation' => 'Nouveau-mot-2026'], self::FR)
            ->assertOk()->assertJsonPath('message', 'Mot de passe modifié.');
        $this->assertTrue(Hash::check('Nouveau-mot-2026', $this->user->fresh()->password_hash));
        $this->assertSame([AccountSecurityEvent::TYPE_PASSWORD_CHANGED], $this->events());
        $this->putJson('/api/v1/auth/password', [], ['Accept-Language' => 'en'])->assertUnprocessable();
    }

    public function test_site_profile_page_still_updates_identity_and_password(): void
    {
        $this->actingAs($this->user)->put(route('visitor.profile.update'), [
            'first_name' => 'Awa', 'last_name' => 'Koné', 'email' => 'awa@exemple.ci', 'phone' => '', 'locale' => 'fr',
            'current_password' => 'faux', 'new_password' => 'Nouveau-mot-2026', 'new_password_confirmation' => 'Nouveau-mot-2026',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($this->user)->put(route('visitor.profile.update'), [
            'first_name' => 'Awa', 'last_name' => 'Traoré', 'email' => 'awa@exemple.ci', 'phone' => '', 'locale' => 'fr',
            'current_password' => 'Ancien-mot-2026', 'new_password' => 'Nouveau-mot-2026', 'new_password_confirmation' => 'Nouveau-mot-2026',
        ])->assertSessionHasNoErrors();
        $fresh = $this->user->fresh();
        $this->assertSame('Traoré', $fresh->last_name);
        $this->assertTrue(Hash::check('Nouveau-mot-2026', $fresh->password_hash));
    }
}
