<?php

use App\Enums\ExpenseType;
use App\Enums\ExpenseUnit;
use App\Enums\FareType;
use App\Enums\FlightType;
use App\Enums\PirepPhase;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Events\Expenses as ExpensesEvent;
use App\Features\Finance\PirepFinanceLine;
use App\Features\Hooks\Facades\Hooks;
use App\Features\Pireps\Actions\SaveManualPirep;
use App\Filament\RelationManagers\ExpensesRelationManager;
use App\Filament\Resources\Airports\Pages\EditAirport;
use App\Filament\Resources\Expenses\Pages\ManageExpenses;
use App\Filament\Resources\Pireps\Pages\EditPirep;
use App\Filament\Resources\Pireps\Pages\ViewPirep;
use App\Hooks\Filters\FilterPirepExpenses;
use App\Hooks\Filters\FilterPirepIncome;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Expense;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\Journal;
use App\Models\JournalTransaction;
use App\Models\Pirep;
use App\Models\PirepArchive;
use App\Models\PirepFare;
use App\Models\Rank;
use App\Models\Subfleet;
use App\Models\User;
use App\Queries\JournalTransactionQuery;
use App\Services\BidService;
use App\Services\FareService;
use App\Services\Finance\PirepFinanceService;
use App\Services\Finance\RecurringFinanceService;
use App\Services\FinanceService;
use App\Services\FleetService;
use App\Services\JournalService;
use App\Services\PirepArchiveService;
use App\Services\PirepService;
use App\Support\Math;
use App\Support\Money;
use App\Support\Units\Mass;
use Carbon\Carbon;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function (): void {
    loadYamlIntoDb('fleet');
});

/**
 * Create a user and a PIREP, that has all of the data filled out
 * so that we can test all of the disparate parts of the finances
 */
function createFullPirep(?Airline $airline = null): array
{
    /**
     * Setup tests
     */
    $subfleet = Subfleet::factory()->hasAircraft(2)->create([
        'cost_block_hour'            => 10,
        'ground_handling_multiplier' => 100,
    ]);

    $rank = Rank::factory()->hasAttached($subfleet)->create([
        'acars_base_pay_rate' => 10,
    ]);

    app(FleetService::class)->addSubfleetToRank($subfleet, $rank);

    $dpt_apt = Airport::factory()->create([
        'ground_handling_cost' => 10,
        'fuel_jeta_cost'       => 10,
    ]);

    $arr_apt = Airport::factory()->create([
        'ground_handling_cost' => 10,
        'fuel_jeta_cost'       => 10,
    ]);

    $u = [
        'rank_id' => $rank->id,
    ];

    if ($airline instanceof Airline) {
        $u['airline_id'] = $airline->id;
    }

    $user = User::factory()->create($u);
    $user->airline->initJournal('USD');

    $flight = Flight::factory()->create([
        'airline_id'     => $user->airline_id,
        'dpt_airport_id' => $dpt_apt->icao,
        'arr_airport_id' => $arr_apt->icao,
    ]);

    $pirep = Pirep::factory()->create([
        'flight_number'  => $flight->flight_number,
        'flight_type'    => FlightType::SCHED_PAX,
        'route_code'     => $flight->route_code,
        'route_leg'      => $flight->route_leg,
        'dpt_airport_id' => $dpt_apt->id,
        'arr_airport_id' => $arr_apt->id,
        'user_id'        => $user->id,
        'airline_id'     => $user->airline_id,
        'aircraft_id'    => $subfleet['aircraft']->random(),
        'flight_id'      => $flight->id,
        'source'         => PirepSource::ACARS,
        'flight_time'    => 120,
        'block_fuel'     => 10,
        'fuel_used'      => 9,
    ]);

    /**
     * Add fares to the subfleet, and then add the fares
     * to the PIREP when it's saved, and set the capacity
     */
    $fares = Fare::factory()->count(2)->create([
        'price'    => 100,
        'cost'     => 50,
        'capacity' => 10,
    ]);

    // Add one weird id to test the pluck
    $fares[] = Fare::factory()->create([
        'id'       => 200,
        'price'    => 100,
        'cost'     => 50,
        'capacity' => 10,
    ]);

    foreach ($fares as $fare) {
        app(FareService::class)->setForSubfleet($subfleet, $fare);
    }

    // Add an expense
    Expense::factory()->create([
        'airline_id' => null,
        'amount'     => 100,
    ]);

    // Add a subfleet expense
    Expense::factory()->create([
        'ref_model_type' => Subfleet::class,
        'ref_model_id'   => $subfleet->id,
        'amount'         => 200,
    ]);

    // Add expenses for airports
    Expense::factory()->create([
        'ref_model_type' => Airport::class,
        'ref_model_id'   => $dpt_apt->id,
        'amount'         => 50,
    ]);

    Expense::factory()->create([
        'ref_model_type' => Airport::class,
        'ref_model_id'   => $arr_apt->id,
        'amount'         => 100,
    ]);

    $pirep = app(PirepService::class)->create($pirep, []);

    return [$user, $pirep, $fares];
}

test('flight fares over api', function (): void {
    updateSetting('operations.only_aircraft_at_dpt_airport', false);
    updateSetting('operations.restrict_aircraft_to_rank', false);

    $user = User::factory()->create();
    apiAs($user);

    $flight = Flight::factory()->create();

    $subfleet = Subfleet::factory()->create();
    app(FleetService::class)->addSubfleetToFlight($subfleet, $flight);

    /**
     * Set a base fare
     * Then override on multiple layers - subfleet modifies the cost, the flight modifies
     * the price. This should then all be reflected as we go down the chain. This is
     * mostly for the output side
     */
    $fare = Fare::factory()->create([
        'price'    => 10,
        'cost'     => 20,
        'capacity' => 100,
    ]);

    $fareSvc = app(FareService::class);

    $fareSvc->setForSubfleet($subfleet, $fare, [
        'capacity' => 200,
    ]);

    $fareSvc->setForFlight($flight, $fare, [
        'price' => 50,
    ]);

    $flight = $fareSvc->getReconciledFaresForFlight($flight);

    expect($flight->subfleets[0]->fares[0]->price)->toEqual(50)
        ->and($flight->subfleets[0]->fares[0]->capacity)->toEqual(200)
        ->and($flight->subfleets[0]->fares[0]->cost)->toEqual(20);

    //
    // set an override now (but on the flight)
    //
    $req = $this->get('/api/flights/'.$flight->id);
    $req->assertStatus(200);

    $body = $req->json()['data'];
    expect($body['id'])->toEqual($flight->id)
        ->and($body['subfleets'])->toHaveCount(1)
        ->and($body['subfleets'][0]['fares'][0]['price'])->toEqual(50)
        ->and($body['subfleets'][0]['fares'][0]['capacity'])->toEqual(200)
        ->and($body['subfleets'][0]['fares'][0]['cost'])->toEqual(20);

    // Fares, etc, should be adjusted, per-subfleet

    $req = $this->get('/api/flights/search?flight_id='.$flight->id);
    $req->assertStatus(200);

    $body = $req->json()['data'][0];
    expect($body['id'])->toEqual($flight->id)
        ->and($body['subfleets'])->toHaveCount(1)
        ->and($body['subfleets'][0]['fares'][0]['price'])->toEqual(50)
        ->and($body['subfleets'][0]['fares'][0]['capacity'])->toEqual(200)
        ->and($body['subfleets'][0]['fares'][0]['cost'])->toEqual(20);

    // Fares, etc, should be adjusted, per-subfleet
});

test('flight fares over api on user bids', function (): void {
    updateSetting('operations.block_aircraft', false);
    updateSetting('operations.only_aircraft_at_dpt_airport', false);
    updateSetting('operations.restrict_aircraft_to_rank', false);

    $bidSvc = app(BidService::class);
    $fleetSvc = app(FleetService::class);
    $fareSvc = app(FareService::class);

    $user = User::factory()->create();
    apiAs($user);

    $flight = Flight::factory()->create();

    $subfleet = Subfleet::factory()->create();
    $fleetSvc->addSubfleetToFlight($subfleet, $flight);

    /** @var Fare $fare */
    $fare = Fare::factory()->create();

    $fareSvc->setForFlight($flight, $fare);

    //
    // set an override now (but on the flight)
    //
    $fareSvc->setForFlight($flight, $fare, ['price' => 50]);

    $bid = $bidSvc->addBid($flight, $user);

    $req = $this->get('/api/user/bids');
    $req->assertStatus(200);

    $body = $req->json()['data'];
    expect($body[0]['flight_id'])->toEqual($flight->id)
        ->and($body[0]['flight']['subfleets'])->toHaveCount(1)
        ->and($body[0]['flight']['fares'][0]['price'])->toEqual(50)
        ->and($body[0]['flight']['fares'][0]['capacity'])->toEqual($fare->capacity);
});

