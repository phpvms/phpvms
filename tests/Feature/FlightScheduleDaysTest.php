<?php

declare(strict_types=1);

use App\Features\Flights\Queries\VisibleFlights;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\User;
use App\Support\Days;

beforeEach(function (): void {
    $this->travelTo('2027-01-05 12:00:00'); // a Tuesday, UTC
    updateSetting('pilots.restrict_to_company', false);
    updateSetting('operations.only_flights_from_current', false);
    updateSetting('operations.block_aircraft', false);
});

test('a flight outside its days cannot be found or bid on', function (): void {
    $user = User::factory()->create();
    apiAs($user);

    $monday = Flight::factory()->create(['days' => Days::MONDAY]);
    $tuesday = Flight::factory()->create(['days' => Days::TUESDAY]);
    $unscheduled = Flight::factory()->create(['days' => null]);

    expect(collect($this->get('/api/flights')->json('data'))->pluck('id')->all())
        ->toEqualCanonicalizing([$tuesday->id, $unscheduled->id])
        ->and($this->get('/api/flights/search?flight_id='.$monday->id)->json('data'))->toBe([]);

    $this->put('/api/user/bids', ['flight_id' => $monday->id])->assertClientError();
    expect(Bid::query()->count())->toBe(0);

    updateSetting('operations.hide_flights_outside_days', false);

    expect(collect($this->get('/api/flights')->json('data'))->pluck('id')->all())->toContain($monday->id);
    $this->put('/api/user/bids', ['flight_id' => $monday->id])->assertSuccessful();
});

test('a bid placed on a scheduled day still opens its flight on other days', function (): void {
    $user = User::factory()->create();
    $flight = Flight::factory()->create(['days' => Days::MONDAY]);
    Bid::query()->create(['user_id' => $user->id, 'flight_id' => $flight->id]);

    $visible = app(VisibleFlights::class);

    expect($visible->for($user)->find($flight->id))->not->toBeNull()
        ->and($visible->for(User::factory()->create())->find($flight->id))->toBeNull();
});
