<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use App\Features\Themes\ThemeFields;

beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

it('shows Powered by phpvms in the footers by default', function (string $url): void {
    $this->get($url)->assertOk()->assertSee('Powered by');
})->with(['auth layout' => '/login', 'landing layout' => '/']);

it('hides Powered by phpvms when the hide branding option is on', function (string $url): void {
    app(ThemeFields::class)->set('airside', 'hide_branding', true);

    $this->get($url)->assertOk()->assertDontSee('Powered by');
})->with(['auth layout' => '/login', 'landing layout' => '/']);