test('subfleet fares over api', function (): void {
    updateSetting('operations.only_aircraft_at_dpt_airport', false);
    updateSetting('operations.restrict_aircraft_to_rank', false);

    /**
     * Add a user and flights
     */
    $user = User::factory()->create();
    apiAs($user);

    $subfleet = Subfleet::factory()->create();

    $flight = Flight::factory()->hasAttached($subfleet)->create([
        'airline_id' => $user->airline_id,
    ]);

    $fareSvc = app(FareService::class);

    $fare = Fare::factory()->create();
    $fareSvc->setForSubfleet($flight->subfleets->first(), $fare, ['price' => 50]);

    // Get from API
    $req = $this->get('/api/flights/'.$flight->id);
    $req->assertStatus(200);

    $body = $req->json()['data'];
    expect($body['id'])->toEqual($flight->id)
        ->and($body['subfleets'])->toHaveCount(1)
        ->and($body['subfleets'][0]['fares'][0]['price'])->toEqual(50)
        ->and($body['subfleets'][0]['fares'][0]['capacity'])->toEqual($fare->capacity);
});

test('flight fare override as percent', function (): void {
    $flight = Flight::factory()->create();
    $fare = Fare::factory()->create();

    $fareSvc = app(FareService::class);

    // Subfleet needs to be attached to a flight
    $subfleet = Subfleet::factory()->create();
    app(FleetService::class)->addSubfleetToFlight($subfleet, $flight);

    $percent_incr = '120%';
    $percent_decr = '80%';
    $percent_200 = '200%';

    $new_price = Math::getPercent($fare->price, $percent_incr);
    $new_cost = Math::getPercent($fare->cost, $percent_decr);
    $new_capacity = Math::getPercent($fare->capacity, $percent_200);

    $fareSvc->setForFlight($flight, $fare, [
        'price'    => $percent_incr,
        'cost'     => $percent_decr,
        'capacity' => $percent_200,
    ]);

    // A subfleet is required to be passed in
    $ac_fares = $fareSvc->getAllFares($flight, $subfleet);

    expect($ac_fares)->toHaveCount(1)
        ->and($ac_fares[0]->price)->toEqual($new_price)
        ->and($ac_fares[0]->cost)->toEqual($new_cost)
        ->and($ac_fares[0]->capacity)->toEqual($new_capacity);
});

test('subfleet fares no override', function (): void {
    $subfleet = Subfleet::factory()->create();
    $fare = Fare::factory()->create();

    $fareSvc = app(FareService::class);

    $fareSvc->setForSubfleet($subfleet, $fare);

    $subfleet_fares = $fareSvc->getForSubfleet($subfleet);

    expect($subfleet_fares)->toHaveCount(1)
        ->and($subfleet_fares->get(0)->price)->toEqual($fare->price)
        ->and($subfleet_fares->get(0)->capacity)->toEqual($fare->capacity);

    //
    // set an override now
    //
    $fareSvc->setForSubfleet($subfleet, $fare, [
        'price'    => 50,
        'capacity' => 400,
    ]);

    // look for them again
    $subfleet_fares = $fareSvc->getForSubfleet($subfleet);

    expect($subfleet_fares)->toHaveCount(1)
        ->and($subfleet_fares[0]->price)->toEqual(50)
        ->and($subfleet_fares[0]->capacity)->toEqual(400);

    // delete
    $fareSvc->delFareFromSubfleet($subfleet, $fare);
    expect($fareSvc->getForSubfleet($subfleet))->toHaveCount(0);
});

test('subfleet fares override', function (): void {
    $subfleet = Subfleet::factory()->create();
    $fare = Fare::factory()->create();

    $fareSvc = app(FareService::class);

    $fareSvc->setForSubfleet($subfleet, $fare, [
        'price'    => 50,
        'capacity' => 400,
    ]);

    $ac_fares = $fareSvc->getForSubfleet($subfleet);

    expect($ac_fares)->toHaveCount(1)
        ->and($ac_fares[0]->price)->toEqual(50)
        ->and($ac_fares[0]->capacity)->toEqual(400);

    //
    // update the override to a different amount and make sure it updates
    //
    $fareSvc->setForSubfleet($subfleet, $fare, [
        'price'    => 150,
        'capacity' => 50,
    ]);

    $ac_fares = $fareSvc->getForSubfleet($subfleet);

    expect($ac_fares)->toHaveCount(1)
        ->and($ac_fares[0]->price)->toEqual(150)
        ->and($ac_fares[0]->capacity)->toEqual(50);

    // delete
    $fareSvc->delFareFromSubfleet($subfleet, $fare);
    expect($fareSvc->getForSubfleet($subfleet))->toHaveCount(0);
});

test('subfleet fare override as percent', function (): void {
    $subfleet = Subfleet::factory()->create();
    $fare = Fare::factory()->create();

    $percent_incr = '20%';
    $percent_decr = '-20%';
    $percent_200 = '200%';

    $new_price = Math::getPercent($fare->price, $percent_incr);
    $new_cost = Math::getPercent($fare->cost, $percent_decr);
    $new_capacity = Math::getPercent($fare->capacity, $percent_200);

    $fareSvc = app(FareService::class);

    $fareSvc->setForSubfleet($subfleet, $fare, [
        'price'    => $percent_incr,
        'cost'     => $percent_decr,
        'capacity' => $percent_200,
    ]);

    $ac_fares = $fareSvc->getForSubfleet($subfleet);

    expect($ac_fares)->toHaveCount(1)
        ->and($ac_fares[0]->price)->toEqual($new_price)
        ->and($ac_fares[0]->cost)->toEqual($new_cost)
        ->and($ac_fares[0]->capacity)->toEqual($new_capacity);
});

test('get fares with overrides', function (): void {
    $flight = Flight::factory()->create();
    $subfleet = Subfleet::factory()->create();
    [$fare1, $fare2, $fare3, $fare4] = Fare::factory()->count(4)->create();

    $fareSvc = app(FareService::class);

    // add to the subfleet, and just override one of them
    $fareSvc->setForSubfleet($subfleet, $fare1);
    $fareSvc->setForSubfleet($subfleet, $fare2, [
        'price'    => 100,
        'cost'     => 50,
        'capacity' => 25,
    ]);

    $fareSvc->setForSubfleet($subfleet, $fare3);

    // Now set the last one to the flight and then override stuff
    $fareSvc->setForFlight($flight, $fare3, [
        'price' => '300%',
        'cost'  => 250,
    ]);

    $fare3_price = Math::getPercent($fare3->price, 300);

    // Assign another one to the flight, that's not on the subfleet
    // This one should NOT be returned in the list of fares
    $fareSvc->setForFlight($flight, $fare4);

    $fares = $fareSvc->getAllFares($flight, $subfleet);
    expect($fares)->toHaveCount(3);

    foreach ($fares as $fare) {
        switch ($fare->id) {
            case $fare1->id:
                expect($fare1->price)->toEqual($fare->price)
                    ->and($fare1->cost)->toEqual($fare->cost)
                    ->and($fare1->capacity)->toEqual($fare->capacity);
                break;

            case $fare2->id:
                expect(100)->toEqual($fare->price)
                    ->and(50)->toEqual($fare->cost)
                    ->and(25)->toEqual($fare->capacity);
                break;

            case $fare3->id:
                expect($fare3_price)->toEqual($fare->price)
                    ->and(250)->toEqual($fare->cost)
                    ->and($fare3->capacity)->toEqual($fare->capacity);
                break;
        }
    }
});

test('get fares no flight overrides', function (): void {
    $subfleet = Subfleet::factory()->create();
    [$fare1, $fare2, $fare3] = Fare::factory()->count(3)->create();

    $fareSvc = app(FareService::class);

    // add to the subfleet, and just override one of them
    $fareSvc->setForSubfleet($subfleet, $fare1);
    $fareSvc->setForSubfleet($subfleet, $fare2, [
        'price'    => 100,
        'cost'     => 50,
        'capacity' => 25,
    ]);

    $fareSvc->setForSubfleet($subfleet, $fare3);

    $fares = $fareSvc->getAllFares(null, $subfleet);
    expect($fares)->toHaveCount(3);

    foreach ($fares as $fare) {
        switch ($fare->id) {
            case $fare1->id:
                expect($fare1->price)->toEqual($fare->price)
                    ->and($fare1->cost)->toEqual($fare->cost)
                    ->and($fare1->capacity)->toEqual($fare->capacity);
                break;

            case $fare2->id:
                expect(100)->toEqual($fare->price)
                    ->and(50)->toEqual($fare->cost)
                    ->and(25)->toEqual($fare->capacity);
                break;

            case $fare3->id:
                expect($fare3->price)->toEqual($fare->price)
                    ->and($fare3->cost)->toEqual($fare->cost)
                    ->and($fare3->capacity)->toEqual($fare->capacity);
                break;
        }
    }
});

