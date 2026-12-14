<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use App\Enums\AcarsType;
use App\Models\Acars;
use App\Models\Pirep;
use App\Models\PirepEvent;
use Illuminate\Support\Carbon;
use Modules\PhpvmsAirsideTheme\Support\PirepFlight;

beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();
});

it('draws the flown route to the last position of a long flight', function (): void {
    $pirep = Pirep::factory()->create(['user_id' => $this->pilot->id]);
    $start = Carbon::parse('2026-01-01 10:00:00');

    // A straight line north, then a final leg east that only the last positions hold.
    $rows = [];
    for ($i = 0; $i < 6000; $i++) {
        $rows[] = Acars::factory()->make([
            'id'       => new Acars()->newUniqueId(),
            'pirep_id' => $pirep->id,
            'type'     => AcarsType::FLIGHT_PATH,
            'lat'      => $i < 5990 ? $i / 1000 : 5.99,
            'lon'      => $i < 5990 ? 0 : ($i - 5989) / 10,
            'sim_time' => $start->copy()->addSeconds($i),
        ])->getAttributes();
    }

    foreach (array_chunk($rows, 500) as $chunk) {
        Acars::query()->insert($chunk);
    }

    $track = PirepFlight::track($pirep->id);

    expect($track[0])->toBe(['lat' => 0.0, 'lon' => 0.0])
        ->and(end($track))->toBe(['lat' => 5.99, 'lon' => 1.0]);
});

it('keeps every key event and counts every logged event', function (): void {
    $pirep = Pirep::factory()->create(['user_id' => $this->pilot->id]);
    $start = Carbon::parse('2026-01-01 10:00:00');

    PirepEvent::factory()->count(250)->sequence(fn ($sequence): array => [
        'sim_time' => $start->copy()->addSeconds($sequence->index),
    ])->create(['pirep_id' => $pirep->id, 'category' => 'message']);
    PirepEvent::factory()->create([
        'pirep_id' => $pirep->id,
        'category' => 'milestone',
        'log'      => 'Touchdown',
        'sim_time' => $start->copy()->addHour(),
    ]);

    ['events' => $events, 'total' => $total] = PirepFlight::timeline($pirep->id);

    expect($total)->toBe(251)
        ->and(end($events)['text'])->toBe('Touchdown')
        ->and(count($events))->toBe(201);
});

it('titles the page with the flight ident', function (): void {
    $pirep = Pirep::factory()->create(['user_id' => $this->pilot->id]);

    $this->actingAs($this->pilot)->get(route('frontend.pireps.show', ['id' => $pirep->id]))
        ->assertOk()
        ->assertSee('<h1 class="sr-only">'.e($pirep->ident).'</h1>', false);
});
