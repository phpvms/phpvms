<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;

test('a visitor session ends after two hours and a signed-in one keeps the full lifetime', function (): void {
    // A cache-based session driver on the array store, so no server is needed.
    config(['session.driver' => 'memcached', 'session.store' => 'array', 'session.lifetime' => 10080]);
    // The guard may already hold the array store that the test boot resolved.
    app()->forgetInstance('session.store');
    Auth::forgetGuards();
    $user = User::factory()->create();

    $storedAfter = function (int $minutes): bool {
        $id = session()->getId();
        $this->travel($minutes)->minutes();
        $stored = session()->getHandler()->read($id) !== '';
        $this->travelBack();

        return $stored;
    };

    $this->get('/login')->assertOk();
    expect($storedAfter(121))->toBeFalse();

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])->assertRedirect('/dashboard');
    expect($storedAfter(10079))->toBeTrue();

    $this->get('/dashboard')->assertOk();
    expect($storedAfter(10079))->toBeTrue();

    $this->post('/logout')->assertRedirect();
    expect($storedAfter(121))->toBeFalse();
});
