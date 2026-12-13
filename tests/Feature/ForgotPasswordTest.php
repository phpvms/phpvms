<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('a known and an unknown email get the same reset link answer', function (): void {
    Notification::fake();
    $user = User::factory()->create();
    $message = 'If an account exists for that email, we sent a password reset link.';

    $this->from('/password/reset')->post(route('password.email'), ['email' => 'nobody@example.com'])
        ->assertRedirect('/password/reset')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', $message);

    $this->from('/password/reset')->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect('/password/reset')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', $message);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('a known and an unknown email get the same throttle answer', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        $this->from('/password/reset')->post(route('password.email'), ['email' => $email])
            ->assertSessionHasNoErrors();

        $this->from('/password/reset')->post(route('password.email'), ['email' => $email])
            ->assertRedirect('/password/reset')
            ->assertSessionHasErrors(['email' => 'Please wait before retrying.']);
    }
});

test('the reset form gives an unknown email the invalid token error', function (): void {
    $this->from('/password/reset/a-token')->post(route('password.update'), [
        'token'                 => 'a-token',
        'email'                 => 'nobody@example.com',
        'password'              => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ])->assertRedirect('/password/reset/a-token')
        ->assertSessionHasErrors(['email' => 'This password reset token is invalid.']);
});

test('a mixed-case email still gets the reset link', function (): void {
    Notification::fake();
    $user = User::factory()->create(['email' => 'pilot@example.com']);

    $this->post(route('password.email'), ['email' => ' Pilot@Example.COM '])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});
