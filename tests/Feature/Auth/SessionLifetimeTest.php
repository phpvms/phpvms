<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    // A cache-based session driver on the array store, so no server is needed.
    config(['session.driver' => 'memcached', 'session.store' => 'array', 'session.lifetime' => 10080]);
    // The guard may already hold the array store that the test boot resolved.
    app()->forgetInstance('session.store');
    Auth::forgetGuards();

    $this->storedAfter = function (int $minutes): bool {
        $id = session()->getId();
        $this->travel($minutes)->minutes();
        $stored = session()->getHandler()->read($id) !== '';
        $this->travelBack();

        return $stored;
    };
});

test('a visitor session ends after two hours and a signed-in one keeps the full lifetime', function (): void {
    $user = User::factory()->create();

    $this->get('/login')->assertOk();
    expect(($this->storedAfter)(121))->toBeFalse();

    $this->post('/login', ['email' => $user->email, 'password' => 'secret'])->assertRedirect('/dashboard');
    expect(($this->storedAfter)(10079))->toBeTrue();

    $this->get('/dashboard')->assertOk();
    expect(($this->storedAfter)(10079))->toBeTrue();

    $this->post('/logout')->assertRedirect();
    expect(($this->storedAfter)(121))->toBeFalse();
});

test('a signed-in session keeps the full lifetime when the request never loads the user', function (): void {
    Route::middleware(StartSession::class)->get('/_no-user', fn (): string => 'ok');

    $this->withSession([Auth::guard('web')->getName() => 1])->get('/_no-user')->assertOk();

    expect(($this->storedAfter)(10079))->toBeTrue();
});
