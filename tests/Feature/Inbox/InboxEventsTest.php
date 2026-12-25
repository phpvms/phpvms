<?php

declare(strict_types=1);

use App\Cron\Hourly\RemoveExpiredBids;
use App\Enums\AwardTrigger;
use App\Enums\BundleType;
use App\Enums\PirepPhase;
use App\Enums\PirepState;
use App\Events\CronHourly;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Inbox\Inbox;
use App\Features\Inbox\Livewire\InboxPage;
use App\Features\Inbox\Notifications\AwardEarned;
use App\Features\Inbox\Notifications\BidExpired;
use App\Features\Inbox\Notifications\BidFlightDeleted;
use App\Features\Inbox\Notifications\RankChanged;
use App\Features\Inbox\Notifications\TourCompleted as TourCompletedItem;
use App\Features\Inbox\Notifications\TourExpired;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Events\TourCompleted;
use App\Features\Tour\Models\UserTour;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Award;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\User;
use App\Models\UserAward;
use App\Services\Awards\Constraints\Operators\TourOperator;
use App\Services\BidService;
use App\Services\FlightService;
use App\Services\ImportService;
use App\Services\LegacyImporter\FinalizeImporter;
use App\Services\PirepService;
use App\Services\UserService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function (): void {
    tourSettingsBaseline();
    $this->seed(RolesPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
    Filament::setServingStatus();
});

/** @return list<string> */
function itemsFor(User $pilot): array
{
    return Inbox::query($pilot)->pluck('type')->sort()->values()->all();
}

function openItem(User $pilot): string
{
    $item = Inbox::query($pilot)->sole();
    $location = test()->actingAs($pilot)->get(route('frontend.inbox.open', $item->id))->headers->get('location');

    expect($item->refresh()->read_at)->not->toBeNull();

    return (string) $location;
}

function bidOn(Flight $flight): User
{
    $pilot = User::factory()->create(['airline_id' => $flight->airline_id]);
    app(PlaceBid::class)->handle($flight, $pilot);

    return $pilot;
}

it('tells the pilot of an award, with its name escaped, and opens the profile', function (): void {
    $pilot = User::factory()->create();
    $award = Award::factory()->create(['name' => '<b>Century</b> Club']);

    UserAward::create(['user_id' => $pilot->id, 'award_id' => $award->id]);

    expect(itemsFor($pilot))->toBe([AwardEarned::class]);
    $this->actingAs($pilot);
    Livewire::test(InboxPage::class)->assertSee($award->name)->assertDontSee('<b>Century</b>', false);
    expect(openItem($pilot))->toBe(route('frontend.profile.index'));
});

it('tells the pilot of a rank change once, and only when the rank really changes', function (): void {
    $cadet = Rank::factory()->create(['name' => 'Cadet', 'hours' => 0, 'auto_promote' => true]);
    $captain = Rank::factory()->create(['name' => 'Captain', 'hours' => 10, 'auto_promote' => true]);
    $users = app(UserService::class);

    // A first rank is not news, and neither is a recalculation that moves nobody
    $pilot = User::factory()->create(['rank_id' => null, 'flight_time' => 0, 'transfer_time' => 0, 'home_airport_id' => Airport::factory()->create()->id])->fresh();
    $users->calculatePilotRank($pilot);
    $users->calculatePilotRank($pilot);
    expect($pilot->rank_id)->toBe($cadet->id)->and(itemsFor($pilot))->toBe([]);

    $pilot->flight_time = 1200;
    $pilot->save();

    $users->calculatePilotRank($pilot);
    $users->calculatePilotRank($pilot);

    expect(itemsFor($pilot))->toBe([RankChanged::class]);
    $this->actingAs($pilot);
    Livewire::test(InboxPage::class)->assertSeeText('Your rank changed from Cadet to Captain');
    expect(openItem($pilot))->toBe(route('frontend.profile.index'));

    // The admin form: an untouched rank says nothing, a demotion does
    Inbox::query()->delete();
    $this->actingAs(createAdminUser());
    $form = Livewire::test(EditUser::class, ['record' => $pilot->id]);
    $form->call('save')->assertHasNoFormErrors();
    expect(itemsFor($pilot))->toBe([]);

    $form->fillForm(['rank_id' => $cadet->id])->call('save')->assertHasNoFormErrors();
    expect(Inbox::query($pilot)->sole()->data)->toEqual(['old' => 'Captain', 'new' => 'Cadet']);
});

