<?php

declare(strict_types=1);

use App\Enums\PirepPhase;
use App\Enums\PirepState;
use App\Features\AircraftHolds\Actions\BackfillAircraftHolds;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\AircraftHolds\Support\HoldWriter;
use App\Features\Tour\Models\UserTour;
use App\Features\Tour\TourService;
use App\Jobs\RunAircraftHoldBackfill;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\User;
use App\Services\BidService;
use App\Services\SimBriefService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    tourSettingsBaseline();
    updateSetting('operations.block_aircraft', true);
    Carbon::setTestNow('2026-12-02 12:00:00');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('takes holds by priority, PIREPs first', function (): void {
    $aircraft = Aircraft::factory()->create();
    $bidder = User::factory()->create();
    $pilot = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $bidder->id, 'aircraft_id' => $aircraft->id, 'created_at' => '2026-12-01 08:00:00']);
    $pirep = Pirep::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id, 'state' => PirepState::IN_PROGRESS]);

    $result = app(BackfillAircraftHolds::class)->handle();

    expect($result)->toBe(['held' => 1, 'cleared' => 0])
        ->and($aircraft->refresh()->isHeldBy($pirep))->toBeTrue()
        ->and($aircraft->held_for_user_id)->toBe($pilot->id);

    $bid->refresh();
    expect($bid->aircraft_id)->toBeNull()
        ->and($bid->aircraft_released_at)->not->toBeNull();
});

it('skips a PIREP abandoned past the live-flight window, paused or not', function (PirepPhase $phase): void {
    updateSetting('pireps.tombstone_time', 12);
    $aircraft = Aircraft::factory()->create();
    $bidder = User::factory()->create();
    $bid = Bid::factory()->create(['user_id' => $bidder->id, 'aircraft_id' => $aircraft->id, 'created_at' => '2026-12-01 08:00:00']);
    $pirep = Pirep::factory()->create([
        'aircraft_id' => $aircraft->id,
        'state'       => PirepState::IN_PROGRESS,
        'status'      => $phase,
    ]);
    DB::table('pireps')->where('id', $pirep->id)->update(['updated_at' => '2026-11-30 12:00:00']);

    $result = app(BackfillAircraftHolds::class)->handle();

    expect($result['held'])->toBe(1)
        ->and($aircraft->refresh()->isHeldBy($bid))->toBeTrue()
        ->and($bid->refresh()->aircraft_id)->toBe($aircraft->id);
})->with([
    'flying' => [PirepPhase::ENROUTE],
    'paused' => [PirepPhase::PAUSED],
]);

it('holds for an old PIREP in progress when stale flights are never removed', function (): void {
    updateSetting('pireps.tombstone_time', 0);
    $aircraft = Aircraft::factory()->create();
    $pirep = Pirep::factory()->create(['aircraft_id' => $aircraft->id, 'state' => PirepState::IN_PROGRESS]);
    DB::table('pireps')->where('id', $pirep->id)->update(['updated_at' => '2026-11-01 12:00:00']);

    app(BackfillAircraftHolds::class)->handle();

    expect($aircraft->refresh()->isHeldBy($pirep))->toBeTrue();
});

it('takes a tour hold before bids and clears the whole losing tour', function (): void {
    $kept = Aircraft::factory()->create();
    $lost = Aircraft::factory()->create();
    $owner = User::factory()->create();
    $pilot = User::factory()->create();
    $ownerRun = UserTour::factory()->create(['user_id' => $owner->id, 'aircraft_id' => $kept->id, 'started_at' => '2026-12-02 10:00:00']);
    $loserRun = UserTour::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $kept->id, 'started_at' => '2026-12-02 11:00:00']);
    $legBid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $kept->id, 'user_tour_id' => $loserRun->id]);
    $ownBid = Bid::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $lost->id]);

    $result = app(BackfillAircraftHolds::class)->handle();

    expect($result['held'])->toBe(2)
        ->and($kept->refresh()->isHeldBy($ownerRun))->toBeTrue()
        ->and($loserRun->refresh()->aircraft_id)->toBeNull()
        ->and($legBid->refresh()->aircraft_id)->toBeNull()
        ->and($legBid->aircraft_released_at)->not->toBeNull()
        ->and($lost->refresh()->isHeldBy($ownBid))->toBeTrue();
});

it('holds bids oldest first and leaves a conflicting flight plan alone', function (): void {
    $aircraft = Aircraft::factory()->create();
    $first = User::factory()->create();
    $second = User::factory()->create();
    $third = User::factory()->create();
    $older = Bid::factory()->create(['user_id' => $first->id, 'aircraft_id' => $aircraft->id, 'created_at' => '2026-12-01 08:00:00']);
    $newer = Bid::factory()->create(['user_id' => $second->id, 'aircraft_id' => $aircraft->id, 'created_at' => '2026-12-02 08:00:00']);
    $ofp = SimBrief::factory()->create(['user_id' => $third->id, 'aircraft_id' => $aircraft->id]);

    updateSetting('operations.block_aircraft', true);
    app(BackfillAircraftHolds::class)->handle();

    expect($aircraft->refresh()->isHeldBy($older))->toBeTrue()
        ->and($newer->refresh()->aircraft_id)->toBeNull()
        ->and($newer->aircraft_released_at)->not->toBeNull()
        ->and($ofp->refresh()->aircraft_id)->toBe($aircraft->id);
});