test('get pilot pay no override', function (): void {
    $subfleet = Subfleet::factory()->hasAircraft(2)->create();
    $rank = Rank::factory()->hasAttached($subfleet)->create();
    app(FleetService::class)->addSubfleetToRank($subfleet, $rank);

    $user = User::factory()->create([
        'rank_id' => $rank->id,
    ]);

    $pirep = Pirep::factory()->create([
        'user_id'     => $user->id,
        'aircraft_id' => $subfleet->aircraft->random(),
        'source'      => PirepSource::ACARS,
    ]);

    $rate = app(PirepFinanceService::class)->getPilotPayRateForPirep($pirep);
    expect($rate)->toEqual($rank->acars_base_pay_rate);
});

test('get pilot pay with override', function (): void {
    $acars_pay_rate = 100;

    $subfleet = Subfleet::factory()->hasAircraft(2)->create();
    $rank = Rank::factory()->hasAttached($subfleet)->create();

    $fleetSvc = app(FleetService::class);
    $financeSvc = app(PirepFinanceService::class);

    $fleetSvc->addSubfleetToRank($subfleet, $rank, [
        'acars_pay' => $acars_pay_rate,
    ]);

    $user = User::factory()->create([
        'rank_id' => $rank->id,
    ]);

    $pirep_acars = Pirep::factory()->create([
        'user_id'     => $user->id,
        'aircraft_id' => $subfleet->aircraft->random(),
        'source'      => PirepSource::ACARS,
    ]);

    $rate = $financeSvc->getPilotPayRateForPirep($pirep_acars);
    expect($rate)->toEqual($acars_pay_rate);

    // Change to a percentage
    $manual_pay_rate = '50%';
    $manual_pay_adjusted = Math::getPercent(
        $rank->manual_base_pay_rate,
        $manual_pay_rate
    );

    $fleetSvc->addSubfleetToRank($subfleet, $rank, [
        'manual_pay' => $manual_pay_rate,
    ]);

    $pirep_manual = Pirep::factory()->create([
        'user_id'     => $user->id,
        'aircraft_id' => $subfleet['aircraft']->random(),
        'source'      => PirepSource::MANUAL,
    ]);

    $rate = $financeSvc->getPilotPayRateForPirep($pirep_manual);
    expect($rate)->toEqual($manual_pay_adjusted);

    // And make sure the original acars override still works
    $rate = $financeSvc->getPilotPayRateForPirep($pirep_acars);
    expect($rate)->toEqual($acars_pay_rate);
});

test('get pirep pilot pay', function (): void {
    $acars_pay_rate = 100;

    $subfleet = Subfleet::factory()->hasAircraft(2)->create();
    $rank = Rank::factory()->hasAttached($subfleet)->create();

    app(FleetService::class)->addSubfleetToRank($subfleet, $rank, [
        'acars_pay' => $acars_pay_rate,
    ]);

    $user = User::factory()->create([
        'rank_id' => $rank->id,
    ]);

    $pirep_acars = Pirep::factory()->create([
        'user_id'     => $user->id,
        'aircraft_id' => $subfleet->aircraft->random(),
        'source'      => PirepSource::ACARS,
        'flight_time' => 60,
    ]);

    $financeSvc = app(PirepFinanceService::class);

    $payment = $financeSvc->getPilotPay($pirep_acars);
    expect($payment->getValue())->toEqual(100);

    $pirep_acars = Pirep::factory()->create([
        'user_id'     => $user->id,
        'aircraft_id' => $subfleet->aircraft->random(),
        'source'      => PirepSource::ACARS,
        'flight_time' => 90,
    ]);

    $payment = $financeSvc->getPilotPay($pirep_acars);
    expect(150)->toEqual($payment->getValue());
});

test('get pirep pilot pay with fixed price', function (): void {
    $acars_pay_rate = 100;

    $subfleet = Subfleet::factory()->hasAircraft(2)->create();
    $rank = Rank::factory()->hasAttached($subfleet)->create();
    app(FleetService::class)->addSubfleetToRank($subfleet, $rank, [
        'acars_pay' => $acars_pay_rate,
    ]);

    $user = User::factory()->create([
        'rank_id' => $rank->id,
    ]);

    $flight = Flight::factory()->create([
        'airline_id' => $user->airline_id,
        'pilot_pay'  => 1000,
    ]);

    $pirep_acars = Pirep::factory()->create([
        'user_id'     => $user->id,
        'aircraft_id' => $subfleet->aircraft->random(),
        'source'      => PirepSource::ACARS,
        'flight_id'   => $flight->id,
        'flight_time' => 60,
    ]);

    $financeSvc = app(PirepFinanceService::class);

    $payment = $financeSvc->getPilotPay($pirep_acars);
    expect($payment->getValue())->toEqual(1000);

    $pirep_acars = Pirep::factory()->create([
        'user_id'     => $user->id,
        'aircraft_id' => $subfleet->aircraft->random(),
        'source'      => PirepSource::ACARS,
        'flight_time' => 90,
    ]);

    $payment = $financeSvc->getPilotPay($pirep_acars);
    expect(150)->toEqual($payment->getValue());
});

test('journal operations', function (): void {
    $journalSvc = app(JournalService::class);
    $journalQuery = app(JournalTransactionQuery::class);

    $user = User::factory()->create();
    $journal = Journal::factory()->create();

    $journalSvc->post(
        $journal,
        Money::createFromAmount(100.5),
        null,
        $user
    );

    $journal->refresh();
    $balance = $journal->getCurrentBalance();
    expect($balance->getValue())->toEqual(100.5)
        ->and($journal->balance->getValue())->toEqual(100.5);

    // add another transaction
    $journalSvc->post(
        $journal,
        Money::createFromAmount(24.5),
        null,
        $user
    );

    $journal->refresh();
    $balance = $journal->getCurrentBalance();
    expect($balance->getValue())->toEqual(125)
        ->and($journal->balance->getValue())->toEqual(125);

    // debit an amount
    $journalSvc->post(
        $journal,
        null,
        Money::createFromAmount(25),
        $user
    );

    $journal->refresh();
    $balance = $journal->getCurrentBalance();
    expect($balance->getValue())->toEqual(100)
        ->and($journal->balance->getValue())->toEqual(100);

    // find all transactions
    $transactions = $journalQuery->build($user);

    expect($transactions['transactions'])->toHaveCount(3)
        ->and($transactions['credits']->getValue())->toEqual(125)
        ->and($transactions['debits']->getValue())->toEqual(25);
});

test('pirep fares', function (): void {
    [$user, $pirep, $fares] = createFullPirep();

    // Override the fares
    $fare_counts = [];
    foreach ($fares as $fare) {
        $fare_counts[] = new PirepFare([
            'fare_id' => $fare->id,
            'count'   => round($fare->capacity / 2),
        ]);
    }

    $fareSvc = app(FareService::class);
    $financeSvc = app(PirepFinanceService::class);

    $fareSvc->saveToPirep($pirep, $fare_counts);
    $all_fares = $financeSvc->getFaresForPirep($pirep);

    expect($all_fares)->toHaveCount(3);
    $fare_counts = collect($fare_counts);
    foreach ($all_fares as $fare) {
        // $set_fare = $fare_counts->where('fare_id', $fare->id)->first();
        expect($fare->count)->toEqual($fare['count'])
            ->and($fare['price'])->not->toBeEmpty()
            ->and($fare['cost'])->not->toBeEmpty()
            ->and($fare['capacity'])->not->toBeEmpty();
    }
});