it('says nothing about ranks the legacy import works out', function (): void {
    $cadet = Rank::factory()->create(['hours' => 0, 'auto_promote' => true]);
    Rank::factory()->create(['hours' => 1, 'auto_promote' => true]);
    $pilot = User::factory()->create(['rank_id' => $cadet->id]);
    // One pilot only: recalculating several trips the lazy-loading guard in UserService
    Pirep::factory()->create(['user_id' => $pilot->id, 'flight_time' => 600, 'state' => PirepState::ACCEPTED]);
    $pilot = $pilot->fresh();

    new ReflectionMethod(FinalizeImporter::class, 'recalculateUserStats')
        ->invoke(new ReflectionClass(FinalizeImporter::class)->newInstanceWithoutConstructor());

    expect($pilot->refresh()->rank_id)->not->toBe($cadet->id)->and(itemsFor($pilot))->toBe([]);
});

it('tells the pilot a tour was completed', function (): void {
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft, 'bundle' => $bundle] = makeTour(2);
    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);

    fileTourLeg($pilot, $legs[0], $aircraft);
    expect(itemsFor($pilot))->toBe([]);
    fileTourLeg($pilot, $legs[1], $aircraft);

    expect(itemsFor($pilot))->toBe([TourCompletedItem::class])
        ->and(openItem($pilot))->toBe(route('frontend.tours.show', $bundle->id));
});

it('gives one item for an expired tour and one for each expired bid', function (): void {
    ['user' => $tourPilot, 'flights' => $legs, 'aircraft' => $aircraft, 'bundle' => $bundle] = makeTour(3);
    app(PlaceBid::class)->handle($legs[0], $tourPilot, $aircraft);
    $flight = Flight::factory()->create();
    $pilot = bidOn($flight);
    updateSetting('bids.expire_time', 1);
    $this->travel(2)->hours();

    app(RemoveExpiredBids::class)->handle(new CronHourly());
    app(RemoveExpiredBids::class)->handle(new CronHourly());

    expect(Bid::query()->count())->toBe(0)
        ->and(itemsFor($tourPilot))->toBe([TourExpired::class])
        ->and(itemsFor($pilot))->toBe([BidExpired::class]);

    $this->actingAs($pilot);
    Livewire::test(InboxPage::class)->assertSee($flight->ident)->assertSee('expired');
    expect(openItem($pilot))->toBe(route('frontend.flights.show', $flight->id));

    // A bundle that is no longer a tour, or gone, has no page to open
    $bundle->update(['type' => BundleType::Flights]);
    expect(openItem($tourPilot))->toBe(route('frontend.inbox.index'));
    $bundle->delete();
    expect(openItem($tourPilot))->toBe(route('frontend.inbox.index'));
});

it('removes the bids of a deleted flight and tells every bidding pilot once', function (): void {
    updateSetting('bids.allow_multiple_bids', true);
    updateSetting('operations.block_aircraft', true);
    $holder = User::factory()->create();
    $subfleet = Subfleet::factory()->create(['airline_id' => $holder->airline_id]);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    $flight = Flight::factory()->hasAttached($subfleet)->create([
        'airline_id'     => $holder->airline_id,
        'dpt_airport_id' => $aircraft->airport_id,
    ]);
    app(PlaceBid::class)->handle($flight, $holder, $aircraft);
    expect($aircraft->refresh()->isHeld())->toBeTrue();
    updateSetting('operations.block_aircraft', false);
    $pilots = [$holder, bidOn($flight), bidOn($flight)];

    app(FlightService::class)->deleteFlight($flight);

    expect(Bid::query()->count())->toBe(0)
        ->and(Aircraft::find($aircraft->id)->isHeld())->toBeFalse();
    foreach ($pilots as $pilot) {
        expect(itemsFor($pilot))->toBe([BidFlightDeleted::class]);
    }

    $this->actingAs($holder);
    Livewire::test(InboxPage::class)->assertSee($flight->ident)->assertSee('because the flight was removed');
    expect(openItem($holder))->toBe(route('frontend.inbox.index'));
});

