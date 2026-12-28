<?php

use App\Enums\AcarsType;
use App\Models\Acars;

test('a point has its fields, plain distance and fuel, and no PIREP', function (AcarsType $type, string $path): void {
    $pirep = createPirep();
    $pirep->save();
    apiAs($pirep->user);
    Acars::factory()->create(['pirep_id' => $pirep->id, 'type' => $type, 'distance' => 123.45, 'fuel' => 5432.1]);

    $point = test()->getJson('/api/pireps/'.$pirep->id.$path)->assertOk()->json('data.0');

    expect($point)->toHaveKeys(['id', 'pirep_id', 'lat', 'lon', 'altitude', 'created_at'])
        ->not->toHaveKey('pirep')
        ->and($point['distance'])->toBe(123.45)
        ->and($point['fuel'])->toBe(5432.1);
})->with([
    [AcarsType::FLIGHT_PATH, '/acars/position'],
    [AcarsType::ROUTE, '/route'],
]);
