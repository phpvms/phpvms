<?php

declare(strict_types=1);

use App\Enums\PirepPhase;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Enums\UserState;
use App\Events\PirepCancelled;
use App\Events\PirepFiled;
use App\Events\PirepPrefiled;
use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\Tour\Models\UserTour;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\RelationManagers\AwardsRelationManager;
use App\Models\Airport;
use App\Models\Award;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\User;
use App\Models\UserAward;
use App\Services\BidService;
use App\Services\PirepService;
use App\Services\UserService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

/**
 * @return list<string> the listener keys recorded for a subject, in insert order
 */
function feedKeysFor(Model $subject): array
{
    return FeedEntry::forSubject($subject)
        ->orderBy('id')
        ->pluck('listener')
        ->all();
}

it('records boarding and landing once each, however often the phase repeats', function (): void {
    $pirep = Pirep::factory()->create(['status' => PirepPhase::SCHEDULED]);

    foreach ([PirepPhase::BOARDING, PirepPhase::TAXI, PirepPhase::BOARDING, PirepPhase::LANDED] as $phase) {
        $pirep->update(['status' => $phase]);
    }

    expect(feedKeysFor($pirep))->toBe(['pirep.started', 'pirep.landed'])
        ->and(FeedEntry::query()->with('subject')->first()->subject->is($pirep))->toBeTrue();
});

it("removes a cancelled flight's entries only while the setting is on", function (bool $remove, array $kept): void {
    updateSetting('activity_feed.remove_cancelled_pirep_entries', $remove);
    $pirep = Pirep::factory()->create(['status' => PirepPhase::SCHEDULED]);

    event(new PirepPrefiled($pirep));
    $pirep->update(['status' => PirepPhase::BOARDING]);
    $pirep->update(['status' => PirepPhase::LANDED]);
    event(new PirepCancelled($pirep));

    expect(feedKeysFor($pirep))->toBe($kept);
})->with([
    'on'  => [true, []],
    'off' => [false, ['pirep.prefiled', 'pirep.started', 'pirep.landed']],
]);

it('records a flight only once accepted, and removes it when rejected or deleted', function (string $remove): void {
    $pirep = Pirep::factory()->create(['state' => PirepState::PENDING]);
    $pirepSvc = app(PirepService::class);

    event(new PirepFiled($pirep));
    expect(feedKeysFor($pirep))->toBe([]);

    $pirepSvc->accept($pirep);
    expect(feedKeysFor($pirep))->toBe(['pirep.accepted']);

    $pirepSvc->{$remove}($pirep);
    expect(feedKeysFor($pirep))->toBe([]);
})->with(['reject', 'delete']);

it("removes a deleted pilot's entries", function (): void {
    $entry = FeedEntry::factory()->create();

    $entry->user->delete();

    expect(FeedEntry::query()->count())->toBe(0);
});

it("removes an award's entry when an admin removes the award", function (): void {
    $this->actingAs(createAdminUser());
    $user = User::factory()->create();
    $award = Award::factory()->create();
    $userAward = UserAward::query()->create(['user_id' => $user->id, 'award_id' => $award->id]);
    expect(feedKeysFor($userAward))->toBe(['award.earned']);

    Livewire::test(AwardsRelationManager::class, ['ownerRecord' => $user, 'pageClass' => EditUser::class])
        ->callAction(TestAction::make('detach')->table($award))
        ->assertHasNoActionErrors();

    expect(feedKeysFor($userAward))->toBe([]);
});

it('reports a failed feed write without failing the action', function (): void {
    Exceptions::fake();
    $pirep = Pirep::factory()->create(['state' => PirepState::PENDING]);
    Schema::drop('activity_feed');

    app(PirepService::class)->accept($pirep);

    expect($pirep->refresh()->state)->toBe(PirepState::ACCEPTED);
    Exceptions::assertReported(QueryException::class);
});

