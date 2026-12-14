<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use App\Services\SettingService;

beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

it('names the branding airline in the registration terms', function (): void {
    app(SettingService::class)->save('general.site_name', 'Acme Virtual');

    $html = $this->get('/register')->assertOk()->getContent();

    expect($html)->toContain('Acme Virtual offers this Web site')
        ->not->toContain(config('app.name').' offers this Web site');
});
