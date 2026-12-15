<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Sign-in with a password, served by Fortify (VMS-143): email or pilot ID, the account
 * state pages, the last-login stamp and sign-out.
 */
test('a pilot signs in with their email address', function (): void {
    $user = User::factory()->create();

    $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'secret'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('a pilot signs in with their pilot ID', function (): void {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->ident, 'password' => 'secret'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('a wrong password or unknown pilot ID fails on the login field', function (string $login): void {
    User::factory()->create(['email' => 'pilot@phpvms.net']);

    $this->from('/login')
        ->post('/login', ['email' => $login, 'password' => 'wrong'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
})->with(['pilot@phpvms.net', 'XXX9999']);

test('a pilot who cannot sign in sees their account state page and stays signed out', function (UserState $state, string $text): void {
    $user = User::factory()->create(['state' => $state]);

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
        ->assertOk()
        ->assertSee(__($text));

    $this->assertGuest();
})->with([
    'pending'   => [UserState::PENDING, 'auth.pending_message'],
    'rejected'  => [UserState::REJECTED, 'auth.denied_message'],
    'suspended' => [UserState::SUSPENDED, 'auth.suspended_message'],
]);

test('a deleted pilot fails like wrong credentials', function (): void {
    $user = User::factory()->create(['state' => UserState::DELETED]);

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a pilot on leave can sign in', function (): void {
    $user = User::factory()->create(['state' => UserState::ON_LEAVE]);

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('signing in returns to the page the pilot was sent away from', function (): void {
    $user = User::factory()->create();

    $this->get('/profile')->assertRedirect('/login');

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
        ->assertRedirect('/profile');
});

test('every sign-in stamps the last login time and, when recorded, the IP address', function (bool $recordIp): void {
    updateSetting('general.record_user_ip', $recordIp);
    $user = User::factory()->create(['last_ip' => null, 'lastlogin_at' => null]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->post('/login', ['email' => $user->email, 'password' => 'secret']);

    $user->refresh();
    expect($user->lastlogin_at)->not->toBeNull()
        ->and($user->last_ip)->toBe($recordIp ? '203.0.113.7' : null);
})->with([true, false]);

test('the login attempts are throttled', function (): void {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])
        ->assertTooManyRequests();
});

test('the theme links sign out with a GET', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/logout')
        ->assertRedirect('/');

    expect(Auth::check())->toBeFalse();
});

test('the login page is served to guests only', function (): void {
    $this->get('/login')->assertOk();

    $this->actingAs(User::factory()->create())
        ->get('/login')
        ->assertRedirect();
});

test('the login page shows the message left by the previous step, such as a password reset', function (): void {
    $this->withSession(['status' => 'Your password has been reset.'])
        ->get('/login')
        ->assertOk()
        ->assertSee('Your password has been reset.');
});

test('password and passkey sign-ins land on the configured login redirect', function (): void {
    expect(config('fortify.home'))->toBe(config('phpvms.login_redirect'))
        ->and(config('passkeys.redirect'))->toBe(config('phpvms.login_redirect'));
});
