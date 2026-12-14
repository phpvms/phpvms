<?php

declare(strict_types=1);

use App\Http\Resources\FlightResource;
use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\Subfleet;
use App\Models\User;
use Illuminate\Http\Request;
use Mockery\MockInterface;

// A page of flights repeats the same subfleets, and each repeats all of its
// aircraft. Converting every copy took most of the time of a flight search.
test('an aircraft shared by several flights is converted once', function (): void {
    /** @var Aircraft&MockInterface $aircraft */
    $aircraft = Mockery::mock(Aircraft::class)->makePartial();
    $aircraft->setRawAttributes(['id' => 1, 'icao' => 'A320', 'registration' => 'F-TEST']);
    $aircraft->shouldReceive('toArray')->once()->andReturn(['id' => 1, 'registration' => 'F-TEST']);

    $flights = Flight::factory()->count(2)->create()->each(function (Flight $flight) use ($aircraft): void {
        $subfleet = Subfleet::factory()->create()->setRelation('aircraft', collect([$aircraft]));
        $flight->setRelation('subfleets', collect([$subfleet]));
    });

    $data = FlightResource::collection($flights)->response(Request::create('/'))->getData(true)['data'];

    expect($data[0]['subfleets'][0]['aircraft'])->toHaveCount(1)
        ->and($data[0]['subfleets'][0]['aircraft'][0]['registration'])->toBe('F-TEST')
        ->and($data[1]['subfleets'][0]['aircraft'])->toBe($data[0]['subfleets'][0]['aircraft']);
});

test('each flight in a search lists the aircraft of its own subfleets', function (): void {
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.only_flights_from_current', false);

    [$shared, $other] = Subfleet::factory()->count(2)->create()->all();
    $sharedAircraft = Aircraft::factory()->count(2)->create(['subfleet_id' => $shared->id]);
    $otherAircraft = Aircraft::factory()->create(['subfleet_id' => $other->id]);

    [$first, $second] = Flight::factory()->count(2)->create()->all();
    $first->subfleets()->attach([$shared->id]);
    $second->subfleets()->attach([$shared->id, $other->id]);

    apiAs(User::factory()->create());
    $flights = collect($this->get('/api/flights/search')->assertOk()->json('data'))->keyBy('id');

    $aircraftOf = fn (Flight $flight): array => collect($flights[$flight->id]['subfleets'])->flatMap(fn (array $subfleet): array => array_column($subfleet['aircraft'], 'id'))->all();

    expect($aircraftOf($first))->toEqualCanonicalizing($sharedAircraft->modelKeys())
        ->and($aircraftOf($second))->toEqualCanonicalizing([...$sharedAircraft->modelKeys(), $otherAircraft->id])
        ->and($flights[$first->id]['subfleets'][0]['aircraft'][0])->toHaveKeys(['ident', 'dow', 'zfw', 'mtow', 'mlw', 'fuel_onboard']);
});
