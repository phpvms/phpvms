<?php

declare(strict_types=1);

use App\Models\Acars;
use App\Models\Airline;
use App\Models\Role;
use App\Models\User;

it('never repeats a value that has a unique index', function (): void {
    $emails = collect(range(1, 400))->map(fn (): string => User::factory()->make(['airline_id' => 1])->email);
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

it('generates ACARS positions the database stores without rounding', function (): void {
    // The position columns are decimal(_, 5).
    $positions = collect(range(1, 50))->flatMap(fn (): array => Acars::factory()->make()->only(['lat', 'lon']));

    expect($positions->reject(fn (float $value): bool => $value === round($value, 5)))->toBeEmpty();
});
