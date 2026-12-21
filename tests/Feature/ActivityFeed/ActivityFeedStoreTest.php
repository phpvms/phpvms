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
use App\Filament\Resources\Awards\Pages\EditAward;
use App\Filament\Resources\Awards\RelationManagers\UsersRelationManager;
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
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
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

    foreach ([PirepPhase::BOARDING, PirepPhase::TAXI, PirepPhase::BOARDING, PirepPhase::ARRIVED] as $phase) {
        $pirep->update(['status' => $phase]);
    }

    expect(feedKeysFor($pirep))->toBe(['pirep.started', 'pirep.arrived'])
        ->and(FeedEntry::query()->with('subject')->first()->subject->is($pirep))->toBeTrue();
});

it("removes a cancelled flight's entries only while the setting is on", function (bool $remove, array $kept): void {
    updateSetting('activity_feed.remove_cancelled_pirep_entries', $remove);
    $pirep = Pirep::factory()->create(['status' => PirepPhase::SCHEDULED]);

    event(new PirepPrefiled($pirep));
    $pirep->update(['status' => PirepPhase::BOARDING]);
    $pirep->update(['status' => PirepPhase::ARRIVED]);
    event(new PirepCancelled($pirep));

    expect(feedKeysFor($pirep))->toBe($kept);
})->with([
    'on'  => [true, []],
    'off' => [false, ['pirep.prefiled', 'pirep.started', 'pirep.arrived']],
]);

it('records no state change, and removes a flight when rejected or deleted', function (string $remove): void {
    $pirep = Pirep::factory()->create(['state' => PirepState::PENDING, 'status' => PirepPhase::SCHEDULED]);
    $pirepSvc = app(PirepService::class);
    $pirep->update(['status' => PirepPhase::ARRIVED]);

    event(new PirepFiled($pirep));
    $pirepSvc->accept($pirep);
    expect(feedKeysFor($pirep))->toBe(['pirep.arrived']);

    $pirepSvc->{$remove}($pirep);
    expect(feedKeysFor($pirep))->toBe([]);
})->with(['reject', 'delete']);

it("removes a deleted pilot's entries", function (Closure $remove): void {
    $entry = FeedEntry::factory()->create();

    $remove($entry->user);

    expect(FeedEntry::query()->count())->toBe(0);
})->with([
    'soft delete'                  => [fn (User $user) => $user->delete()],
    'marked deleted, with flights' => [function (User $user): void {
        Pirep::factory()->create(['user_id' => $user->id]);
        app(UserService::class)->removeUser($user);
    }],
]);

it('records an award an admin attaches, and removes it on bulk detach', function (): void {
    $this->actingAs(createAdminUser());
    $user = User::factory()->create();
    $award = Award::factory()->create();

    Livewire::test(AwardsRelationManager::class, ['ownerRecord' => $user, 'pageClass' => EditUser::class])
        ->callAction(TestAction::make('attach')->table(), ['recordId' => $award->id])
        ->assertHasNoActionErrors();
    $userAward = UserAward::query()->where('user_id', $user->id)->sole();
    expect(feedKeysFor($userAward))->toBe(['award.earned']);

    Livewire::test(UsersRelationManager::class, ['ownerRecord' => $award, 'pageClass' => EditAward::class])
        ->selectTableRecords([$user->id])
        ->callAction(TestAction::make('detach')->table()->bulk())
        ->assertHasNoActionErrors();
    expect(feedKeysFor($userAward))->toBe([]);
});

it('reports a failed feed write without failing the action', function (): void {
    Exceptions::fake();
    $pirep = Pirep::factory()->create(['status' => PirepPhase::SCHEDULED]);
    // A thrown model event, not dropped DDL: MySQL commits on DDL, which breaks the test transaction.
    FeedEntry::creating(fn (): never => throw new RuntimeException('feed down'));

    $pirep->update(['status' => PirepPhase::BOARDING]);

    expect($pirep->refresh()->status)->toBe(PirepPhase::BOARDING);
    Exceptions::assertReported(RuntimeException::class);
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

it('backfills the last two weeks once, skipping pending pilots and rejected flights', function (): void {
    $pilot = User::factory()->create();
    $pending = User::factory()->create(['state' => UserState::PENDING]);
    $acars = ['user_id' => $pilot->id, 'state' => PirepState::ACCEPTED, 'source' => PirepSource::ACARS, 'block_off_time' => null];
    $filed = Pirep::factory()->create([...$acars, 'block_on_time' => now()->subDay()]);
    $rejected = Pirep::factory()->create([...$acars, 'state' => PirepState::REJECTED]);
    $old = Pirep::factory()->create([...$acars, 'created_at' => now()->subDays(15), 'block_on_time' => now()->subDays(15)]);
    $award = UserAward::query()->create(['user_id' => $pilot->id, 'award_id' => Award::factory()->create()->id]);
    FeedEntry::query()->delete();

    $this->artisan('phpvms:backfill-activity-feed')->assertSuccessful();
    $this->artisan('phpvms:backfill-activity-feed')->assertSuccessful();

    expect(feedKeysFor($filed))->toBe(['pirep.prefiled', 'pirep.arrived'])
        ->and(feedKeysFor($award))->toBe(['award.earned'])
        ->and(feedKeysFor($pilot))->toBe(['pilot.joined'])
        ->and(feedKeysFor($pending))->toBe([])
        ->and(feedKeysFor($rejected))->toBe([])
        ->and(feedKeysFor($old))->toBe([])
        ->and(FeedEntry::query()->where('listener', 'pirep.arrived')->sole()->created_at->isSameDay(now()->subDay()))->toBeTrue();
});
