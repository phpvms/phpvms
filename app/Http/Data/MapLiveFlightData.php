<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Enums\PirepPhase;
use App\Models\Pirep;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry in the live-flights map index (`GET api/map/live`). Deliberately
 * lean: identity, human-readable labels, and one position — no track points.
 * The client derives its marker source from a list of these; positions are
 * not duplicated as a GeoJSON FeatureCollection alongside them (D10).
 *
 * Reads only relations `Pirep::scopeOnLiveMap()` eager-loads (aircraft,
 * airline, arr_airport, dpt_airport, position, user, user.airline) — no lazy
 * loads under preventLazyLoading.
 */
#[TypeScript]
final class MapLiveFlightData extends Data
{
    public function __construct(
        public string $pirepId,
        public string $ident,
        public ?string $status,
        public ?string $phase,
        public ?float $progress,
        public ?MapPilotRefData $pilot,
        public ?AirlineRefData $airline,
        public ?AircraftRefData $aircraft,
        public ?AirportRefData $dptAirport,
        public ?AirportRefData $arrAirport,
        public MapPositionData $position,
    ) {}

    /**
     * Null when the pirep has no position row, so the caller can filter it
     * out of the index rather than emit null coordinates.
     */
    public static function fromModel(Pirep $p): ?self
    {
        $position = $p->position;
        if ($position === null) {
            return null;
        }

        $phase = self::resolvePhase($p);

        return new self(
            pirepId: $p->id,
            ident: $p->ident,
            status: $phase?->getLabel(),
            phase: $phase?->value,
            progress: self::progress($p),
            pilot: $p->user ? new MapPilotRefData(
                id: $p->user->id,
                name: $p->user->name,
                ident: $p->user->ident,
            ) : null,
            airline: $p->airline ? new AirlineRefData(
                icao: $p->airline->icao,
                name: $p->airline->name,
                logo: $p->airline->logo_url,
            ) : null,
            aircraft: $p->aircraft ? new AircraftRefData(
                id: $p->aircraft->id,
                registration: $p->aircraft->registration,
                name: $p->aircraft->name,
            ) : null,
            dptAirport: AirportRefData::fromModel($p->dpt_airport),
            arrAirport: AirportRefData::fromModel($p->arr_airport),
            position: new MapPositionData(
                lat: (float) $position->lat,
                lon: (float) $position->lon,
                altitude: (float) $position->altitude,
                heading: (float) $position->heading,
            ),
        );
    }

    /**
     * Flown distance comes from the position row: the PIREP's own is not kept
     * up to date in flight. Null without a planned distance.
     */
    private static function progress(Pirep $p): ?float
    {
        $planned = (float) $p->planned_distance?->internal();

        return $planned > 0 ? round((float) $p->position?->distance?->internal() / $planned * 100) : null;
    }

    /**
     * The ACARS client reports the phase on each position; `pireps.status` can stay
     * INITIATED until filing. SCH is the placeholder a prefile opens the row with, and
     * a row kept after filing still has the last phase flown, so ARR on the PIREP wins.
     * Both columns can hold codes outside the enum, so read the raw status (the
     * cast would throw) and tryFrom() each.
     */
    public static function resolvePhase(Pirep $p): ?PirepPhase
    {
        $reported = PirepPhase::tryFrom((string) $p->position?->phase);

        $status = PirepPhase::tryFrom((string) $p->getRawOriginal('status'));

        if ($status !== PirepPhase::ARRIVED && $reported !== null && $reported !== PirepPhase::SCHEDULED) {
            return $reported;
        }

        return $status;
    }
}
