<?php

declare(strict_types=1);

use App\Features\Themes\ThemeOptions;

it('lists the build colours in scheme-token-defaults.css exactly as airside.css declares them', function (): void {
    $dir = base_path('modules/phpvms-airside-theme/resources/css');
    preg_match('/@theme\s*\{[^}]*\}/', file_get_contents($dir.'/airside.css'), $theme);
    preg_match_all('/(--color-(?:primary|secondary|dark)-\d+): ([^;]+);/', $theme[0], $built);
    preg_match_all('#^\s*/\* (--color-[a-z]+-\d+): ([^;]+); \*/$#m', file_get_contents($dir.'/scheme-token-defaults.css'), $listed);

    expect($built[1])->toHaveCount(33)
        ->and(array_combine($listed[1], $listed[2]))->toBe(array_combine($built[1], $built[2]))
        ->and(app(ThemeOptions::class)->defaults('airside')['custom_css']['default'])
        ->toContain(trim(file_get_contents($dir.'/scheme-token-defaults.css')));
});
