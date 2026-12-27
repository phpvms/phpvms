<?php

declare(strict_types=1);

use App\Features\Addons\Support\OctaneReloader;
use Illuminate\Support\Facades\Artisan;

it('does not run when not under octane', function (): void {
    $ran = false;
    $reloader = new OctaneReloader(
        underOctane: fn (): bool => false,
        runner: function () use (&$ran): void {
            $ran = true;
        },
    );

    $reloader->reload();

    expect($ran)->toBeFalse();
});

it('runs the reload command when under octane', function (): void {
    $captured = null;
    $reloader = new OctaneReloader(
        underOctane: fn (): bool => true,
        runner: function (array $cmd) use (&$captured): void {
            $captured = $cmd;
        },
    );

    $reloader->reload();

    expect($captured)->toContain('octane:reload');
});

it('swallows runner failures', function (): void {
    $reloader = new OctaneReloader(
        underOctane: fn (): bool => true,
        runner: function (): void {
            throw new RuntimeException('boom');
        },
    );

    $reloader->reload();
})->throwsNoExceptions();

it('reloads a running server from the console', function (): void {
    Artisan::shouldReceive('all')->andReturn(['octane:status' => true]);
    Artisan::shouldReceive('call')->once()->with('octane:status')->andReturn(0);
    Artisan::shouldReceive('call')->once()->with('octane:reload')->andReturn(0);

    new OctaneReloader(underOctane: fn (): bool => false)->reload();
});
