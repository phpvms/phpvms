<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

/**
 * Passkeys on Fortify (VMS-143): the admin switch, the sign-in options, the management
 * routes and the account-state check after a valid passkey.
 */
function passkeyFor(User $user, string $name = 'MacBook'): Passkey
{
    /** @var Passkey */
    return $user->passkeys()->create([
        'name'          => $name,
        'credential_id' => Str::random(32),
        'credential'    => ['aaguid' => '00000000-0000-0000-0000-000000000000'],
    ]);
}

test('passkeys are off until the admin turns them on', function (): void {
    expect(setting('authentication.passkeys_enabled'))->toBeFalse();

    $this->getJson(route('passkey.login-options'))->assertNotFound();
    $this->get('/login')->assertDontSee(__('security.passkeys.sign_in'));
});

test('with passkeys on, the login page offers them and serves sign-in options', function (): void {
    updateSetting('authentication.passkeys_enabled', true);

    $this->get('/login')
        ->assertOk()
        ->assertSee(__('security.passkeys.sign_in'))
        ->assertSee('username webauthn', escape: false);

    $this->getJson(route('passkey.login-options'))
        ->assertOk()
        ->assertJsonStructure(['options' => ['challenge', 'rpId']])
        ->assertSessionHas('passkey.verification_options');
});

test('adding a passkey needs a recently confirmed password', function (): void {
    updateSetting('authentication.passkeys_enabled', true);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('passkey.registration-options'))
        ->assertStatus(423);

    $this->withSession(confirmedPasswordSession())
        ->getJson(route('passkey.registration-options'))
        ->assertOk()
        ->assertJsonPath('options.user.name', $user->email);
});

test('with passkeys off, a pilot can still remove the ones they have', function (): void {
    $user = User::factory()->create();
    $passkey = passkeyFor($user);

    $this->actingAs($user)
        ->withSession(confirmedPasswordSession())
        ->getJson(route('passkey.registration-options'))
        ->assertNotFound();

    $this->from('/profile')
        ->delete(route('passkey.destroy', $passkey))
        ->assertRedirect('/profile')
        ->assertSessionHas('status', 'passkey-deleted');

    expect($user->passkeys()->count())->toBe(0);
});

test("a pilot cannot remove someone else's passkey", function (): void {
    $passkey = passkeyFor(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->withSession(confirmedPasswordSession())
        ->delete(route('passkey.destroy', $passkey))
        ->assertForbidden();

    expect(Passkey::query()->whereKey($passkey->id)->exists())->toBeTrue();
});

test('a valid passkey of an active pilot may sign in', function (): void {
    $passkey = passkeyFor(User::factory()->create());

    expect(Passkeys::allowsLogin(Request::create('/passkeys/login', 'POST'), $passkey))->toBeTrue();
});

test('a valid passkey of a pilot who cannot sign in is refused with their state', function (UserState $state, string $message): void {
    $passkey = passkeyFor(User::factory()->create(['state' => $state]));

    expect(fn (): bool => Passkeys::allowsLogin(Request::create('/passkeys/login', 'POST'), $passkey))
        ->toThrow(ValidationException::class, __($message));
})->with([
    'pending'   => [UserState::PENDING, 'auth.pending_message'],
    'suspended' => [UserState::SUSPENDED, 'auth.suspended_message'],
]);

test('the password confirmation page offers a passkey to pilots who have one', function (): void {
    updateSetting('authentication.passkeys_enabled', true);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('password.confirm'))
        ->assertDontSee(__('security.confirm_password.with_passkey'));

    passkeyFor($user);

    $this->get(route('password.confirm'))
        ->assertSee(__('security.confirm_password.with_passkey'))
        ->assertSee(route('passkey.confirm-options'), escape: false);
});
