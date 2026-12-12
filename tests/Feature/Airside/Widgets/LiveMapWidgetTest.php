<?php

declare(strict_types=1);

use App\Widgets\LiveMap;
use Illuminate\Support\Facades\URL;
use Modules\PhpvmsAirsideTheme\Support\LiveMapStages;

require_once __DIR__.'/../Support.php';

beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

/**
 * The island config the widget writes into its JSON script.
 *
 * @return array<string, mixed>
 */
function liveMapWidgetConfig(): array
{
    $html = new LiveMap()->run()->render();

    preg_match('#<script type="application/json">(.*?)</script>#s', $html, $match);

    return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
}

it('gives the island the zoom, stages, first poll and a subfolder-safe PIREP URL', function (): void {
    updateSetting('livemap.default_zoom', 7);
    // Pin scheme and root, so the expected URL does not depend on the environment's APP_URL.
    URL::forceScheme('https');
    URL::forceRootUrl('https://localhost/vms');

    $config = liveMapWidgetConfig();

    expect($config['zoom'])->toEqual(7)
        ->and($config['stages'])->toBe(LiveMapStages::map())
        ->and($config['flights'])->toBe([])
        ->and($config['pirepUrl'])->toBe('https://localhost/vms/pireps/__PIREP__');
});