it('holds an unused flight plan for its pilot', function (): void {
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $ofp = SimBrief::factory()->create(['user_id' => $pilot->id, 'aircraft_id' => $aircraft->id]);

    expect(app(BackfillAircraftHolds::class)->handle()['held'])->toBe(1)
        ->and($aircraft->refresh()->isHeldBy($ofp))->toBeTrue()
        ->and($aircraft->held_for_user_id)->toBe($pilot->id);
});

it('clears stale holds whose holder is gone or finished', function (): void {
    $pilot = User::factory()->create();
    $stale = [
        [Bid::class, '999999'],
        [SimBrief::class, (string) SimBrief::factory()->create(['user_id' => $pilot->id, 'pirep_id' => Pirep::factory()->create()->id])->id],
        [Pirep::class, (string) Pirep::factory()->create(['state' => PirepState::ACCEPTED])->id],
        [UserTour::class, (string) UserTour::factory()->completed()->create()->id],
        ['App\Gone\Holder', '1'],
    ];

    $aircraft = collect($stale)->map(function (array $holder) use ($pilot): Aircraft {
        $aircraft = Aircraft::factory()->create();
        DB::table('aircraft')->where('id', $aircraft->id)->update([
            'held_by_type' => $holder[0], 'held_by_id' => $holder[1], 'held_for_user_id' => $pilot->id,
        ]);

        return $aircraft;
    });
    $kept = Aircraft::factory()->create();
    DB::table('aircraft')->where('id', $kept->id)->update([
        'held_by_type' => User::class, 'held_by_id' => (string) $pilot->id, 'held_for_user_id' => $pilot->id,
    ]);

    $result = app(BackfillAircraftHolds::class)->handle();

    expect($result['cleared'])->toBe(5)
        ->and($aircraft->every(fn (Aircraft $a): bool => $a->refresh()->held_by_type === null))->toBeTrue()
        ->and($kept->refresh()->held_by_type)->toBe(User::class);
});

it('does nothing when blocking is off', function (): void {
    updateSetting('operations.block_aircraft', false);
    $aircraft = Aircraft::factory()->create();
    Bid::factory()->create(['aircraft_id' => $aircraft->id]);
    DB::table('aircraft')->where('id', $aircraft->id)->update(['held_by_type' => 'App\Gone\Holder', 'held_by_id' => '1']);

    expect(app(BackfillAircraftHolds::class)->handle())->toBe(['held' => 0, 'cleared' => 0])
        ->and($aircraft->refresh()->held_by_type)->toBe('App\Gone\Holder');
});

it('queues the backfill when an admin turns blocking on', function (): void {
    Queue::fake();
    updateSetting('operations.block_aircraft', false);

    Queue::assertNotPushed(RunAircraftHoldBackfill::class);

    updateSetting('operations.block_aircraft', true);
    Queue::assertPushed(RunAircraftHoldBackfill::class, 1);

    updateSetting('operations.block_aircraft', true);
    Queue::assertPushed(RunAircraftHoldBackfill::class, 1);
});

it('takes the holds when the queued job runs', function (): void {
    updateSetting('operations.block_aircraft', false);
    $aircraft = Aircraft::factory()->create();
    $bid = Bid::factory()->create(['aircraft_id' => $aircraft->id]);

    updateSetting('operations.block_aircraft', true);

    expect($aircraft->refresh()->isHeldBy($bid))->toBeTrue();
});

it('skips no row when it clears rows past a chunk boundary', function (): void {
    $holder = User::factory()->create();
    $aircraft = Aircraft::factory()->count(5)->create();
    $aircraft->each(fn (Aircraft $a) => DB::table('aircraft')->where('id', $a->id)->update([
        'held_by_type' => Bid::class, 'held_by_id' => '999999', 'held_for_user_id' => $holder->id,
    ]));
    $first = Aircraft::factory()->create();
    $loser = Bid::factory()->create(['user_id' => $holder->id, 'aircraft_id' => $first->id, 'created_at' => '2026-12-01 08:00:00']);
    $other = User::factory()->create();
    DB::table('aircraft')->where('id', $first->id)->update(['held_by_type' => User::class, 'held_by_id' => (string) $other->id]);

    $backfill = new BackfillAircraftHolds(
        app(HoldWriter::class),
        app(HoldAircraft::class),
        app(BidService::class),
        app(SimBriefService::class),
        app(TourService::class),
        chunkSize: 2,
    );

    expect($backfill->handle()['cleared'])->toBe(5)
        ->and(Aircraft::whereIn('id', $aircraft->modelKeys())->whereNotNull('held_by_type')->count())->toBe(0)
        ->and($loser->refresh()->aircraft_id)->toBeNull();
});

it('is safe to run twice', function (): void {
    $aircraft = Aircraft::factory()->create();
    Bid::factory()->create(['aircraft_id' => $aircraft->id]);

    expect(app(BackfillAircraftHolds::class)->handle())->toBe(['held' => 1, 'cleared' => 0])
        ->and(app(BackfillAircraftHolds::class)->handle())->toBe(['held' => 0, 'cleared' => 0])
        ->and($aircraft->refresh()->held_by_type)->toBe(Bid::class);
});