it('frees the aircraft when both bids holding it go in one batch', function (): void {
    updateSetting('bids.allow_multiple_bids', true);
    updateSetting('operations.block_aircraft', true);
    $pilot = User::factory()->create();
    $subfleet = Subfleet::factory()->create(['airline_id' => $pilot->airline_id]);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    $bidAll = fn (int $count) => Flight::factory()->count($count)->create(['airline_id' => $pilot->airline_id])
        ->each(function (Flight $flight) use ($subfleet, $pilot, $aircraft): void {
            $flight->subfleets()->attach($subfleet);
            app(PlaceBid::class)->handle($flight, $pilot, $aircraft);
        });

    app(BidService::class)->removeBidsForFlights($bidAll(2));
    expect($aircraft->refresh()->isHeld())->toBeFalse();

    // With a third bid that stays, the hold passes to it
    [$first, $second, $third] = $bidAll(3)->all();
    app(BidService::class)->removeBidsForFlights(new EloquentCollection([$first, $second]));

    expect($aircraft->refresh()->held_by_id)->toBe((string) Bid::query()->where('flight_id', $third->id)->value('id'));
});

it('does not run more queries per pilot than the notice itself', function (): void {
    $count = function (int $bidders): int {
        $flight = Flight::factory()->create();
        foreach (range(1, $bidders) as $i) {
            bidOn($flight);
        }

        DB::enableQueryLog();
        DB::flushQueryLog();
        app(FlightService::class)->deleteFlight($flight);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    // One insert per extra pilot
    expect($count(6) - $count(2))->toBe(4);
});

it('keeps a tour finishable when a leg is deleted, and completes it when nothing is left to fly', function (): void {
    updateSetting('operations.block_aircraft', true);
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft, 'bundle' => $bundle] = makeTour(3);
    $award = Award::factory()->rules([
        'r1' => ['type' => 'tours', 'data' => ['operator' => 'count', 'settings' => [TourOperator::COMPARISON_NAME => 'atLeast', 'count' => 1]]],
    ], AwardTrigger::Pirep)->create(['active' => 1]);
    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);
    $tour = UserTour::query()->sole();

    // The current leg: the run moves on, so the pilot can still fly or cancel it
    $legs[0]->delete();
    expect($tour->refresh()->status)->toBe(TourStatus::InProgress)
        ->and($tour->flight_id)->toBe($legs[1]->id)
        ->and($tour->legs_total)->toBe(2)
        ->and(itemsFor($pilot))->toBe([BidFlightDeleted::class]);

    fileTourLeg($pilot, $legs[1], $aircraft);
    Event::fake([TourCompleted::class]);
    $legs[2]->delete();

    expect($tour->refresh()->status)->toBe(TourStatus::Completed)
        ->and($tour->legs_total)->toBe(1)
        ->and($tour->legs_completed)->toBe(1)
        ->and(array_column($tour->legs, 'flight_id'))->toBe([$legs[1]->id])
        ->and($tour->completed_at)->not->toBeNull()
        ->and($aircraft->refresh()->held_by_type)->not->toBe($tour->getMorphClass())
        ->and(UserAward::query()->where(['user_id' => $pilot->id, 'award_id' => $award->id])->count())->toBe(1);
    Event::assertDispatchedTimes(TourCompleted::class, 1);
});

it('tells the pilot both that the flight went and that the tour is completed', function (): void {
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(2);
    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);
    fileTourLeg($pilot, $legs[0], $aircraft);

    $legs[1]->delete();

    expect(itemsFor($pilot))->toBe([BidFlightDeleted::class, TourCompletedItem::class]);
});

it('cancels a tour that loses every leg before one was flown', function (): void {
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(2);
    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);

    $legs[1]->delete();
    $legs[0]->delete();

    expect(UserTour::query()->sole()->status)->toBe(TourStatus::Cancelled)
        ->and(Bid::query()->count())->toBe(0)
        ->and(itemsFor($pilot))->toBe([BidFlightDeleted::class, BidFlightDeleted::class]);
});

