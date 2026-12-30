<?php

declare(strict_types=1);

use App\Models\Airline;
use App\Models\Airport;
use Illuminate\Support\Facades\DB;

function hub(string $icao, Airline ...$airlines): Airport
{
    $hub = Airport::factory()->create(['id' => $icao, 'icao' => $icao, 'hub' => true]);
    $hub->airlines()->attach(array_column($airlines, 'id'));

    return $hub;
}

it('offers open hubs and the hubs of the airline', function (): void {
    [$mine, $other] = Airline::factory()->count(2)->create();
    hub('KOPN');
    hub('KMIN', $mine);
    hub('KOTH', $other);
    hub('KSHR', $mine, $other);
    Airport::factory()->create(['id' => 'KNOT', 'icao' => 'KNOT', 'hub' => false]);

    expect(Airport::query()->hubFor($mine->id)->orderBy('id')->pluck('id')->all())->toBe(['KMIN', 'KOPN', 'KSHR'])
        ->and(Airport::query()->hubFor(null)->pluck('id')->all())->toBe(['KOPN'])
        ->and($mine->hubs()->orderBy('airports.id')->pluck('airports.id')->all())->toBe(['KMIN', 'KSHR']);
});

it('ignores deleted airlines but not inactive ones', function (): void {
    $deleted = Airline::factory()->create();
    $inactive = Airline::factory()->create(['active' => false]);
    hub('KDEL', $deleted);
    hub('KINA', $inactive);
    $deleted->delete();

    expect(Airport::query()->hubFor(Airline::factory()->create()->id)->pluck('id')->all())->toBe(['KDEL']);
});

it('finds the only hub of an airline', function (): void {
    [$mine, $other] = Airline::factory()->count(2)->create();
    hub('KMIN', $mine);

    expect(Airport::onlyHubFor($mine->id)?->id)->toBe('KMIN')
        ->and(Airport::onlyHubFor($other->id))->toBeNull();

    hub('KOPN');
    expect(Airport::onlyHubFor($mine->id))->toBeNull()
        ->and(Airport::onlyHubFor($other->id)?->id)->toBe('KOPN');
});

it('drops the links when an airport stops being a hub', function (): void {
    $hub = hub('KMIN', Airline::factory()->create());
    $hub->update(['name' => 'Renamed']);

    expect(DB::table('airline_hub')->count())->toBe(1);

    $hub->update(['hub' => false]);
    expect(DB::table('airline_hub')->count())->toBe(0);
});

it('does not hand old links to an airport created again', function (): void {
    hub('KMIN', Airline::factory()->create())->forceDelete();

    expect(DB::table('airline_hub')->count())->toBe(0);
});

it('drops the links of an airline deleted for good, not of one that can be restored', function (): void {
    $airline = Airline::factory()->create();
    hub('KMIN', $airline);

    $airline->delete();
    expect(DB::table('airline_hub')->count())->toBe(1);

    $airline->forceDelete();
    expect(DB::table('airline_hub')->count())->toBe(0);
});

it('keeps links to deleted airlines and hubs when the others are set', function (): void {
    [$kept, $deleted, $added] = Airline::factory()->count(3)->create();
    $hub = hub('KMIN', $kept, $deleted);
    $deleted->delete();

    $hub->syncAirlines([$added->id]);
    expect(DB::table('airline_hub')->orderBy('airline_id')->pluck('airline_id')->all())->toBe([$deleted->id, $added->id]);

    $hub->delete();
    $added->syncHubs([hub('KNEW')->id]);
    expect($added->hubs()->withTrashed()->orderBy('airports.id')->pluck('airports.id')->all())->toBe(['KMIN', 'KNEW']);
});
