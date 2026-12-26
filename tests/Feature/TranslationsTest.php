<?php

declare(strict_types=1);

use App\Enums\AircraftState;
use App\Filament\Imports\AirportImporter;
use App\Models\Pirep;
use App\Models\User;
use App\Notifications\Messages\PirepFiled;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\Finder\Finder;

test('labels follow the locale of the request', function (): void {
    Lang::addLines([
        'aircraft.state.parked'                      => 'Au sol',
        'filament.import_columns.icao'               => 'Code OACI',
        'notifications.mail.pirep_submitted.subject' => 'Nouveau PIREP',
    ], 'fr');

    app()->setLocale('en');
    $subject = static fn (): mixed => new PirepFiled(new Pirep())->toMail(new User())->subject;
    $column = collect(AirportImporter::getColumns())->first(fn ($column): bool => $column->getName() === 'icao');

    expect(AircraftState::PARKED->getLabel())->toBe('On Ground')
        ->and($column->getLabel())->toBe('Icao')
        ->and($subject())->toBe('New PIREP Submitted');

    app()->setLocale('fr');

    expect(AircraftState::PARKED->getLabel())->toBe('Au sol')
        ->and($column->getLabel())->toBe('Code OACI')
        ->and($subject())->toBe('Nouveau PIREP');
});

test('regional language codes get plurals, package texts and dates', function (string $locale, string $pilots, string $signOut, string $month): void {
    app()->setLocale($locale);

    expect(trans_choice('common.pilot', 2))->toBe($pilots)
        ->and(__('filament-panels::layout.actions.logout.label'))->toBe($signOut)
        ->and(Date::parse('2026-01-15')->translatedFormat('F'))->toBe($month);
})->with([
    'Spanish'    => ['es-es', 'Pilotos', 'Salir', 'enero'],
    'Portuguese' => ['pt-br', 'Pilotos', 'Sair', 'janeiro'],
    'Japanese'   => ['jp', 'パイロット', 'ログアウト', '1月'],
]);

test('every translation key used in the code exists in English', function (): void {
    $files = Finder::create()->files()->name('*.php')->exclude(['node_modules', 'vendor'])
        ->in([app_path(), resource_path('views'), base_path('modules')]);

    $missing = [];
    foreach ($files as $file) {
        preg_match_all(
            '/(?:\b__|\btrans_choice|\btrans|@lang)\(\s*\'([a-z0-9_-]+(?:\.[a-z0-9_-]+)+)\'\s*[,)]/i',
            $file->getContents(),
            $matches,
        );

        foreach ($matches[1] as $key) {
            if (!Lang::has($key, 'en', false)) {
                $missing[$key] = $file->getRelativePathname();
            }
        }
    }

    expect($missing)->toBe([]);
});

test('translations keep the placeholders of the English text', function (string $locale): void {
    $placeholders = static function (string $text): array {
        preg_match_all('/:[a-z_]+/i', $text, $matches);

        return array_map(strtolower(...), $matches[0]);
    };
    // `:countm` is `:count` with a unit after it, so one may be the start of the other.
    $hasMatch = static fn (string $placeholder, array $others): bool => array_any(
        $others,
        static fn (string $other): bool => str_starts_with($placeholder, $other) || str_starts_with($other, $placeholder),
    );

    $mismatches = [];
    $files = [
        ...glob(lang_path('en/*.php')),
        ...glob(base_path('modules/phpvms-*/lang/en/*.php')),
        ...glob(base_path('modules/phpvms-*/resources/lang/en/*.php')),
    ];

    foreach ($files as $file) {
        $translated = str_replace('/lang/en/', "/lang/{$locale}/", $file);
        $texts = is_file($translated) ? Arr::dot(require $translated) : [];

        foreach (Arr::dot(require $file) as $key => $english) {
            if (!is_string($english) || !is_string($texts[$key] ?? null)) {
                continue;
            }

            $expected = $placeholders($english);
            $actual = $placeholders($texts[$key]);

            if (!array_all($expected, static fn (string $name): bool => $hasMatch($name, $actual))
                || !array_all($actual, static fn (string $name): bool => $hasMatch($name, $expected))) {
                $mismatches[] = basename($file, '.php').'.'.$key;
            }
        }
    }

    expect($mismatches)->toBe([]);
})->with(['de', 'es-es', 'fr', 'it', 'jp', 'pt-br', 'tr']);

test('the mail footer names the button it is about', function (): void {
    $this->view('layouts.seven.notifications.email', [
        'actionText' => 'View PIREP',
        'actionUrl'  => 'https://example.com',
        'level'      => 'info',
        'introLines' => [],
        'outroLines' => [],
    ])->assertSee('trouble clicking the "View PIREP" button');
});
