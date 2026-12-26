<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\RedirectResponse;

require_once __DIR__.'/../Support.php';

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();
});

it('toasts a controller flash once after the redirect', function (): void {
    $this->actingAs($this->pilot)->get('/pireps/nope')->assertRedirect(route('frontend.pireps.index'));

    $this->get('/airside-probe/pilot')->assertSee("toast').error('Pirep not found')", false);

    // ShellData is scoped: a real request gets a new one, this test app does not.
    app()->forgetScopedInstances();
    $this->get('/airside-probe/pilot')->assertDontSee('Pirep not found');
});

it('toasts every level of one request, escaped', function (): void {
    Route::middleware(['web', 'auth'])->get('/airside-probe/flash', function (): RedirectResponse {
        flash()->success('Saved');
        flash()->error('<b>Broken</b>');
        flash()->warning('Careful');
        flash()->info('Heads up');

        return redirect('/airside-probe/pilot');
    });

    $this->actingAs($this->pilot)->followingRedirects()->get('/airside-probe/flash')
        ->assertSee("toast').success('Saved')", false)
        ->assertSee("toast').warning('Careful')", false)
        ->assertSee("toast').info('Heads up')", false)
        ->assertSee("toast').error(", false)
        ->assertDontSee('<b>Broken</b>', false);
});

it('keeps a flash when Inertia reloads the page for a new asset version', function (): void {
    Route::middleware(['web', HandleInertiaRequests::class])->get('/airside-probe/inertia', fn (): Response => Inertia::render('Probe'));
    flash()->success('Saved');

    $this->get('/airside-probe/inertia', ['X-Inertia' => 'true', 'X-Inertia-Version' => 'stale'])->assertStatus(409);

    expect(collect(session('flash_notification'))->pluck('message')->all())->toBe(['Saved']);
});
