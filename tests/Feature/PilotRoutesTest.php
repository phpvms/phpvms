<?php

declare(strict_types=1);

use App\Enums\PirepState;
use App\Features\Profile\Actions\PilotRouteMap;
use App\Models\Airport;
use App\Models\Pirep;
use App\Models\User;

function flown(User $user, string $from, string $to, PirepState $state = PirepState::ACCEPTED, string $when = '2026-01-01 00:00:00'): void
{
    Pirep::factory()->create([
        'user_id'        => $user->id,
        'dpt_airport_id' => $from,
        'arr_airport_id' => $to,
        'state'          => $state,
        'submitted_at'   => $when,
    ]);
}

beforeEach(function (): void {
    foreach (['KAUS' => [30.19, -97.67], 'KJFK' => [40.64, -73.78], 'EGLL' => [51.48, -0.46], 'RJAA' => [35.76, 140.39]] as $icao => [$lat, $lon]) {
        Airport::factory()->create(['id' => $icao, 'icao' => $icao, 'lat' => $lat, 'lon' => $lon]);
    }

    $this->pilot = User::factory()->create();
});

it('returns one great circle per airport pair, newest first, as public GeoJSON', function (): void {
    flown($this->pilot, 'KAUS', 'KJFK', when: '2026-01-01 00:00:00');
    flown($this->pilot, 'KJFK', 'KAUS', when: '2026-01-02 00:00:00'); // the same route, flown back
    flown($this->pilot, 'KJFK', 'EGLL', when: '2026-01-03 00:00:00');
    flown($this->pilot, 'EGLL', 'RJAA', PirepState::REJECTED);

    $response = $this->getJson('/api/pilots/'.$this->pilot->id.'/routes')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/geo+json');

    $features = collect($response->json('features'));
    $lines = $features->where('geometry.type', 'LineString')->values();

    expect($response->json('type'))->toBe('FeatureCollection')
        ->and($lines->pluck('properties')->all())->toBe([['from' => 'EGLL', 'to' => 'KJFK'], ['from' => 'KAUS', 'to' => 'KJFK']])
        ->and(count($lines[0]['geometry']['coordinates']))->toBeGreaterThan(2)
        ->and($features->where('geometry.type', 'Point')->pluck('properties.icao')->sort()->values()->all())->toBe(['EGLL', 'KAUS', 'KJFK']);
});

it('keeps only the last 50 distinct routes', function (): void {
    expect(PilotRouteMap::LIMIT)->toBe(50);

    $airports = Airport::factory()->count(11)->create()->pluck('id');
    // 55 distinct pairs among 11 airports.
    foreach ($airports as $i => $a) {
        foreach ($airports->slice($i + 1) as $b) {
            flown($this->pilot, $a, $b);
        }
    }

    $lines = collect($this->getJson('/api/pilots/'.$this->pilot->id.'/routes')->json('features'))->where('geometry.type', 'LineString');

    expect($lines)->toHaveCount(50);
});

it('answers 404 for an unknown pilot', function (): void {
    $this->getJson('/api/pilots/999999/routes')->assertNotFound();
});
