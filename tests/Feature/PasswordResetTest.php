<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

use function Pest\Laravel\assertDatabaseHas;

test('the password broker stores reset tokens in the migrated table', function (): void {
    Notification::fake();

    $user = User::factory()->create();

    $status = Password::broker()->sendResetLink(['email' => $user->email]);

    expect($status)->toBe(Password::RESET_LINK_SENT);
    assertDatabaseHas(config('auth.passwords.users.table'), ['email' => $user->email]);
    Notification::assertSentTo($user, ResetPassword::class);
});

test('a password reset sends the pilot to sign in instead of signing them in', function (): void {
    $user = User::factory()->create();
    enableTwoFactor($user);
    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token'                 => $token,
        'email'                 => $user->email,
        'password'              => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ])->assertRedirect('/login')
        ->assertSessionHas('status');

    $this->assertGuest();
    expect(Hash::check('a-new-password', $user->fresh()->password))->toBeTrue();

    $this->post('/login', ['email' => $user->email, 'password' => 'a-new-password'])
        ->assertRedirect(route('two-factor.login'));
});
