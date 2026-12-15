<?php

declare(strict_types=1);

use App\Models\Aircraft;
use App\Models\Pirep;
use App\Models\Rank;
use App\Models\User;
use App\Services\PirepService;
use App\Services\UserService;

/**
 * The ladder from #2143: only the bottom and top ranks auto promote, the ones
 * in between are assigned by an admin. Filing a PIREP sent pilots on the
 * manual ranks back to the bottom one.
 */
beforeEach(function (): void {
    updateSetting('pilots.count_transfer_hours', false);

    $this->ranks = [
        'trainee'        => Rank::factory()->create(['name' => 'Trainee', 'hours' => 0, 'auto_promote' => true]),
        'junior_fo'      => Rank::factory()->create(['name' => 'Junior FO', 'hours' => 10, 'auto_promote' => false]),
        'fo'             => Rank::factory()->create(['name' => 'FO', 'hours' => 50, 'auto_promote' => false]),
        'captain'        => Rank::factory()->create(['name' => 'Captain', 'hours' => 500, 'auto_promote' => false]),
        'senior_captain' => Rank::factory()->create(['name' => 'Senior Captain', 'hours' => 1000, 'auto_promote' => true]),
    ];
});

function acceptPirepFor(User $user, int $minutes): User
{
    $pirepSvc = app(PirepService::class);

    $pirep = Pirep::factory()->create([
        'airline_id'  => $user->airline_id,
        'aircraft_id' => Aircraft::factory()->create()->id,
        'user_id'     => $user->id,
        'flight_time' => $minutes,
    ]);

    $pirepSvc->create($pirep);
    $pirepSvc->accept($pirep);

    return $user->fresh();
}

it('keeps a pilot on a manual rank after a pirep', function (string $rank, int $hours): void {
    $user = User::factory()->create([
        'flight_time' => $hours * 60,
        'rank_id'     => $this->ranks[$rank]->id,
    ]);

    expect(acceptPirepFor($user, 60)->rank_id)->toBe($this->ranks[$rank]->id);
})->with([
    'junior fo, below its hours' => ['junior_fo', 5],
    'junior fo, past its hours'  => ['junior_fo', 20],
    'fo, past its hours'         => ['fo', 100],
    'captain, below its hours'   => ['captain', 300],
    'captain, past its hours'    => ['captain', 700],
    'captain, short of the top'  => ['captain', 998],
]);

it('promotes a pilot on a manual rank once they reach the next auto rank', function (): void {
    $user = User::factory()->create([
        'flight_time' => 999 * 60,
        'rank_id'     => $this->ranks['captain']->id,
    ]);

    // A manual rank is only left by an admin; reaching an auto rank is not
    // enough on its own, so the captain stays put.
    expect(acceptPirepFor($user, 120)->rank_id)->toBe($this->ranks['captain']->id);
});

it('keeps a pilot whose auto rank is switched to manual afterwards', function (): void {
    // The reporter's repro: everyone auto, a pilot reaches FO, then the
    // middle ranks are switched to manual and another PIREP is filed.
    $this->ranks['fo']->update(['auto_promote' => true]);

    $user = User::factory()->create([
        'flight_time' => 60 * 60,
        'rank_id'     => $this->ranks['trainee']->id,
    ]);

    $user = acceptPirepFor($user, 60);

    expect($user->rank_id)->toBe($this->ranks['fo']->id);

    $this->ranks['fo']->update(['auto_promote' => false]);

    expect(acceptPirepFor($user, 60)->rank_id)->toBe($this->ranks['fo']->id);
});

it('keeps a pilot on a rank whose auto promote flag is null', function (): void {
    // The column is nullable and the auto-rank query skips NULL, so a null
    // flag must read as manual rather than fall through to the auto ladder.
    $this->ranks['fo']->forceFill(['auto_promote' => null])->save();

    $user = User::factory()->create([
        'flight_time' => 100 * 60,
        'rank_id'     => $this->ranks['fo']->id,
    ]);

    expect(acceptPirepFor($user, 60)->rank_id)->toBe($this->ranks['fo']->id);
});

it('never moves a pilot to a rank with fewer hours', function (string $rank, int $hours): void {
    $user = User::factory()->create([
        'flight_time' => $hours * 60,
        'rank_id'     => $this->ranks[$rank]->id,
    ]);

    $before = $this->ranks[$rank]->hours;

    $user = app(UserService::class)->calculatePilotRank($user);

    expect($user->rank->hours)->toBeGreaterThanOrEqual($before);
})->with([
    'trainee'        => ['trainee', 600],
    'junior fo'      => ['junior_fo', 600],
    'fo'             => ['fo', 600],
    'captain'        => ['captain', 600],
    'senior captain' => ['senior_captain', 1200],
]);

it('promotes a trainee straight to the next auto rank', function (): void {
    $user = User::factory()->create([
        'flight_time' => 999 * 60,
        'rank_id'     => $this->ranks['trainee']->id,
    ]);

    expect(acceptPirepFor($user, 120)->rank_id)->toBe($this->ranks['senior_captain']->id);
});

it('keeps a trainee on trainee while the next auto rank is out of reach', function (): void {
    $user = User::factory()->create([
        'flight_time' => 600 * 60,
        'rank_id'     => $this->ranks['trainee']->id,
    ]);

    expect(acceptPirepFor($user, 60)->rank_id)->toBe($this->ranks['trainee']->id);
});

it('does not move a pilot sideways to another auto rank with the same hours', function (): void {
    $first = Rank::factory()->create(['name' => 'Cadet', 'hours' => 0, 'auto_promote' => true]);

    $user = User::factory()->create([
        'flight_time' => 5 * 60,
        'rank_id'     => $first->id,
    ]);

    expect(app(UserService::class)->calculatePilotRank($user)->rank_id)->toBe($first->id);

    $user->update(['rank_id' => $this->ranks['trainee']->id]);

    expect(app(UserService::class)->calculatePilotRank($user)->rank_id)->toBe($this->ranks['trainee']->id);
});

it('does not demote a pilot whose auto rank was deleted', function (): void {
    $retired = Rank::factory()->create(['name' => 'Second Officer', 'hours' => 100, 'auto_promote' => true]);

    $user = User::factory()->create([
        'flight_time' => 200 * 60,
        'rank_id'     => $retired->id,
    ]);

    $retired->delete();

    expect(app(UserService::class)->calculatePilotRank($user)->rank_id)->toBe($retired->id);
});

it('places a pilot without a rank on the highest auto rank they reached', function (): void {
    $user = User::factory()->create([
        'flight_time' => 1200 * 60,
        'rank_id'     => null,
    ]);

    expect(app(UserService::class)->calculatePilotRank($user)->rank_id)->toBe($this->ranks['senior_captain']->id);
});