it('records a new bid with a snapshot, and not a repeat of the same bid', function (): void {
    updateSetting('bids.allow_multiple_bids', true);
    updateSetting('bids.disable_flight_on_bid', false);
    updateSetting('operations.block_aircraft', false);

    $subfleet = Subfleet::factory()->hasAircraft(1)->create();
    $user = User::factory()->create(['rank_id' => Rank::factory()->hasAttached($subfleet)->create()->id]);
    $flight = Flight::factory()->hasAttached($subfleet)->create(['airline_id' => $user->airline_id]);
    $aircraft = $subfleet->aircraft->first();

    app(BidService::class)->addBid($flight, $user, $aircraft);
    app(BidService::class)->addBid($flight, $user, $aircraft);

    $entries = FeedEntry::query()->where('listener', 'bid.placed')->get();
    expect($entries)->toHaveCount(1)
        ->and($entries[0]->user_id)->toBe($user->id)
        ->and($entries[0]->data)->toMatchArray([
            'flight_id'    => $flight->id,
            'registration' => $aircraft->registration,
        ]);
});

it('records a pilot as joined once, when an admin accepts them', function (UserState $from): void {
    $this->actingAs(createAdminUser());
    $user = User::factory()->create([
        'state'           => $from,
        'home_airport_id' => Airport::factory()->create()->id,
    ]);

    $save = fn (UserState $state) => Livewire::test(EditUser::class, ['record' => $user->id])
        ->fillForm(['state' => $state->value])
        ->call('save')
        ->assertHasNoFormErrors();

    $save($from);
    expect(feedKeysFor($user))->toBe([]);

    $save(UserState::ACTIVE);
    $save(UserState::ON_LEAVE);
    $save(UserState::ACTIVE);
    expect(feedKeysFor($user))->toBe(['pilot.joined']);
})->with([UserState::PENDING, UserState::REJECTED]);

it('records a pilot as joined at registration only when auto-accept is on', function (bool $autoAccept, array $keys): void {
    updateSetting('pilots.auto_accept', $autoAccept);
    $attrs = User::factory()->make()->makeVisible(['api_key', 'name', 'email'])->toArray();
    $attrs['password'] = Hash::make('secret');

    $user = app(UserService::class)->createUser($attrs);

    expect(feedKeysFor($user))->toBe($keys);
})->with([
    'auto-accept' => [true, ['pilot.joined']],
    'pending'     => [false, []],
]);

it('records a tour as started and then finished', function (): void {
    tourSettingsBaseline();
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft] = makeTour(2);
    app(BidService::class)->addBid($flights[0], $user, $aircraft);
    $tour = UserTour::query()->where('user_id', $user->id)->sole();

    expect(feedKeysFor($tour))->toBe(['tour.started']);

    fileTourLeg($user, $flights[0], $aircraft);
    fileTourLeg($user, $flights[1], $aircraft);

    expect(feedKeysFor($tour))->toBe(['tour.started', 'tour.completed']);
});

it('backfills the last two weeks once, skipping pending pilots and flights not accepted', function (): void {
    $pilot = User::factory()->create();
    $pending = User::factory()->create(['state' => UserState::PENDING]);
    $filed = Pirep::factory()->create(['user_id' => $pilot->id, 'state' => PirepState::ACCEPTED, 'source' => PirepSource::MANUAL, 'submitted_at' => now()->subDay()]);
    $draft = Pirep::factory()->create(['user_id' => $pilot->id, 'state' => PirepState::PENDING]);
    $old = Pirep::factory()->create(['user_id' => $pilot->id, 'state' => PirepState::ACCEPTED, 'source' => PirepSource::MANUAL, 'submitted_at' => now()->subDays(15)]);
    $award = UserAward::query()->create(['user_id' => $pilot->id, 'award_id' => Award::factory()->create()->id]);
    FeedEntry::query()->delete();

    $this->artisan('phpvms:backfill-activity-feed')->assertSuccessful();
    $this->artisan('phpvms:backfill-activity-feed')->assertSuccessful();

    expect(feedKeysFor($filed))->toBe(['pirep.accepted'])
        ->and(feedKeysFor($award))->toBe(['award.earned'])
        ->and(feedKeysFor($pilot))->toBe(['pilot.joined'])
        ->and(feedKeysFor($pending))->toBe([])
        ->and(feedKeysFor($draft))->toBe([])
        ->and(feedKeysFor($old))->toBe([])
        ->and(FeedEntry::query()->where('listener', 'pirep.accepted')->sole()->created_at->isSameDay(now()->subDay()))->toBeTrue();
});
