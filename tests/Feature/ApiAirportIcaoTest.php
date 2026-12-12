<?php

declare(strict_types=1);

use App\Models\Airline;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\User;

// Airports added from the catalog keep the catalog id, which is not the ICAO.
// vmsACARS reads `*_airport_id` as an ICAO and posts the ICAO back.
beforeEach(function (): void {
    $this->dpt = Airport::factory()->create(['id' => 'okXYmcTgaLmK', 'icao' => 'VHHH']);
    $this->arr = Airport::factory()->create(['id' => 'qwERtyUIopAS', 'icao' => 'WSSS']);
    $this->alt = Airport::factory()->create(['id' => 'zxCVbnMLkjHG', 'icao' => 'WMKK']);

    $subfleet = Subfleet::factory()->hasAircraft(1)->create();
    $rank = Rank::factory()->hasAttached($subfleet)->create();
    $this->user = User::factory()->create(['rank_id' => $rank->id, 'curr_airport_id' => $this->dpt->id]);
    $this->aircraft = $subfleet->aircraft->first();
    $this->airline = Airline::factory()->create();

    apiAs($this->user);
});

it('gives the flight airports as ICAOs', function (): void {
    $flight = Flight::factory()->create([
        'airline_id'     => $this->airline->id,
        'dpt_airport_id' => $this->dpt->id,
        'arr_airport_id' => $this->arr->id,
        'alt_airport_id' => $this->alt->id,
    ]);

    $this->get('/api/flights/'.$flight->id)
        ->assertOk()
        ->assertJsonPath('data.dpt_airport_id', 'VHHH')
        ->assertJsonPath('data.arr_airport_id', 'WSSS')
        ->assertJsonPath('data.alt_airport_id', 'WMKK');
});

it('finds an airport by its ICAO', function (): void {
    $this->get('/api/airports/VHHH')
        ->assertOk()
        ->assertJsonPath('data.id', 'okXYmcTgaLmK')
        ->assertJsonPath('data.icao', 'VHHH');
});

it('files a PIREP that names its airports by ICAO and returns ICAOs', function (): void {
    $prefile = $this->post('/api/pireps/prefile', [
        'airline_id'     => $this->airline->id,
        'aircraft_id'    => $this->aircraft->id,
        'dpt_airport_id' => 'VHHH',
        'arr_airport_id' => 'WSSS',
        'alt_airport_id' => 'WMKK',
        'flight_number'  => '6000',
        'source_name'    => 'ApiAirportIcaoTest',
    ])->assertOk()
        ->assertJsonPath('data.dpt_airport_id', 'VHHH')
        ->assertJsonPath('data.arr_airport_id', 'WSSS');

    $id = $prefile->json('data.id');

    $this->post('/api/pireps/'.$id.'/update', [
        'dpt_airport_id' => 'VHHH',
        'arr_airport_id' => 'WSSS',
        'alt_airport_id' => 'WMKK',
    ])->assertOk();

    $this->post('/api/pireps/'.$id.'/file', [
        'dpt_airport_id' => 'VHHH',
        'arr_airport_id' => 'WSSS',
        'flight_time'    => 130,
        'fuel_used'      => 8000,
        'distance'       => 400,
    ])->assertOk()
        ->assertJsonPath('data.dpt_airport_id', 'VHHH')
        ->assertJsonPath('data.arr_airport_id', 'WSSS');

    $pirep = Pirep::find($id);
    expect([$pirep->dpt_airport_id, $pirep->arr_airport_id, $pirep->alt_airport_id])
        ->toBe(['okXYmcTgaLmK', 'qwERtyUIopAS', 'zxCVbnMLkjHG']);
});

it('searches flights by the airport ICAOs it returns', function (): void {
    $flight = Flight::factory()->create([
        'airline_id'     => $this->airline->id,
        'dpt_airport_id' => $this->dpt->id,
        'arr_airport_id' => $this->arr->id,
    ]);

    foreach ([
        'dpt_airport_id=VHHH',
        'arr_airport_id=WSSS',
        'dep_icao=vhhh',
        'dpt_airport_id=okXYmcTgaLmK',
        'search=dpt_airport_id:VHHH',
    ] as $query) {
        $this->get('/api/flights/search?'.$query)
            ->assertOk()
            ->assertJsonPath('data.*.id', [$flight->id]);
    }
});

it('measures the distance between airports named by ICAO', function (): void {
    $this->dpt->update(['lat' => 22.3089, 'lon' => 113.9146]);
    $this->arr->update(['lat' => 1.3502, 'lon' => 103.9944]);

    $this->get('/api/airports/VHHH/distance/WSSS')
        ->assertOk()
        ->assertJsonPath('data.distance.nmi', fn ($nmi): bool => $nmi > 1350 && $nmi < 1420);
});
