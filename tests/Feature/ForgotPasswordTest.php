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