test('pirep expenses', function (): void {
    $financeSvc = app(FinanceService::class);

    $airline = Airline::factory()->create();

    $airline2 = Airline::factory()->create();

    Expense::factory()->create([
        'airline_id' => $airline->id,
    ]);

    Expense::factory()->create([
        'airline_id' => $airline2->id,
    ]);

    Expense::factory()->create([
        'airline_id' => null,
    ]);

    $expenses = $financeSvc->getExpensesForType(
        ExpenseType::FLIGHT,
        $airline->id,
        Expense::class
    );

    expect($expenses)->toHaveCount(2);

    $found = $expenses->where('airline_id');
    expect($found)->toHaveCount(1);

    $found = $expenses->where('airline_id', $airline->id);
    expect($found)->toHaveCount(1);

    $found = $expenses->where('airline_id', $airline2->id);
    expect($found)->toHaveCount(0);

    /*
     * Test the subfleet class
     */
    $subfleet = Subfleet::factory()->create();
    Expense::factory()->create([
        'airline_id'     => null,
        'ref_model_type' => Subfleet::class,
        'ref_model_id'   => $subfleet->id,
    ]);

    $expenses = $financeSvc->getExpensesForType(
        ExpenseType::FLIGHT,
        $airline->id,
        $subfleet
    );

    expect($expenses)->toHaveCount(1);

    $expense = $expenses->random();
    expect($expense->ref_model)->toBeInstanceOf(Subfleet::class)
        ->and($expense->ref_model_id)->toEqual($expense->ref_model->id);
});

test('airport expenses', function (): void {
    $financeSvc = app(FinanceService::class);

    $apt1 = Airport::factory()->create();
    $apt2 = Airport::factory()->create();
    $apt3 = Airport::factory()->create();

    Expense::factory()->create([
        'airline_id'     => null,
        'ref_model_type' => Airport::class,
        'ref_model_id'   => $apt1->id,
    ]);

    Expense::factory()->create([
        'airline_id'     => null,
        'ref_model_type' => Airport::class,
        'ref_model_id'   => $apt2->id,
    ]);

    Expense::factory()->create([
        'airline_id'     => null,
        'ref_model_type' => Airport::class,
        'ref_model_id'   => $apt3->id,
    ]);

    $expenses = $financeSvc->getExpensesForType(
        ExpenseType::FLIGHT,
        null,
        Airport::class
    );

    expect($expenses)->toHaveCount(3);
});

test('an airline expense on an airport is only charged at that airport', function (): void {
    $airline = Airline::factory()->create();
    [$here, $elsewhere] = Airport::factory()->count(2)->create();

    foreach ([$here, $elsewhere] as $airport) {
        Expense::factory()->create([
            'airline_id'     => $airline->id,
            'ref_model_type' => Airport::class,
            'ref_model_id'   => $airport->id,
        ]);
    }

    $expenses = app(FinanceService::class)
        ->getExpensesForType(ExpenseType::FLIGHT, $airline->id, Airport::class, $here->id);

    expect($expenses->pluck('ref_model_id')->all())->toBe([$here->id]);
});

test('pirep finances', function (): void {
    $journalQuery = app(JournalTransactionQuery::class);
    $fareSvc = app(FareService::class);
    $pirepSvc = app(PirepService::class);

    [$user, $pirep, $fares] = createFullPirep();
    $user->airline->initJournal(setting('units.currency', 'USD'));

    // Override the fares
    $fareTotal = 0;
    $fareCounts = [];
    foreach ($fares as $fare) {
        $fareCounts[] = new PirepFare([
            'fare_id' => $fare->id,
            'count'   => 10,
        ]);

        $fareTotal += $fare->price * 100;
    }

    $fareSvc->saveToPirep($pirep, $fareCounts);

    // This should process all of the
    $pirep = $pirepSvc->accept($pirep);

    $transactions = $journalQuery->build($pirep);

    /** @var Money $credits */
    $credits = $transactions['credits'];

    /** @var Money $credits */
    $debits = $transactions['debits'];

    // $this->assertCount(9, $transactions['transactions']);
    expect($credits->getValue())->toEqual(3020);
    expect($debits->getValue())->toEqual(2050.4);

    // Check that all the different transaction types are there
    // test by the different groups that exist
    $transaction_tags = [
        'fuel'            => 1,
        'airport'         => 1,
        'expense'         => 1,
        'subfleet'        => 2,
        'fare'            => 3,
        'ground_handling' => 2,
        'pilot_pay'       => 2, // debit on the airline, credit to the pilot
    ];

    foreach ($transaction_tags as $type => $count) {
        $find = $transactions['transactions']->where('tags', $type);
        expect($find->count())->toEqual($count);
    }
});

/**
 * Advanced fuel only charges for the fuel uplifted on top of what the previous accepted
 * flight on the same aircraft left in the tanks. Two earlier flights on one aircraft:
 * the older leaves 40 in the tanks, the newer leaves 70. Fuel costs 10 per unit.
 *
 * @return array{0: Pirep, 1: Pirep, 2: Pirep}
 */
function createAdvancedFuelHistory(): array
{
    updateSetting('operations.advanced_fuel', true);

    [, $pirep] = createFullPirep();

    $previous = fn (string $submitted_at, int $fuel_used): Pirep => Pirep::factory()->create([
        'airline_id'     => $pirep->airline_id,
        'aircraft_id'    => $pirep->aircraft_id,
        'dpt_airport_id' => $pirep->dpt_airport_id,
        'arr_airport_id' => $pirep->arr_airport_id,
        'state'          => PirepState::ACCEPTED,
        'status'         => PirepPhase::ARRIVED,
        'submitted_at'   => $submitted_at,
        'block_fuel'     => 100,
        'fuel_used'      => $fuel_used,
    ]);

    $older = $previous('2026-10-01 10:00:00', 60);
    $newer = $previous('2026-10-01 14:00:00', 30);

    $pirep->update(['block_fuel' => 100, 'fuel_used' => 50]);

    return [$pirep->fresh(), $older, $newer];
}

function fuelDebitFor(Pirep $pirep): int
{
    app(PirepFinanceService::class)->payFuelCosts($pirep);

    return app(JournalTransactionQuery::class)->build($pirep)['transactions']
        ->where('tags', 'fuel')
        ->sole()
        ->debit;
}

test('advanced fuel charges a pending pirep against the latest accepted flight', function (): void {
    [$pirep] = createAdvancedFuelHistory();
    $pirep->update(['submitted_at' => '2026-10-01 18:00:00']);

    // 100 block fuel - 70 left by the newer flight = 30 uplifted
    expect(fuelDebitFor($pirep->fresh()))->toBe(30 * 10 * 100);
});

test('advanced fuel recalculates an accepted pirep against the flight before it', function (): void {
    [, $older, $newer] = createAdvancedFuelHistory();

    // 100 block fuel - 40 left by the older flight = 60 uplifted, ignoring the
    // newer flight itself
    expect(fuelDebitFor($newer))->toBe(60 * 10 * 100)
        // Nothing before the oldest one: the full block fuel is uplifted
        ->and(fuelDebitFor($older))->toBe(100 * 10 * 100);
});

test('advanced fuel falls back to the block on time for a pirep without submitted_at', function (): void {
    [$pirep] = createAdvancedFuelHistory();
    $pirep->update(['submitted_at' => null, 'block_on_time' => '2026-10-01 12:00:00']);

    // Landed between the two flights, so the older one is the previous flight
    expect(fuelDebitFor($pirep->fresh()))->toBe(60 * 10 * 100);
});

test('pirep finances with advanced fuel and no submitted_at', function (): void {
    updateSetting('operations.advanced_fuel', true);

    [$user, $pirep] = createFullPirep();
    $pirep->update(['submitted_at' => null]);

    app(PirepFinanceService::class)->processFinancesForPirep($pirep->fresh());

    $transactions = app(JournalTransactionQuery::class)->build($pirep);
    expect($transactions['transactions']->where('tags', 'fuel')->count())->toEqual(1);
});