it('counts a tour leg that was being flown when its flight was deleted', function (): void {
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(1);
    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);
    $pirep = Pirep::factory()->create([
        'user_id'        => $pilot->id,
        'flight_id'      => $legs[0]->id,
        'airline_id'     => $legs[0]->airline_id,
        'aircraft_id'    => $aircraft->id,
        'dpt_airport_id' => $legs[0]->dpt_airport_id,
        'arr_airport_id' => $legs[0]->arr_airport_id,
        'state'          => PirepState::IN_PROGRESS,
    ]);

    $legs[0]->delete();
    app(PirepService::class)->submit($pirep->fresh());

    expect(UserTour::query()->sole()->status)->toBe(TourStatus::Completed)
        ->and($aircraft->refresh()->held_by_type)->not->toBe(new UserTour()->getMorphClass());
});

it('keeps the bids and says nothing when the deletion rolls back', function (): void {
    ['user' => $pilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(2);
    app(PlaceBid::class)->handle($legs[0], $pilot, $aircraft);

    expect(fn () => DB::transaction(function () use ($legs): void {
        $legs[0]->delete();
        throw new RuntimeException('rolled back');
    }))->toThrow(RuntimeException::class);

    expect(Bid::query()->where('user_id', $pilot->id)->count())->toBe(2)
        ->and(UserTour::query()->sole()->status)->toBe(TourStatus::InProgress)
        ->and(itemsFor($pilot))->toBe([]);
});

it('leaves a PIREP in progress on a deleted flight as it was, and it can still be filed', function (): void {
    $flight = Flight::factory()->create();
    $pilot = bidOn($flight);
    $pirep = Pirep::factory()->create([
        'user_id'        => $pilot->id,
        'flight_id'      => $flight->id,
        'airline_id'     => $flight->airline_id,
        'dpt_airport_id' => $flight->dpt_airport_id,
        'arr_airport_id' => $flight->arr_airport_id,
        'state'          => PirepState::IN_PROGRESS,
    ]);
    $before = $pirep->fresh()->getAttributes();

    $flight->delete();

    expect($pirep->fresh()->getAttributes())->toBe($before);
    app(PirepService::class)->submit($pirep->fresh());
    expect($pirep->fresh()->state)->not->toBe(PirepState::IN_PROGRESS)
        ->and(itemsFor($pilot))->toBe([BidFlightDeleted::class]);
});

it('notifies once for each bid on the cron and CSV import paths, and not at all for a bundle', function (?string $delete): void {
    $flight = Flight::factory()->create(match ($delete) {
        // A reposition flight with no diverted PIREP left behind it
        null    => ['route_code' => PirepPhase::DIVERTED],
        default => ['owner_type' => null],
    });
    $pilot = bidOn($flight);

    // Deleting a bundle keeps its flights, so their bids stay
    $flight->bundle?->delete();
    expect(itemsFor($pilot))->toBe([]);

    if ($delete === null) {
        app(FlightService::class)->removeExpiredRepositionFlights();
    } else {
        $csv = tempnam(sys_get_temp_dir(), 'flights');
        file_put_contents($csv, "airline,flight_number,dpt_airport,arr_airport\n");
        app(ImportService::class)->importFlights($csv, $delete);
        unlink($csv);
    }

    expect(Bid::query()->count())->toBe(0)
        ->and(itemsFor($pilot))->toBe([BidFlightDeleted::class]);
})->with(['reposition cron' => [null], 'import core' => ['core'], 'import all' => ['all']]);

it('keeps every bid when the import form says to delete none', function (): void {
    $flight = Flight::factory()->create();
    $pilot = bidOn($flight);
    $csv = tempnam(sys_get_temp_dir(), 'flights');
    file_put_contents($csv, "airline,flight_number,dpt_airport,arr_airport\n");

    app(ImportService::class)->importFlights($csv, 'none');
    unlink($csv);

    expect(Bid::query()->count())->toBe(1)->and(itemsFor($pilot))->toBe([]);
});
