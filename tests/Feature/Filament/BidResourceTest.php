<?php

declare(strict_types=1);

use App\Enums\AircraftStatus;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Models\UserTour;
use App\Filament\Resources\Bids\BidResource;
use App\Filament\Resources\Bids\Pages\ListBids;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    tourSettingsBaseline();
    updateSetting('operations.block_aircraft', true);
    $this->seed(RolesPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
    Filament::setServingStatus();
});

/**
 * A pilot with a plain bid on an aircraft, plus a second aircraft they could use.
 *
 * @return array{user: User, bid: Bid, aircraft: Aircraft, spare: Aircraft}
 */
function pilotWithBid(): array
{
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft, 'subfleet' => $subfleet] = makeTour(2);
    $flight = Flight::factory()->hasAttached($subfleet)->create([
        'airline_id'     => $user->airline_id,
        'dpt_airport_id' => $user->curr_airport_id,
    ]);
    $spare = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $aircraft->airport_id]);
    $bid = app(PlaceBid::class)->handle($flight, $user, $aircraft);

    return ['user' => $user, 'bid' => $bid, 'aircraft' => $aircraft, 'spare' => $spare];
}

it('lists bids with pilot, flight, aircraft and tour', function (): void {
    $this->actingAs(createAdminUser());
    ['user' => $user, 'bid' => $bid, 'aircraft' => $aircraft] = pilotWithBid();
    ['user' => $tourPilot, 'flights' => $flights, 'aircraft' => $tourAircraft] = makeTour(2);
    app(PlaceBid::class)->handle($flights[0], $tourPilot, $tourAircraft);
    $tour = UserTour::query()->where('user_id', $tourPilot->id)->sole();

    livewire(ListBids::class)
        ->assertCanSeeTableRecords(Bid::query()->get())
        ->assertSee($user->ident)
        ->assertSee($bid->flight->ident)
        ->assertSee($aircraft->registration)
        ->assertSee($tour->name);
});

it('shows Not chosen and Never when a bid has no aircraft and does not expire', function (): void {
    updateSetting('operations.block_aircraft', false);
    $this->actingAs(createAdminUser());
    ['user' => $user, 'flights' => $flights] = makeTour(2);
    app(PlaceBid::class)->handle($flights[0]->forceFill(['bundle_id' => null]), $user);

    livewire(ListBids::class)
        ->assertSee(__('bids.not_chosen'))
        ->assertSee(__('common.never'));
});

it('filters bids without an aircraft', function (): void {
    $this->actingAs(createAdminUser());
    ['bid' => $withAircraft] = pilotWithBid();
    $without = Bid::factory()->create(['aircraft_id' => null]);

    livewire(ListBids::class)
        ->filterTable('has_aircraft', false)
        ->assertCanSeeTableRecords([$without])
        ->assertCanNotSeeTableRecords([$withAircraft]);
});

it('removes a bid and releases its hold', function (): void {
    $this->actingAs(createAdminUser());
    ['bid' => $bid, 'aircraft' => $aircraft] = pilotWithBid();
    expect($aircraft->refresh()->isHeld())->toBeTrue();

    livewire(ListBids::class)
        ->callAction(TestAction::make('remove')->table($bid))
        ->assertNotified();

    expect(Bid::query()->whereKey($bid->id)->exists())->toBeFalse()
        ->and($aircraft->refresh()->isHeld())->toBeFalse();
});

it('cancels the whole tour when removing a tour bid', function (): void {
    $this->actingAs(createAdminUser());
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft] = makeTour(3);
    app(PlaceBid::class)->handle($flights[0], $user, $aircraft);
    $tour = UserTour::query()->where('user_id', $user->id)->sole();
    $legBid = Bid::query()->where('user_tour_id', $tour->id)->where('flight_id', $flights[1]->id)->sole();

    livewire(ListBids::class)
        ->callAction(TestAction::make('remove')->table($legBid))
        ->assertNotified();

    expect(Bid::query()->where('user_tour_id', $tour->id)->count())->toBe(0)
        ->and($tour->fresh()->status)->toBe(TourStatus::Cancelled)
        ->and($aircraft->refresh()->isHeld())->toBeFalse();
});