test('pirep finances specific expense', function (): void {
    $journalQuery = app(JournalTransactionQuery::class);
    $fareSvc = app(FareService::class);
    $pirepSvc = app(PirepService::class);

    // Add an expense that's only for a cargo flight
    Expense::factory()->create([
        'airline_id'  => null,
        'amount'      => 100,
        'flight_type' => FlightType::SCHED_CARGO,
    ]);

    [$user, $pirep, $fares] = createFullPirep();
    $user->airline->initJournal(setting('units.currency', 'USD'));

    // Override the fares
    $fare_counts = [];
    foreach ($fares as $fare) {
        $fare_counts[] = new PirepFare([
            'fare_id' => $fare->id,
            'count'   => 10,
        ]);
    }

    $fareSvc->saveToPirep($pirep, $fare_counts);

    // This should process all of the
    $pirep = $pirepSvc->accept($pirep);

    $transactions = $journalQuery->build($pirep);

    //        $this->assertCount(9, $transactions['transactions']);
    expect($transactions['credits']->getValue())->toEqual(3020)
        ->and($transactions['debits']->getValue())->toEqual(2050.4);

    // Retrieve data from the pirep fares to make sure all of the fields were saved
    $saved_fares = PirepFare::where('pirep_id', $pirep->id)->get();
    expect($saved_fares)->toHaveCount(3);

    /** @var PirepFare $f */
    foreach ($saved_fares as $f) {
        /** @var Fare $original_fare */
        $original_fare = $fares->where('code', $f->code)->first();

        expect($f->price)->toEqual($original_fare->price)
            ->and($f->cost)->toEqual($original_fare->cost)
            ->and($f->capacity)->toEqual($original_fare->capacity)
            ->and($f->type)->toEqual($original_fare->type);
    }

    // Check that all the different transaction types are there
    // test by the different groups that exist
    $transaction_tags = [
        'fuel'            => 1,
        'airport'         => 1,
        'expense'         => 1,
        'subfleet'        => 2,
        'fare'            => 3,
        'ground_handling' => 2,
        'pilot_pay'       => 2, // debit on the airline, credit to the pilot
    ];

    foreach ($transaction_tags as $type => $count) {
        $find = $transactions['transactions']->where('tags', $type);
        expect($find->count())->toEqual($count);
    }

    // Add a new PIREP;
    $pirep2 = Pirep::factory()->create([
        'flight_number'  => 100,
        'flight_type'    => FlightType::SCHED_CARGO,
        'dpt_airport_id' => $pirep->dpt_airport_id,
        'arr_airport_id' => $pirep->arr_airport_id,
        'user_id'        => $user->id,
        'airline_id'     => $user->airline_id,
        'aircraft_id'    => $pirep->aircraft_id,
        'source'         => PirepSource::ACARS,
        'flight_time'    => 120,
        'block_fuel'     => 10,
        'fuel_used'      => 9,
    ]);

    // Override the fares
    $fare_counts = [];
    foreach ($fares as $fare) {
        $fare_counts[] = new PirepFare([
            'fare_id' => $fare->id,
            'count'   => 10,
        ]);
    }

    $fareSvc->saveToPirep($pirep2, $fare_counts);
    $pirep2 = $pirepSvc->accept($pirep2);

    // Retrieve data from the pirep fares to make sure all of the fields were saved
    $saved_fares = PirepFare::where('pirep_id', $pirep2->id)->get();
    expect($saved_fares)->toHaveCount(3);

    $transactions = $journalQuery->build($pirep2);
    expect($transactions['credits']->getValue())->toEqual(3020)
        ->and($transactions['debits']->getValue())->toEqual(2150.4);

    // Check that all the different transaction types are there
    // test by the different groups that exist
    $transaction_tags = [
        'fuel'            => 1,
        'airport'         => 1,
        'expense'         => 2,
        'subfleet'        => 2,
        'fare'            => 3,
        'ground_handling' => 2,
        'pilot_pay'       => 2, // debit on the airline, credit to the pilot
    ];

    foreach ($transaction_tags as $type => $count) {
        $find = $transactions['transactions']->where('tags', $type);
        expect($find->count())->toEqual($count);
    }
});

test('pirep finances expenses multi airline', function (): void {
    $airline = Airline::factory()->create();

    /** @var JournalTransactionQuery $journalQuery */
    $journalQuery = app(JournalTransactionQuery::class);

    // Add an expense that's only for a cargo flight
    Expense::factory()->create(
        [
            'airline_id'  => null,
            'amount'      => 100,
            'flight_type' => FlightType::SCHED_CARGO,
        ]
    );

    [$user, $pirep, $fares] = createFullPirep();
    $user->airline->initJournal(setting('units.currency', 'USD'));

    Expense::factory()->create(
        [
            'airline_id'  => $user->airline->id,
            'amount'      => 100,
            'flight_type' => FlightType::SCHED_CARGO,
        ]
    );

    Expense::factory()->create(
        [
            'airline_id'  => $airline->id,
            'amount'      => 100,
            'flight_type' => FlightType::SCHED_CARGO,
        ]
    );

    // There shouldn't be an expense from this subfleet
    $subfleet = Subfleet::factory()->create();
    Expense::factory()->create([
        'airline_id'     => null,
        'amount'         => 100,
        'ref_model_type' => Subfleet::class,
        'ref_model_id'   => $subfleet->id,
    ]);

    // Override the fares
    $fare_counts = [];
    foreach ($fares as $fare) {
        $fare_counts[] = new PirepFare([
            'fare_id' => $fare->id,
            'price'   => $fare->price,
            'count'   => 10,
        ]);
    }

    $fareSvc = app(FareService::class);
    $pirepSvc = app(PirepService::class);

    $fareSvc->saveToPirep($pirep, $fare_counts);

    // This should process all of the
    $pirep = $pirepSvc->accept($pirep);

    $transactions = $journalQuery->build($pirep);

    // Check that all the different transaction types are there
    // test by the different groups that exist
    $transaction_tags = [
        'fuel'            => 1,
        'airport'         => 1,
        'expense'         => 1,
        'subfleet'        => 2,
        'fare'            => 3,
        'ground_handling' => 2,
        'pilot_pay'       => 2, // debit on the airline, credit to the pilot
    ];

    foreach ($transaction_tags as $type => $count) {
        $find = $transactions['transactions']->where('tags', $type);
        expect($find->count())->toEqual($count, $type);
    }

    //        $this->assertCount(9, $transactions['transactions']);
    expect($transactions['credits']->getValue())->toEqual(3020)
        ->and($transactions['debits']->getValue())->toEqual(2050.4);
});

test('pirep expenses nightly', function (): void {
    $journalQuery = app(JournalTransactionQuery::class);
    $pirepSvc = app(PirepService::class);

    $airline = Airline::factory()->create();
    $airline->initJournal(setting('units.currency', 'USD'));

    $airline2 = Airline::factory()->create();
    $airline2->initJournal(setting('units.currency', 'USD'));

    Expense::factory()->create([
        'airline_id' => null,
        'type'       => ExpenseType::DAILY,
    ]);

    Expense::factory()->create([
        'airline_id' => $airline->id,
        'type'       => ExpenseType::DAILY,
    ]);

    Expense::factory()->create([
        'airline_id' => $airline2->id,
        'type'       => ExpenseType::DAILY,
    ]);

    Expense::factory()->create([
        'airline_id' => null,
        'type'       => ExpenseType::DAILY,
    ]);

    /*
     * Test the subfleet class
     */
    $subfleet = Subfleet::factory()->create();
    $subfleet2 = Subfleet::factory()->create();

    $financeSvc = app(FinanceService::class);

    $exp = Expense::factory()->make([
        'airline_id' => null,
        'type'       => ExpenseType::DAILY,
    ]);

    $financeSvc->addExpense($exp->toArray(), $subfleet);

    [$user, $pirep, $fares] = createFullPirep();
    $pirep = $pirepSvc->accept($pirep);

    // Sanity-check pre-state: no DAILY expense transactions should exist
    // on either airline's journal before processExpenses runs. Count via
    // journal_id directly because processExpenses posts with
    // ref_model = Expense, not = Airline.
    $airline->refresh();
    $airline2->refresh();
    expect($airline->journal->transactions()->count())->toBe(0)
        ->and($airline2->journal->transactions()->count())->toBe(0);

    /** @var RecurringFinanceService $recurringFService */
    $recurringFService = app(RecurringFinanceService::class);
    $recurringFService->processExpenses(ExpenseType::DAILY);

    // After processExpenses, each airline's journal should have received
    // at least one DAILY expense (their own + any null-airline ones,
    // which apply to every airline).
    expect($airline->journal->transactions()->count())->toBeGreaterThan(0)
        ->and($airline2->journal->transactions()->count())->toBeGreaterThan(0);
});

test('daily expenses are applied', function (): void {
    Carbon::setTestNow(now());

    /** @var Airline $airline */
    $airline = Airline::factory()->create();
    $airline->initJournal(setting('units.currency', 'USD'));
    $airline->refresh();

    /** @var Airline $airline2 */
    $airline2 = Airline::factory()->create();
    $airline2->initJournal(setting('units.currency', 'USD'));
    $airline2->refresh();

    $expense = Expense::factory()->create([
        'airline_id' => null,
        'type'       => ExpenseType::DAILY,
    ]);
    $expense->refresh();

    /** @var RecurringFinanceService $recurringFService */
    $recurringFService = app(RecurringFinanceService::class);
    $recurringFService->processExpenses();

    $this->assertDatabaseHas('journal_transactions', [
        'journal_id'     => $airline->journal->id,
        'ref_model_type' => Expense::class,
        'ref_model_id'   => $expense->id,
        'debit'          => Money::createFromAmount($expense->amount)->toAmount(),
    ]);
    $this->assertDatabaseHas('journal_transactions', [
        'journal_id'     => $airline2->journal->id,
        'ref_model_type' => Expense::class,
        'ref_model_id'   => $expense->id,
        'debit'          => Money::createFromAmount($expense->amount)->toAmount(),
    ]);
});

