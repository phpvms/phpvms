<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use Illuminate\Support\Str;

/**
 * The airside profile's Security card (VMS-143): locked behind a password confirmation,
 * then two-factor set-up and passkey management.
 */
beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();
});

it('shows the state and a Manage link until the password is confirmed', function (): void {
    $this->actingAs($this->pilot)
        ->get('/profile')
        ->assertOk()
        ->assertSee('id="security"', escape: false)
        ->assertSee(__('security.confirm_to_manage'))
        ->assertSee(route('frontend.profile.security'), escape: false)
        ->assertDontSee(route('two-factor.enable'), escape: false);
});

it('confirms the password, then comes back to the Security card', function (): void {
    $this->actingAs($this->pilot)
        ->get(route('frontend.profile.security'))
        ->assertRedirect(route('password.confirm'));

    $this->post(route('password.confirm.store'), ['password' => 'secret'])
        ->assertRedirect(route('frontend.profile.security'));

    $this->get(route('frontend.profile.security'))
        ->assertRedirect(route('frontend.profile.index').'#security');
});

it('offers to turn two-factor on once the password is confirmed', function (): void {
    $this->actingAs($this->pilot)
        ->withSession(confirmedPasswordSession())
        ->get('/profile')
        ->assertSee(route('two-factor.enable'), escape: false)
        ->assertDontSee(__('security.manage'));
});

it('shows the QR code and setup key while two-factor waits for its first code', function (): void {
    $this->actingAs($this->pilot)
        ->withSession(confirmedPasswordSession())
        ->post(route('two-factor.enable'));

    $setupKey = decrypt($this->pilot->fresh()->two_factor_secret);

    $this->get('/profile')
        ->assertSee('<svg', escape: false)
        ->assertSee($setupKey)
        ->assertSee(route('two-factor.confirm'), escape: false);
});

it('lists the recovery codes and the switch-off once two-factor is on', function (): void {
    enableTwoFactor($this->pilot, ['first-recovery-code', 'second-recovery-code']);

    $this->actingAs($this->pilot)
        ->withSession(confirmedPasswordSession())
        ->get('/profile')
        ->assertSee('first-recovery-code')
        ->assertSee(route('two-factor.regenerate-recovery-codes'), escape: false)
        ->assertSee(route('two-factor.disable'), escape: false);
});

it('lists passkeys and offers to add one when passkeys are on', function (): void {
    updateSetting('authentication.passkeys_enabled', true);
    $passkey = $this->pilot->passkeys()->create([
        'name'          => 'Work laptop',
        'credential_id' => Str::random(32),
        'credential'    => [],
    ]);

    $this->actingAs($this->pilot)
        ->withSession(confirmedPasswordSession())
        ->get('/profile')
        ->assertSee('Work laptop')
        ->assertSee(route('passkey.destroy', $passkey), escape: false)
        ->assertSee('data-passkey-register', escape: false)
        ->assertSee(route('passkey.registration-options'), escape: false);
});

it('hides the card when the site offers neither factor and the pilot uses none', function (): void {
    updateSetting('authentication.two_factor_enabled', false);

    $this->actingAs($this->pilot)
        ->get('/profile')
        ->assertDontSee('id="security"', escape: false);
});

it('renders the two-factor challenge and password confirmation in airside', function (): void {
    $this->get(route('two-factor.login'))->assertRedirect(route('login'));

    enableTwoFactor($this->pilot);
    $this->post('/login', ['email' => $this->pilot->email, 'password' => 'secret']);

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertSee('vms-auth-card', escape: false)
        ->assertSee(__('security.challenge.use_recovery_code'));
});
