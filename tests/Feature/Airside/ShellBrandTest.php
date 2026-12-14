<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use App\Services\SettingService;

beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();
});

it('names the shell brand after the branding airline name', function (): void {
    app(SettingService::class)->save('general.site_name', 'Acme Virtual');

    $html = $this->actingAs($this->pilot)->get('/airside-probe/pilot')->getContent();

    expect($html)->toMatch('/class="[^"]*vms-shell-brand[^"]*"[^>]*>\s*<img[^>]*>\s*<span class="truncate">Acme Virtual<\/span>/s');
});
