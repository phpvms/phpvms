<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Features\OAuth\Helpers\OAuthLoginFinisher;
use App\Models\ExternalAuthSession;
use App\Models\OAuthConnection;
use App\Models\User;
use App\Models\UserIdentity;
use App\Support\Branding;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Two-factor authentication on Fortify (VMS-143): the challenge after a password or a
 * social sign-in, set-up from the profile, and the admin switch.
 */
function discordSignIn(User $user): void
{
    OAuthConnection::query()->where('connection_id', 'discord')->firstOrFail()->update([
        'client_id'     => 'client-id',
        'client_secret' => 'client-secret',
        'enabled'       => true,
        'login_enabled' => true,
    ]);
    UserIdentity::query()->create([
        'user_id'          => $user->id,
        'connection_id'    => 'discord',
        'provider_user_id' => 'subject-123',
    ]);

    $providerUser = new SocialiteUser()
        ->setRaw(['sub' => 'subject-123'])
        ->map(['id' => 'subject-123', 'name' => 'OAuth User', 'email' => $user->email])
        ->setToken('access-token');
    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('user')->once()->andReturn($providerUser);
    Socialite::shouldReceive('extend')->zeroOrMoreTimes();
    Socialite::shouldReceive('driver')->with('discord')->once()->andReturn($provider);
}

/** @return array<string, mixed> */
function discordSignInSession(): array
{
    return ['oauth' => ['flows' => ['social-state' => [
        'connection_id' => 'discord',
        'intent'        => 'login',
        'invite'        => null,
        'invite_token'  => null,
        'expires_at'    => now()->addMinutes(5)->getTimestamp(),
    ]]]];
}

test('a password sign-in asks for the code before logging the pilot in', function (): void {
    $user = User::factory()->create();
    enableTwoFactor($user);

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id);

    $this->assertGuest();
    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertSee(__('security.challenge.code_help'));
});

test('a pilot who set up two-factor but never confirmed it is not challenged', function (): void {
    $user = User::factory()->create();
    enableTwoFactor($user);
    $user->forceFill(['two_factor_confirmed_at' => null])->save();

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('the code from the authenticator app finishes the sign-in', function (): void {
    $user = User::factory()->create(['lastlogin_at' => null]);
    $secret = enableTwoFactor($user);

    $this->post('/login', ['email' => $user->email, 'password' => 'secret']);

    $this->post(route('two-factor.login.store'), ['code' => twoFactorCode($secret)])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->lastlogin_at)->not->toBeNull();
});

test('a recovery code signs the pilot in once', function (): void {
    $user = User::factory()->create();
    enableTwoFactor($user, ['recovery-code-one', 'recovery-code-two']);

    $this->post('/login', ['email' => $user->email, 'password' => 'secret']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-one'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->recoveryCodes())
        ->not->toContain('recovery-code-one')
        ->toContain('recovery-code-two');
});

test('a wrong code keeps the pilot on the challenge', function (): void {
    $user = User::factory()->create();
    enableTwoFactor($user);

    $this->post('/login', ['email' => $user->email, 'password' => 'secret']);
    $this->post(route('two-factor.login.store'), ['code' => '000000'])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('a suspended pilot gets their state page, not the challenge', function (): void {
    $user = User::factory()->create(['state' => UserState::SUSPENDED]);
    enableTwoFactor($user);

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
        ->assertOk()
        ->assertSee(__('auth.suspended_message'))
        ->assertSessionMissing('login.id');
});

test('the challenge page sends a visitor without a pending sign-in to the login', function (): void {
    $this->get(route('two-factor.login'))->assertRedirect(route('login'));
});

test('a social sign-in goes through the challenge too', function (): void {
    $user = User::factory()->create();
    $secret = enableTwoFactor($user);
    discordSignIn($user);

    $this->withSession(discordSignInSession())
        ->get(route('oauth.callback', ['provider' => 'discord', 'state' => 'social-state']))
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id)
        ->assertSessionHas('login.remember', true);

    $this->assertGuest();

    $this->post(route('two-factor.login.store'), ['code' => twoFactorCode($secret)])
        ->assertRedirect(route('frontend.dashboard.index'));

    $this->assertAuthenticatedAs($user);
});

test('a deferred OIDC sign-in records its session once the challenge is passed', function (): void {
    $user = User::factory()->create();
    $connection = OAuthConnection::query()->create([
        'connection_id' => 'crew-sso',
        'display_name'  => 'Crew SSO',
        'provider'      => 'openidconnect',
        'client_id'     => 'client-id',
        'client_secret' => 'client-secret',
        'enabled'       => true,
        'login_enabled' => true,
    ]);
    $finisher = app(OAuthLoginFinisher::class);
    $session = app('session.store');

    $finisher->defer($user, $session, $connection, 'subject-123', 'oidc-session');
    $finisher->finishDeferred(User::factory()->create(), $session);

    expect(ExternalAuthSession::query()->count())->toBe(0)
        ->and($session->has('login.oauth'))->toBeFalse();

    $finisher->defer($user, $session, $connection, 'subject-123', 'oidc-session');
    $finisher->finishDeferred($user, $session);

    expect(ExternalAuthSession::query()->sole())
        ->user_id->toBe($user->id)
        ->connection_id->toBe('crew-sso')
        ->provider_user_id->toBe('subject-123')
        ->oidc_sid->toBe('oidc-session')
        ->session_id->toBe($session->getId());
});

test('a pilot sets up two-factor from their profile after confirming their password', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('two-factor.enable'))
        ->assertRedirect(route('password.confirm'));

    $this->withSession(confirmedPasswordSession())
        ->post(route('two-factor.enable'))
        ->assertSessionHas('status', 'two-factor-authentication-enabled');

    $user->refresh();
    expect($user->two_factor_secret)->not->toBeNull()
        ->and($user->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $secret = decrypt($user->two_factor_secret);

    $this->post(route('two-factor.confirm'), ['code' => twoFactorCode($secret)])
        ->assertSessionHas('status', 'two-factor-authentication-confirmed');

    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

test('the password confirmation page is themed and accepts the password', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee(__('security.confirm_password.title'));

    $this->post(route('password.confirm.store'), ['password' => 'secret'])
        ->assertRedirect()
        ->assertSessionHas('auth.password_confirmed_at');
});

test('with two-factor switched off, nobody can set it up but enrolled pilots keep it', function (): void {
    updateSetting('authentication.two_factor_enabled', false);
    $enrolled = User::factory()->create();
    $secret = enableTwoFactor($enrolled);

    $this->actingAs(User::factory()->create())
        ->withSession(confirmedPasswordSession())
        ->post(route('two-factor.enable'))
        ->assertNotFound();

    auth()->logout();

    $this->post('/login', ['email' => $enrolled->email, 'password' => 'secret'])
        ->assertRedirect(route('two-factor.login'));
    $this->post(route('two-factor.login.store'), ['code' => twoFactorCode($secret)])
        ->assertRedirect('/dashboard');

    $this->withSession(confirmedPasswordSession())
        ->delete(route('two-factor.disable'))
        ->assertSessionHas('status', 'two-factor-authentication-disabled');

    expect($enrolled->fresh()->two_factor_secret)->toBeNull();
});

test('the authenticator app lists the account under the airline name', function (): void {
    $user = User::factory()->create(['email' => 'pilot@phpvms.net']);
    enableTwoFactor($user);

    expect(rawurldecode($user->twoFactorQrCodeUrl()))
        ->toStartWith('otpauth://totp/'.app(Branding::class)->name().':pilot@phpvms.net')
        ->toContain('issuer='.app(Branding::class)->name());
});
