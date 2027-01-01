<?php

declare(strict_types=1);

use App\Models\Acars;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\PirepEvent;
use App\Models\PirepPosition;
use App\Models\Role;
use App\Models\User;

it('never repeats a value that has a unique index', function (): void {
    $emails = collect(range(1, 400))->map(fn (): string => User::factory()->make(['airline_id' => 1, 'rank_id' => 1])->email);
    $roles = collect(range(1, 3000))->map(fn (): string => Role::factory()->make()->name);

    expect($emails->duplicates())->toBeEmpty()
        ->and($roles->duplicates())->toBeEmpty();
});

it('never generates an airline code a test could hardcode', function (): void {
    // Tests write all-letter codes ('ABC', 'VMS'), so a generated one has a digit.
    $codes = collect(range(1, 200))->map(fn (): string => Airline::factory()->make()->icao);

    expect($codes->reject(fn (string $code): bool => preg_match('/^[A-Z]{2}\d$/', $code) === 1))->toBeEmpty()
        ->and($codes->duplicates())->toBeEmpty();
});

it('generates positions the database stores without rounding', function (string $model, array $attributes = []): void {
    // The position columns are decimal(_, 5).
    $positions = collect(range(1, 50))->flatMap(function () use ($model, $attributes): array {
        $position = $model::factory()->raw($attributes);

        return [$position['lat'], $position['lon']];
    });

    expect($positions)->toHaveCount(100)
        ->and($positions->reject(fn (float $value): bool => $value === round($value, 5)))->toBeEmpty();
})->with([
    [Acars::class],
    [Airport::class],
    [PirepEvent::class],
    // Ids given, or the factory creates a PIREP for every position
    [PirepPosition::class, ['pirep_id' => 'x', 'user_id' => 1]],
]);