test('get all airline transactions between loads journals in one query', function (): void {
    Airline::factory()->create(['icao' => 'BBBBB', 'iata' => 'BB']);
    Airline::factory()->create(['icao' => 'AAAAA', 'iata' => 'AA']);

    DB::flushQueryLog();
    DB::enableQueryLog();

    app(FinanceService::class)->getAllAirlineTransactionsBetween(now()->format('Y-m'));

    $journalQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $query): bool => preg_match('/\bfrom\s+[`"]?journals[`"]?\b/i', $query) === 1)
        ->values();

    expect($journalQueries)->toHaveCount(1);
});

test('an expense with cents saved in the admin is charged in full', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
    [, $pirep] = createFullPirep();
    $pirep->aircraft->subfleet->update(['ground_handling_multiplier' => 150]);

    $page = Livewire::test(ManageExpenses::class);
    foreach (['Plain' => false, 'Handling' => true] as $name => $multiplier) {
        $page->callAction('create', ['name' => $name, 'amount' => '1.50', 'type' => ExpenseType::FLIGHT, 'multiplier' => $multiplier, 'active' => true])
            ->assertHasNoFormErrors();
    }

    app(PirepFinanceService::class)->payExpensesForPirep($pirep->refresh());

    $charged = fn (string $name) => JournalTransaction::where('memo', 'Expense: '.$name)->value('debit');

    expect((int) $charged('Plain'))->toBe(150)
        ->and((int) $charged('Handling'))->toBe(225);
});

/**
 * Post a PIREP's finances and return its rows, in the order they were posted
 */
function financeRows(Pirep $pirep): Collection
{
    app(PirepFinanceService::class)->processFinancesForPirep($pirep->fresh());

    return JournalTransaction::where('ref_model_id', $pirep->id)->get()
        ->map(fn (JournalTransaction $row): array => [
            'journal' => $row->journal_id,
            'memo'    => $row->memo,
            'credit'  => $row->getRawOriginal('credit'),
            'debit'   => $row->getRawOriginal('debit'),
            'group'   => $row->transaction_group,
            'tags'    => $row->tags,
        ])
        ->sortBy(fn (array $row): string => implode('|', $row))
        ->values();
}

test('a listener can remove, change and add pirep costs', function (): void {
    [, $pirep] = createFullPirep();

    $listener = new class()
    {
        public function handle(FilterPirepExpenses $hook): array
        {
            $lines = [new PirepFinanceLine('acme.fee', Money::createFromAmount(5), 'Acme fee', 'Acme', 'expense')];

            foreach ($hook->value as $line) {
                if ($line->key === 'ground_handling.departure') {
                    $line = $line->withAmount(Money::createFromAmount(3));
                }

                if ($line->key !== 'fuel') {
                    $lines[] = $line;
                }
            }

            return $lines;
        }
    };
    Hooks::listen(FilterPirepExpenses::class, $listener::class);

    $rows = financeRows($pirep);

    expect($rows->where('tags', 'fuel'))->toBeEmpty()
        ->and((int) $rows->firstWhere('memo', 'Ground Handling (Departure)')['debit'])->toBe(300)
        ->and((int) $rows->firstWhere('memo', 'Ground Handling (Arrival)')['debit'])->toBe(1000)
        ->and((int) $rows->firstWhere('memo', 'Acme fee')['debit'])->toBe(500)
        ->and(financeRows($pirep)->all())->toBe($rows->all());
});

test('a listener can remove the cost of a fare and add income', function (): void {
    [, $pirep] = createFullPirep();
    PirepFare::create(['pirep_id' => $pirep->id, 'code' => 'Y1', 'count' => 2, 'price' => 100, 'cost' => 50, 'type' => FareType::PASSENGER]);
    PirepFare::create(['pirep_id' => $pirep->id, 'code' => 'Y2', 'count' => 1, 'price' => 100, 'cost' => 50, 'type' => FareType::PASSENGER]);

    $costs = new class()
    {
        public function handle(FilterPirepExpenses $hook): array
        {
            return array_filter($hook->value, fn (PirepFinanceLine $line): bool => $line->key !== 'fare.Y1');
        }
    };
    $income = new class()
    {
        public function handle(FilterPirepIncome $hook): array
        {
            return [...$hook->value, new PirepFinanceLine('acme.cargo', Money::createFromAmount(7), 'Acme cargo', 'Acme', 'additional-sales')];
        }
    };
    Hooks::listen(FilterPirepExpenses::class, $costs::class);
    Hooks::listen(FilterPirepIncome::class, $income::class);

    $rows = financeRows($pirep);
    $fares = $rows->where('tags', 'fare');
    $amounts = fn (array $row): array => [(int) $row['credit'], $row['debit'] === null ? null : (int) $row['debit']];

    expect($fares)->toHaveCount(2)
        ->and($amounts($fares->first(fn (array $row): bool => str_contains($row['memo'], 'Y1'))))->toBe([20000, null])
        ->and($amounts($fares->first(fn (array $row): bool => str_contains($row['memo'], 'Y2'))))->toBe([10000, 5000])
        ->and($amounts($rows->firstWhere('memo', 'Acme cargo')))->toBe([700, null]);
});

test('a changed pilot pay line changes what the airline pays and the pilot gets', function (): void {
    [$user, $pirep] = createFullPirep();

    $listener = new class()
    {
        public function handle(FilterPirepExpenses $hook): array
        {
            return array_map(
                fn (PirepFinanceLine $line): PirepFinanceLine => $line->key === 'pilot_pay' ? $line->withAmount(Money::createFromAmount(42)) : $line,
                $hook->value,
            );
        }
    };
    Hooks::listen(FilterPirepExpenses::class, $listener::class);

    $pay = financeRows($pirep)->where('tags', 'pilot_pay');

    expect($pay)->toHaveCount(2)
        ->and((int) $pay->firstWhere('journal', $pirep->airline->journal->id)['debit'])->toBe(4200)
        ->and((int) $pay->firstWhere('journal', $user->fresh()->journal->id)['credit'])->toBe(4200);
});

test('a direct pay call still books its rows', function (): void {
    [$user, $pirep] = createFullPirep();
    PirepFare::create(['pirep_id' => $pirep->id, 'code' => 'Y1', 'count' => 2, 'price' => 100, 'cost' => 50, 'type' => FareType::PASSENGER]);

    app(PirepFinanceService::class)->payFaresForPirep($pirep);
    app(PirepFinanceService::class)->payPilotForPirep($pirep);

    $rows = JournalTransaction::where('ref_model_id', $pirep->id)->get();
    $fare = $rows->where('tags', 'fare')->sole();
    $pay = $rows->where('tags', 'pilot_pay');

    expect([(int) $fare->getRawOriginal('credit'), (int) $fare->getRawOriginal('debit')])->toBe([20000, 10000])
        ->and($pay)->toHaveCount(2)
        ->and($pay->pluck('journal_id')->sort()->values()->all())
        ->toBe(collect([$pirep->airline->journal->id, $user->fresh()->journal->id])->sort()->values()->all());
});

test('income stays with the airline when the pilot pays the cost with the same key', function (): void {
    [, $pirep] = createFullPirep();
    PirepFare::create(['pirep_id' => $pirep->id, 'code' => 'Y1', 'count' => 2, 'price' => 100, 'cost' => 50, 'type' => FareType::PASSENGER]);

    $listener = new class()
    {
        public function handle(FilterPirepExpenses $hook): array
        {
            return array_map(
                fn (PirepFinanceLine $line): PirepFinanceLine => $line->key === 'fare.Y1'
                    ? new PirepFinanceLine($line->key, $line->amount(), $line->memo, $line->group, $line->tag, chargeToUser: true)
                    : $line,
                $hook->value,
            );
        }
    };
    Hooks::listen(FilterPirepExpenses::class, $listener::class);

    $fares = financeRows($pirep)->where('tags', 'fare');

    expect((int) $fares->firstWhere('journal', $pirep->airline->journal->id)['credit'])->toBe(20000)
        ->and($fares->firstWhere('journal', $pirep->user->journal->id)['credit'])->toBeNull();
});