it('reassigns the aircraft and moves the hold', function (): void {
    $this->actingAs(createAdminUser());
    ['bid' => $bid, 'aircraft' => $aircraft, 'spare' => $spare] = pilotWithBid();

    livewire(ListBids::class)
        ->callAction(TestAction::make('reassignAircraft')->table($bid), ['aircraft_id' => $spare->id])
        ->assertNotified(__('bids.aircraft_reassigned'));

    expect($bid->fresh()->aircraft_id)->toBe($spare->id)
        ->and($spare->refresh()->isHeldBy($bid))->toBeTrue()
        ->and($aircraft->refresh()->isHeld())->toBeFalse();
});

it('reassigns a tour bid for every remaining leg', function (): void {
    $this->actingAs(createAdminUser());
    ['user' => $user, 'flights' => $flights, 'aircraft' => $aircraft, 'subfleet' => $subfleet] = makeTour(3);
    $spare = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'airport_id' => $aircraft->airport_id]);
    app(PlaceBid::class)->handle($flights[0], $user, $aircraft);
    $tour = UserTour::query()->where('user_id', $user->id)->sole();
    $legBid = Bid::query()->where('user_tour_id', $tour->id)->where('flight_id', $flights[2]->id)->sole();

    livewire(ListBids::class)
        ->callAction(TestAction::make('reassignAircraft')->table($legBid), ['aircraft_id' => $spare->id])
        ->assertNotified(__('bids.aircraft_reassigned'));

    expect(Bid::query()->where('user_tour_id', $tour->id)->pluck('aircraft_id')->unique()->all())->toBe([$spare->id])
        ->and($spare->refresh()->isHeldBy($tour))->toBeTrue()
        ->and($aircraft->refresh()->isHeld())->toBeFalse();
});

it('refuses a reassign to an aircraft held for another pilot with a notification', function (): void {
    $this->actingAs(createAdminUser());
    ['bid' => $bid, 'aircraft' => $aircraft, 'spare' => $spare] = pilotWithBid();

    $other = User::factory()->create();
    $otherBid = Bid::factory()->create(['user_id' => $other->id, 'flight_id' => Flight::factory()->create()->id]);

    // The picker already leaves held aircraft out, so the refusal is a race: someone
    // else takes the aircraft after the list was loaded, as the action starts locking.
    $page = livewire(ListBids::class)
        ->mountAction(TestAction::make('reassignAircraft')->table($bid))
        ->setActionData(['aircraft_id' => $spare->id]);

    $taken = false;
    DB::beforeExecuting(function (string $sql) use (&$taken, $spare, $otherBid, $other): void {
        if ($taken || preg_match('/^select .* from [`"]?aircraft[`"]? where .* limit 1$/i', $sql) !== 1) {
            return;
        }

        $taken = true;
        app(HoldAircraft::class)->handle($spare, $otherBid, $other);
    });

    $page->callMountedAction();
    $page->assertNotified(__('bids.aircraft_not_available'));

    expect($bid->fresh()->aircraft_id)->toBe($aircraft->id)
        ->and($aircraft->refresh()->isHeldBy($bid))->toBeTrue()
        ->and($spare->refresh()->isHeldBy($otherBid))->toBeTrue();
});

it('names a holder other than a bid when refusing a reassign', function (): void {
    $this->actingAs(createAdminUser());
    ['bid' => $bid, 'aircraft' => $aircraft, 'spare' => $spare] = pilotWithBid();
    $other = User::factory()->create();

    $page = livewire(ListBids::class)
        ->mountAction(TestAction::make('reassignAircraft')->table($bid))
        ->setActionData(['aircraft_id' => $spare->id]);

    $taken = false;
    DB::beforeExecuting(function (string $sql) use (&$taken, $spare, $other): void {
        if ($taken || preg_match('/^select .* from [`"]?aircraft[`"]? where .* limit 1$/i', $sql) !== 1) {
            return;
        }

        $taken = true;
        DB::table('aircraft')->where('id', $spare->id)->update([
            'held_by_type'     => 'App\Modules\Trips\Trip',
            'held_by_id'       => '12',
            'held_for_user_id' => $other->id,
        ]);
    });

    $page->callMountedAction();
    $page->assertNotified(
        Notification::make()
            ->title(__('bids.aircraft_not_available'))
            ->body(__('bids.aircraft_held_by', ['holder' => 'Trip #12']))
            ->danger(),
    );

    expect(__('bids.aircraft_held_by', ['holder' => 'Trip #12']))->toContain('Trip #12')
        ->and($bid->fresh()->aircraft_id)->toBe($aircraft->id);
});

