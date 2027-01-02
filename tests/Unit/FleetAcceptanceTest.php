<?php

declare(strict_types=1);

use App\Features\Fleet\Data\FleetAcceptance;
use App\Features\Fleet\Enums\FleetSource;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Subfleet;

it('shows whole and partial subfleets once, in id order', function (): void {
    $acceptance = new FleetAcceptance(FleetSource::Flight, [9, 2], [40 => 5, 41 => 5, 42 => 1]);

    expect($acceptance->shownSubfleetIds())->toBe([1, 2, 5, 9])
        ->and($acceptance->isOpen())->toBeFalse()
        ->and($acceptance->isPartial(5))->toBeTrue()
        ->and($acceptance->isPartial(2))->toBeFalse()
        ->and($acceptance->isPartial(3))->toBeFalse();
});

it('is open only for the fallback', function (): void {
    expect(new FleetAcceptance(FleetSource::Fallback)->isOpen())->toBeTrue()
        ->and(new FleetAcceptance(FleetSource::Bundle, [1])->isOpen())->toBeFalse();
});

it('accepts in memory what it accepts in a query', function (Closure $make): void {
    $airline = Airline::factory()->create();
    [$whole, $partial, $other] = Subfleet::factory()->count(3)->create(['airline_id' => $airline->id]);
    $foreign = Subfleet::factory()->create(['airline_id' => Airline::factory()->create()->id]);

    foreach ([$whole, $partial, $other, $foreign] as $subfleet) {
        Aircraft::factory()->count(2)->create(['subfleet_id' => $subfleet->id]);
    }

    $deleted = Subfleet::factory()->create(['airline_id' => $airline->id]);
    Aircraft::factory()->create(['subfleet_id' => $deleted->id]);
    $deleted->delete();

    $single = Aircraft::query()->where('subfleet_id', $partial->id)->firstOrFail();

    [$acceptance, $aircraftCount, $subfleetCount] = $make($airline, $whole, $single);

    $queried = $acceptance->constrainAircraft(Aircraft::query())->pluck('aircraft.id')->all();
    $inMemory = Aircraft::with('subfleet')->get()->filter($acceptance->accepts(...))->modelKeys();

    expect($queried)->toHaveCount($aircraftCount)
        ->and($inMemory)->toEqualCanonicalizing($queried)
        ->and($acceptance->constrainSubfleets(Subfleet::query())->count())->toBe($subfleetCount);
})->with([
    'a list' => [fn (Airline $airline, Subfleet $whole, Aircraft $single): array => [
        new FleetAcceptance(FleetSource::Flight, [$whole->id], [$single->id => $single->subfleet_id]), 3, 2,
    ]],
    'the whole fleet' => [fn (): array => [new FleetAcceptance(FleetSource::Fallback), 8, 4]],
    'one airline'     => [fn (Airline $airline): array => [
        new FleetAcceptance(FleetSource::Fallback, airlineId: $airline->id), 6, 3,
    ]],
]);

it('keeps its alternatives inside the conditions already on the query', function (): void {
    [$listed, $alsoListed] = Aircraft::factory()->count(2)->create();

    $acceptance = new FleetAcceptance(FleetSource::Flight, [$listed->subfleet_id], [$alsoListed->id => $alsoListed->subfleet_id]);

    expect($acceptance->constrainAircraft(Aircraft::query()->whereKey($listed->id))->pluck('aircraft.id')->all())
        ->toBe([$listed->id]);
});

it('keeps only the booked aircraft of a subfleet from another airline', function (): void {
    $airline = Airline::factory()->create();
    $own = Subfleet::factory()->create(['airline_id' => $airline->id]);
    $foreign = Subfleet::factory()->create(['airline_id' => Airline::factory()->create()->id]);

    foreach ([$own, $foreign] as $subfleet) {
        Aircraft::factory()->count(2)->create(['subfleet_id' => $subfleet->id]);
    }

    $booked = $foreign->aircraft->first();
    $ownAirline = new FleetAcceptance(FleetSource::Fallback, airlineId: $airline->id);
    $anyAirline = new FleetAcceptance(FleetSource::Fallback);

    expect($ownAirline->aircraftOf($foreign, $booked->id)->modelKeys())->toBe([$booked->id])
        ->and($ownAirline->aircraftOf($own))->toHaveCount(2)
        ->and($anyAirline->aircraftOf($foreign, $booked->id))->toHaveCount(2);
});