test('a filed pirep is recalculated at the prices it was filed at', function (): void {
    [$user, $pirep] = createFullPirep();
    $expense = Expense::factory()->create(['airline_id' => null, 'amount' => 25, 'type' => ExpenseType::FLIGHT]);
    $pirep->update(['state' => PirepState::PENDING]);
    app(PirepService::class)->submit($pirep->fresh());
    $filed = financeRows($pirep);

    $pirep->dpt_airport->update(['fuel_jeta_cost' => 99, 'ground_handling_cost' => 99]);
    $pirep->aircraft->subfleet->update(['cost_block_hour' => 99]);

    $user->rank->update(['acars_base_pay_rate' => 99]);
    $expense->delete();

    expect(financeRows($pirep))->toEqual($filed)
        ->and($filed->pluck('memo'))->toContain('Expense: '.$expense->name);
});

test('staff change a stored price or the arrival airport and the rows follow', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    [, $pirep] = createFullPirep();
    $pirep->update(['state' => PirepState::PENDING]);
    app(PirepArchiveService::class)->save($pirep->fresh());

    Livewire::test(ViewPirep::class, ['record' => $pirep->id])
        ->callAction('editPrices', ['fuel' => 20])
        ->assertHasNoFormErrors();

    expect(financeRows($pirep)->firstWhere('group', 'Fuel')['debit'])->toEqual(18000);

    $airport = Airport::factory()->create(['ground_handling_cost' => 77]);
    Livewire::test(EditPirep::class, ['record' => $pirep->id])
        ->fillForm(['arr_airport_id' => $airport->id, 'flight_number' => 100])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(financeRows($pirep)->firstWhere('memo', 'Ground Handling (Arrival)')['debit'])->toEqual(7700);

    Livewire::test(EditPirep::class, ['record' => $pirep->id])
        ->fillForm(['aircraft_id' => null, 'flight_number' => 100])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertDispatched('save-bar-saved');
});

test('a pirep without stored prices takes the prices of its first calculation', function (): void {
    [, $pirep] = createFullPirep();
    $first = financeRows($pirep);

    $pirep->dpt_airport->update(['fuel_jeta_cost' => 99]);

    expect(financeRows($pirep))->toEqual($first);
});

test('a flight that promotes its pilot is paid at the rank held at filing', function (bool $autoAccept): void {
    [$user, $pirep] = createFullPirep();
    $user->rank->update(['hours' => 0, 'auto_promote' => true, 'auto_approve_acars' => $autoAccept]);
    $user->update(['auto_accept_pireps' => false]);

    $next = Rank::factory()->create(['hours' => 1, 'auto_promote' => true, 'acars_base_pay_rate' => 99]);
    $pirep->update(['state' => PirepState::PENDING]);

    app(PirepService::class)->submit($pirep->fresh());
    if (!$autoAccept) {
        app(PirepService::class)->accept($pirep->fresh());
    }

    $pay = JournalTransaction::where(['ref_model_id' => $pirep->id, 'journal_id' => $user->fresh()->journal->id, 'tags' => 'pilot_pay'])->sole();

    expect($user->fresh()->rank_id)->toBe($next->id)
        ->and((int) $pay->getRawOriginal('credit'))->toBe(2000);
})->with(['auto accepted' => true, 'accepted by staff' => false]);

test('a pilot edit of a pending pirep takes the prices again when the arrival airport changes', function (): void {
    [, $pirep] = createFullPirep();
    $pirep->update(['state' => PirepState::PENDING]);
    app(PirepArchiveService::class)->save($pirep->fresh());
    $edit = fn (array $input = []): string => app(SaveManualPirep::class)
        ->update($pirep->fresh(), ['hours' => 2, 'minutes' => 0, 'block_fuel' => 10, 'fuel_used' => 9, ...$input], 'save');
    $arrivalHandling = fn (): mixed => financeRows($pirep)->firstWhere('memo', 'Ground Handling (Arrival)')['debit'];

    $pirep->arr_airport->update(['ground_handling_cost' => 50]);
    $edit();

    expect($arrivalHandling())->toEqual(1000);

    $edit(['arr_airport_id' => Airport::factory()->create(['ground_handling_cost' => 77])->id]);

    expect($arrivalHandling())->toEqual(7700);

    $edit(['flight_id' => Flight::factory()->create(['pilot_pay' => 1000])->id]);

    expect(financeRows($pirep)->where('tags', 'pilot_pay')->max('credit'))->toEqual(100000);
});

/**
 * A PIREP filed with one expense of 6.50 per $unit: 78 t, 12 passengers, 120 minutes
 */
function pirepWithRate(ExpenseUnit $unit, array $attributes = []): Pirep
{
    [, $pirep] = createFullPirep();
    $pirep->aircraft->update(['mtow' => Mass::make(78000, 'kg')]);
    PirepFare::create(['pirep_id' => $pirep->id, 'code' => 'Y', 'count' => 12, 'price' => 0, 'cost' => 0, 'type' => FareType::PASSENGER]);
    PirepFare::create(['pirep_id' => $pirep->id, 'code' => 'C', 'count' => 500, 'price' => 0, 'cost' => 0, 'type' => FareType::CARGO]);
    Expense::factory()->create(['name' => 'Rate', 'amount' => 6.5, 'charged_per' => $unit, ...$attributes]);

    return fileAgain($pirep);
}

/**
 * Store today's prices for the PIREP, as filing it does
 */
function fileAgain(Pirep $pirep): Pirep
{
    $pirep->update(['state' => PirepState::PENDING]);
    app(PirepArchiveService::class)->save($pirep->fresh());

    return $pirep->fresh();
}

/**
 * The posted row of that expense
 */
function rateRow(Pirep $pirep): ?array
{
    return financeRows($pirep)->first(fn (array $row): bool => str_contains((string) $row['memo'], 'Rate'));
}

test('an expense is charged per its unit', function (ExpenseUnit $unit, int $cents, string $memo): void {
    $row = rateRow(pirepWithRate($unit));

    expect((int) $row['debit'])->toBe($cents)
        ->and($row['memo'])->toBe($memo);
})->with([
    'flat'      => [ExpenseUnit::FLIGHT, 650, 'Expense: Rate'],
    'tonne'     => [ExpenseUnit::TONNE, 50700, 'Expense: Rate: 78 t × 6.50'],
    'passenger' => [ExpenseUnit::PASSENGER, 7800, 'Expense: Rate: 12 pax × 6.50'],
    'minute'    => [ExpenseUnit::MINUTE, 78000, 'Expense: Rate: 120 min × 6.50'],
]);

test('a rate works on an airport, a subfleet and an aircraft', function (string $model): void {
    [, $pirep] = createFullPirep();
    $pirep->aircraft->update(['mtow' => Mass::make(78000, 'kg')]);
    Expense::factory()->create([
        'name'           => 'Rate',
        'amount'         => 6.5,
        'charged_per'    => ExpenseUnit::TONNE,
        'ref_model_type' => $model,
        'ref_model_id'   => match ($model) {
            Airport::class  => $pirep->arr_airport_id,
            Subfleet::class => $pirep->aircraft->subfleet_id,
            default         => $pirep->aircraft_id,
        },
    ]);

    $row = rateRow(fileAgain($pirep));

    expect((int) $row['debit'])->toBe(50700)
        ->and($row['memo'])->toEndWith(': 78 t × 6.50');
})->with([Airport::class, Subfleet::class, Aircraft::class]);

test('the subfleet multiplier applies to a rate', function (): void {
    $pirep = pirepWithRate(ExpenseUnit::TONNE, ['multiplier' => true]);
    $pirep->aircraft->subfleet->update(['ground_handling_multiplier' => 150]);

    $row = rateRow(fileAgain($pirep));

    expect((int) $row['debit'])->toBe(76050)
        ->and($row['memo'])->toEndWith('78 t × 9.75');
});

test('a rate with nothing to count posts no row', function (ExpenseUnit $unit): void {
    $pirep = pirepWithRate($unit);
    $pirep->aircraft->update(['mtow' => null]);
    $pirep->update(['flight_time' => 0]);
    PirepFare::where(['pirep_id' => $pirep->id, 'code' => 'Y'])->delete();

    expect(rateRow(fileAgain($pirep)))->toBeNull();
})->with([ExpenseUnit::TONNE, ExpenseUnit::PASSENGER, ExpenseUnit::MINUTE]);

