<?php

declare(strict_types=1);

use App\Models\User;

/**
 * The seven theme's Security section on the profile edit page and its auth pages (VMS-143).
 */
beforeEach(function (): void {
    updateSetting('general.theme', 'seven');
    $this->withoutVite();
});

it('shows the Security section on the profile edit page', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('frontend.profile.edit', $user->id))
        ->assertOk()
        ->assertSee('id="security"', escape: false)
        ->assertSee(route('frontend.profile.security'), escape: false);

    $this->withSession(confirmedPasswordSession())
        ->get(route('frontend.profile.edit', $user->id))
        ->assertSee(route('two-factor.enable'), escape: false);
});

it('comes back to the edit page after the password confirmation', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(confirmedPasswordSession())
        ->get(route('frontend.profile.security'))
        ->assertRedirect(route('frontend.profile.edit', $user->id).'#security');
});

it('renders the two-factor challenge, password confirmation and passkey button', function (): void {
    updateSetting('authentication.passkeys_enabled', true);

    $this->get('/login')
        ->assertOk()
        ->assertSee('data-passkey-login', escape: false);

    $user = User::factory()->create();
    enableTwoFactor($user);
    $this->post('/login', ['email' => $user->email, 'password' => 'secret']);

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertSee('name="recovery_code"', escape: false);

    $this->actingAs($user)
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee(route('password.confirm.store'), escape: false);
});