it('is hidden without view:bid and shown with it', function (): void {
    $viewer = User::factory()->create();
    $this->actingAs($viewer->fresh());

    expect(BidResource::canViewAny())->toBeFalse();

    $viewer->givePermissionTo('view:bid');
    $this->actingAs($viewer->fresh());

    expect(BidResource::canViewAny())->toBeTrue();
});

it('does not let a view-only user remove a bid or reassign its aircraft', function (): void {
    ['bid' => $bid] = pilotWithBid();
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('view:bid');
    $this->actingAs($viewer->fresh());

    livewire(ListBids::class)
        ->assertActionHidden(TestAction::make('remove')->table($bid))
        ->assertActionHidden(TestAction::make('reassignAircraft')->table($bid));

});

it('removes a bid whose flight is hidden', function (): void {
    $this->actingAs(createAdminUser());
    ['bid' => $bid, 'aircraft' => $aircraft] = pilotWithBid();
    Flight::query()->whereKey($bid->flight_id)->update(['visible' => false]);

    livewire(ListBids::class)
        ->callAction(TestAction::make('remove')->table($bid))
        ->assertNotified();

    expect(Bid::query()->whereKey($bid->id)->exists())->toBeFalse()
        ->and($aircraft->refresh()->isHeld())->toBeFalse();
});

it('removes a bid whose flight is soft deleted and still lists its flight', function (): void {
    $this->actingAs(createAdminUser());
    ['bid' => $bid, 'aircraft' => $aircraft] = pilotWithBid();
    $ident = $bid->flight->ident;
    $bid->flight->deleteQuietly();

    livewire(ListBids::class)
        ->assertSee($ident)
        ->callAction(TestAction::make('remove')->table($bid))
        ->assertNotified();

    expect(Bid::query()->whereKey($bid->id)->exists())->toBeFalse()
        ->and($aircraft->refresh()->isHeld())->toBeFalse();
});

it('hides the reassign action when the flight of the bid is soft deleted or gone', function (bool $forceDelete): void {
    $this->actingAs(createAdminUser());
    ['bid' => $bid] = pilotWithBid();
    $forceDelete
        ? DB::table('flights')->where('id', $bid->flight_id)->delete()
        : $bid->flight->deleteQuietly();

    livewire(ListBids::class)
        ->assertActionHidden(TestAction::make('reassignAircraft')->table($bid))
        ->assertActionVisible(TestAction::make('remove')->table($bid));
})->with([
    'soft deleted' => [false],
    'missing'      => [true],
]);

it('notifies when the aircraft stops being eligible before the reassign is confirmed', function (): void {
    $this->actingAs(createAdminUser());
    ['bid' => $bid, 'aircraft' => $aircraft, 'spare' => $spare] = pilotWithBid();

    $page = livewire(ListBids::class)
        ->mountAction(TestAction::make('reassignAircraft')->table($bid))
        ->setActionData(['aircraft_id' => $spare->id]);

    // The picker only offers eligible aircraft, so the refusal is a race: the aircraft
    // goes into maintenance after the form validated, as the action opens its transaction.
    $sentToMaintenance = false;
    Event::listen(TransactionBeginning::class, function () use (&$sentToMaintenance, $spare): void {
        if ($sentToMaintenance) {
            return;
        }

        $sentToMaintenance = true;
        Aircraft::query()->whereKey($spare->id)->update(['status' => AircraftStatus::MAINTENANCE]);
    });

    $page->callMountedAction()->assertNotified(__('bids.aircraft_not_available'));

    expect($bid->fresh()->aircraft_id)->toBe($aircraft->id);
});
