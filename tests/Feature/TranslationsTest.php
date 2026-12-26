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

test('translations only use placeholders the English text has', function (string $locale): void {
    $unknown = [];

    foreach (glob(lang_path('en/*.php')) as $file) {
        $group = basename($file, '.php');
        $english = Arr::dot(Lang::get($group, [], 'en'));

        foreach (Arr::dot((array) Lang::get($group, [], $locale)) as $key => $text) {
            preg_match_all('/:[a-z_]+/i', is_string($text) && isset($english[$key]) ? $text : '', $matches);

            foreach ($matches[0] as $placeholder) {
                if (!str_contains(strtolower($english[$key]), strtolower($placeholder))) {
                    $unknown[] = "{$group}.{$key}: {$placeholder}";
                }
            }
        }
    }

    expect($unknown)->toBe([]);
})->with(['de', 'es-es', 'fr', 'it', 'jp', 'pt-br', 'tr']);
