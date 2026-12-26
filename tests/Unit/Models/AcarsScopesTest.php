<?php

declare(strict_types=1);

use App\Enums\AcarsType;
use App\Models\Acars;
use App\Models\Pirep;

/**
 * `acars`.`pirep_id` carries a foreign key on every platform that can express
 * one, so these rows need real parents rather than invented ids.
 */
beforeEach(function (): void {
    Pirep::factory()->create(['id' => 'PIREP-A']);
    Pirep::factory()->create(['id' => 'PIREP-B']);
});

test('Acars::forPirep returns only matching pirep rows', function (): void {
    Acars::factory()->create([
        'id'       => 'ACARS-1',
        'pirep_id' => 'PIREP-A',
        'type'     => AcarsType::FLIGHT_PATH,
    ]);
    Acars::factory()->create([
        'id'       => 'ACARS-2',
        'pirep_id' => 'PIREP-B',
        'type'     => AcarsType::FLIGHT_PATH,
    ]);

    $results = Acars::forPirep('PIREP-A')->pluck('id')->all();

    expect($results)->toBe(['ACARS-1']);
});

test('Acars::ofType returns only matching ACARS entry types', function (): void {
    Acars::factory()->create([
        'id'       => 'ACARS-3',
        'pirep_id' => 'PIREP-A',
        'type'     => AcarsType::LOG,
    ]);
    Acars::factory()->create([
        'id'       => 'ACARS-4',
        'pirep_id' => 'PIREP-A',
        'type'     => AcarsType::ROUTE,
    ]);

    $results = Acars::ofType(AcarsType::LOG)->pluck('id')->all();

    expect($results)->toBe(['ACARS-3']);
});

test('Acars::orderedBySimTime sorts rows in ascending sim time order', function (): void {
    Acars::factory()->create([
        'id'       => 'ACARS-5',
        'pirep_id' => 'PIREP-A',
        'type'     => AcarsType::FLIGHT_PATH,
        'sim_time' => '10:05:00',
    ]);
    Acars::factory()->create([
        'id'       => 'ACARS-6',
        'pirep_id' => 'PIREP-A',
        'type'     => AcarsType::FLIGHT_PATH,
        'sim_time' => '10:00:00',
    ]);
    Acars::factory()->create([
        'id'       => 'ACARS-7',
        'pirep_id' => 'PIREP-A',
        'type'     => AcarsType::FLIGHT_PATH,
        'sim_time' => '10:03:00',
    ]);

    $results = Acars::orderedBySimTime()->pluck('id')->all();

    expect($results)->toBe(['ACARS-6', 'ACARS-7', 'ACARS-5']);
});

test('Acars::create stores the engine averages', function (): void {
    $point = Acars::create([
        'pirep_id'       => 'PIREP-A',
        'type'           => AcarsType::FLIGHT_PATH,
        'eng_n1_avg_pct' => 84.5,
        'eng_n2_avg_pct' => 91.25,
    ]);

    $stored = $point->fresh();

    expect($stored->eng_n1_avg_pct)->toBe(84.5)
        ->and($stored->eng_n2_avg_pct)->toBe(91.25);
});