test('a missing mtow can be added and recalculated', function (): void {
    $pirep = pirepWithRate(ExpenseUnit::TONNE);
    $pirep->aircraft->update(['mtow' => null]);
    $pirep = fileAgain($pirep);

    expect(rateRow($pirep))->toBeNull();

    $pirep->aircraft->update(['mtow' => Mass::make(78000, 'kg')]);

    expect((int) rateRow($pirep)['debit'])->toBe(50700);
});

test('a corrected flight time is charged at the filed rate', function (): void {
    $pirep = pirepWithRate(ExpenseUnit::MINUTE);
    Expense::where('name', 'Rate')->firstOrFail()->update(['amount' => 99, 'charged_per' => ExpenseUnit::TONNE]);
    $pirep->update(['flight_time' => 60]);

    $row = rateRow($pirep);

    expect((int) $row['debit'])->toBe(39000)
        ->and($row['memo'])->toEndWith('60 min × 6.50');
});

test('a new aircraft is charged on its own mtow', function (): void {
    $pirep = pirepWithRate(ExpenseUnit::TONNE);
    $other = Aircraft::where('subfleet_id', $pirep->aircraft->subfleet_id)->whereKeyNot($pirep->aircraft_id)->firstOrFail();
    $other->update(['mtow' => Mass::make(10000, 'kg')]);

    $pirep->update(['aircraft_id' => $other->id]);
    app(PirepFinanceService::class)->retakePrices($pirep);

    expect((int) rateRow($pirep)['debit'])->toBe(6500);
});

test('prices stored before rates stay flat', function (): void {
    $pirep = pirepWithRate(ExpenseUnit::FLIGHT);
    $archive = PirepArchive::findOrFail($pirep->id);
    $prices = $archive->finances;
    unset($prices['mtow']);
    foreach (['expenses', 'airport_expenses'] as $list) {
        $prices[$list] = array_map(fn (array $expense): array => Arr::except($expense, 'charged_per'), $prices[$list]);
    }
    $archive->update(['finances' => $prices]);

    $row = rateRow($pirep);

    expect((int) $row['debit'])->toBe(650)
        ->and($row['memo'])->toBe('Expense: Rate');
});

test('an addon expense can use a rate', function (): void {
    [, $pirep] = createFullPirep();
    Event::listen(ExpensesEvent::class, fn (): array => [
        new Expense(['name' => 'Addon', 'amount' => 2, 'charged_per' => ExpenseUnit::MINUTE]),
        new Expense(['name' => 'Plain', 'amount' => 2]),
    ]);

    $rows = financeRows($pirep);

    expect((int) $rows->firstWhere('memo', 'Expense: Addon: 120 min × 2.00')['debit'])->toBe(24000)
        ->and((int) $rows->firstWhere('memo', 'Expense: Plain')['debit'])->toBe(200);
});

test('the admin saves a rate and a daily expense goes back to flat', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();

    $page = Livewire::test(ManageExpenses::class)
        ->callAction('create', ['name' => 'Landing fee', 'amount' => '6.50', 'type' => ExpenseType::FLIGHT, 'charged_per' => ExpenseUnit::TONNE, 'active' => true])
        ->assertHasNoFormErrors();

    $expense = Expense::where('name', 'Landing fee')->firstOrFail();
    expect($expense->charged_per)->toBe(ExpenseUnit::TONNE);

    $page->callAction(TestAction::make('edit')->table($expense), ['type' => ExpenseType::DAILY])
        ->assertHasNoFormErrors();

    expect($expense->refresh()->type)->toBe(ExpenseType::DAILY)
        ->and($expense->charged_per)->toBe(ExpenseUnit::FLIGHT);
});

test('the unit only shows for a flight expense', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();

    Livewire::test(ManageExpenses::class)
        ->mountAction('create')
        ->fillForm(['type' => ExpenseType::FLIGHT])
        ->assertFormFieldVisible('charged_per')
        ->fillForm(['type' => ExpenseType::DAILY])
        ->assertFormFieldHidden('charged_per');
});

test('an airport expense can have a rate', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
    $airport = Airport::factory()->create();

    Livewire::test(ExpensesRelationManager::class, ['ownerRecord' => $airport, 'pageClass' => EditAirport::class])
        ->callAction(TestAction::make('create')->table(), ['name' => 'Terminal fee', 'amount' => '12', 'type' => ExpenseType::FLIGHT, 'charged_per' => ExpenseUnit::PASSENGER])
        ->assertHasNoFormErrors();

    expect($airport->expenses()->firstOrFail()->charged_per)->toBe(ExpenseUnit::PASSENGER);
});

test('saving the price editor keeps the unit', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $pirep = pirepWithRate(ExpenseUnit::TONNE);
    $i = collect(PirepArchive::findOrFail($pirep->id)->finances['expenses'])->search(fn (array $expense): bool => $expense['memo'] === 'Expense: Rate');

    Livewire::test(ViewPirep::class, ['record' => $pirep->id])
        ->mountAction('editPrices')
        ->assertFormFieldExists('expenses.'.$i.'.amount', fn (TextInput $field): bool => $field->getLabel() === 'Expense: Rate (charged per: Tonne of MTOW)')
        ->set('mountedActions.0.data.expenses.'.$i.'.amount', 10)
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $row = rateRow($pirep);

    expect((int) $row['debit'])->toBe(78000)
        ->and($row['memo'])->toEndWith('78 t × 10.00');
});

test('staff can correct the mtow stored with a pirep', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $pirep = pirepWithRate(ExpenseUnit::TONNE);

    Livewire::test(ViewPirep::class, ['record' => $pirep->id])
        ->mountAction('editPrices')
        ->set('mountedActions.0.data.mtow', 70)
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect((int) rateRow($pirep)['debit'])->toBe(45500);
});

test('the memo of a rate shows the numbers that were charged', function (): void {
    $pirep = pirepWithRate(ExpenseUnit::TONNE, ['amount' => 9.1, 'multiplier' => true]);
    $pirep->aircraft->update(['mtow' => Mass::make(79016, 'kg')]);
    $pirep->aircraft->subfleet->update(['ground_handling_multiplier' => 95]);

    $row = rateRow(fileAgain($pirep));

    // 79.016 × 8.645 = 683.09; with both rounded to cents it would read 683.53
    expect((int) $row['debit'])->toBe(68309)
        ->and($row['memo'])->toEndWith('79.016 t × 8.645');
});

test('the tables only show a unit for a flight expense', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
    $airport = Airport::factory()->create();
    $on = ['ref_model_type' => Airport::class, 'ref_model_id' => $airport->id];
    $flight = Expense::factory()->create(['charged_per' => ExpenseUnit::TONNE, ...$on]);
    $monthly = Expense::factory()->create(['type' => ExpenseType::MONTHLY, ...$on]);

    foreach ([Livewire::test(ManageExpenses::class), Livewire::test(ExpensesRelationManager::class, ['ownerRecord' => $airport, 'pageClass' => EditAirport::class])] as $table) {
        $table->assertTableColumnStateSet('charged_per', ExpenseUnit::TONNE, $flight)
            ->assertTableColumnStateSet('charged_per', null, $monthly);
    }
});

test('an mtow saved as zero charges nothing', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $pirep = pirepWithRate(ExpenseUnit::TONNE);

    Livewire::test(ViewPirep::class, ['record' => $pirep->id])
        ->mountAction('editPrices')
        ->set('mountedActions.0.data.mtow', 0)
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect(rateRow($pirep))->toBeNull();
});

test('staff can enter an mtow the aircraft did not have, or leave it blank', function (?int $mtow, ?int $cents): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $pirep = pirepWithRate(ExpenseUnit::TONNE);
    $pirep->aircraft->update(['mtow' => null]);
    $pirep = fileAgain($pirep);

    Livewire::test(ViewPirep::class, ['record' => $pirep->id])
        ->mountAction('editPrices')
        ->assertFormFieldVisible('mtow')
        ->set('mountedActions.0.data.mtow', $mtow)
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $row = rateRow($pirep);

    expect($row === null ? null : (int) $row['debit'])->toBe($cents);
})->with(['entered' => [70, 45500], 'blank' => [null, null]]);

test('a weight is charged by the whole kilogram its memo shows', function (): void {
    $pirep = pirepWithRate(ExpenseUnit::TONNE, ['amount' => 100]);
    $pirep->aircraft->update(['mtow' => 174200]);

    $row = rateRow(fileAgain($pirep));

    // 174,200 lbs is 79.01579 t
    expect((int) $row['debit'])->toBe(790160)
        ->and($row['memo'])->toEndWith('79.016 t × 100.00');
});
