<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Enums\AcarsType;
use App\Enums\AircraftState;
use App\Enums\FlightType;
use App\Enums\PirepPhase;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Events\PirepAccepted;
use App\Events\PirepCancelled;
use App\Events\PirepDiverted;
use App\Events\PirepFiled;
use App\Events\PirepPrefiled;
use App\Events\PirepRejected;
use App\Events\ProcessAward;
use App\Events\UserBidsChanged;
use App\Events\UserStatsChanged;
use App\Exceptions\AircraftInvalid;
use App\Exceptions\AircraftNotActive;
use App\Exceptions\AircraftNotAtAirport;
use App\Exceptions\AircraftNotAvailable;
use App\Exceptions\AircraftNotOnFlight;
use App\Exceptions\AircraftPermissionDenied;
use App\Exceptions\AirportNotFound;
use App\Exceptions\PirepCancelNotAllowed;
use App\Exceptions\PirepError;
use App\Exceptions\UserNotAtAirport;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\AircraftHolds\Actions\TransferAircraftHold;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Fleet\Queries\FleetResolver;
use App\Features\Pireps\Actions\ClearPirepReviewFlag;
use App\Models\Acars;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Navdata;
use App\Models\Pirep;
use App\Models\PirepArchive;
use App\Models\PirepComment;
use App\Models\PirepEvent;
use App\Models\PirepFare;
use App\Models\PirepFieldValue;
use App\Models\PirepPosition;
use App\Models\SimBrief;
use App\Models\User;
use App\Notifications\Messages\Broadcast\PirepDiverted as PirepDivertedBroadcast;
use App\Notifications\Notifiables\PublicBroadcast;
use App\Services\Finance\PirepFinanceService;
use App\Support\PirepLevelNormalizer;
use App\Support\Units\Fuel;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class PirepService extends Service
{
    public function __construct(
        private readonly AirportService $airportSvc,
        private readonly FareService $fareSvc,
        private readonly FleetResolver $fleetResolver,
        private readonly GeoService $geoSvc,
        private readonly PirepArchiveService $pirepArchiveSvc,
        private readonly PirepFinanceService $pirepFinanceSvc,
        private readonly SimBriefService $simBriefSvc,
        private readonly UserService $userSvc,
        private readonly ClearPirepReviewFlag $clearReviewFlag
    ) {}

    /**
     * Create a prefiled PIREP
     *
     * @param PirepFieldValue[] $fields
     * @param PirepFare[]       $fares
     *
     * @throws Exception
     * @throws AirportNotFound If one of the departure or arrival airports isn't found locally
     */
    public function prefile(User $user, array $attrs, array $fields = [], array $fares = []): Pirep
    {
        $attrs['user_id'] = $user->id;
        $attrs['state'] = PirepState::IN_PROGRESS;

        if (!array_key_exists('status', $attrs)) {
            $attrs['status'] = PirepPhase::INITIATED;
        }

        // Default to a scheduled passenger flight
        if (!array_key_exists('flight_type', $attrs)) {
            $attrs['flight_type'] = FlightType::SCHED_PAX;
        }

        $attrs = PirepLevelNormalizer::normalize($attrs);

        $pirep = new Pirep($attrs);

        // Check if the airports listed actually exist or not. If they're not in the local DB
        // throw an error which should bubble up to say that they don't
        if (setting('airports.allow_unadded_airports', false) === true) {
            // Same as flight creation: the lookup may store the airport under
            // the catalog's id, so the PIREP takes the id it resolved to
            // rather than the value it asked about.
            //
            // `AirportNotFound` when it resolves to nothing, rather than
            // keeping the submitted value: the lookup returns null when the
            // catalog has no such airport and when the value is too wide to
            // invent one for, and there is no foreign key on this column to
            // catch what that would otherwise write. Saving a PIREP whose
            // departure airport does not exist is the worse outcome -- the
            // relation reads null for the rest of its life.
            $dptApt = $this->airportSvc->lookupAirportIfNotFound($pirep->dpt_airport_id);
            if (!$dptApt instanceof Airport) {
                throw new AirportNotFound($pirep->dpt_airport_id);
            }

            $pirep->dpt_airport_id = $dptApt->id;

            $arrApt = $this->airportSvc->lookupAirportIfNotFound($pirep->arr_airport_id);
            if (!$arrApt instanceof Airport) {
                throw new AirportNotFound($pirep->arr_airport_id);
            }

            $pirep->arr_airport_id = $arrApt->id;
        } else {
            // Resolved by id *or* ICAO, not by id alone: an airport the
            // catalog added is stored under a generated id, so a client that
            // names it by its ICAO would otherwise be told an airport that is
            // right here does not exist. The id it resolved to is what the
            // PIREP stores, same as the branch above.
            $dptApt = $this->airportSvc->findAirport((string) $pirep->dpt_airport_id);
            if (!$dptApt instanceof Airport) {
                throw new AirportNotFound($pirep->dpt_airport_id);
            }

            $pirep->dpt_airport_id = $dptApt->id;

            $arrApt = $this->airportSvc->findAirport((string) $pirep->arr_airport_id);
            if (!$arrApt instanceof Airport) {
                throw new AirportNotFound($pirep->arr_airport_id);
            }

            $pirep->arr_airport_id = $arrApt->id;
        }

        // See if this user is at the current airport
        /* @noinspection NotOptimalIfConditionsInspection */
        if (setting('operations.only_flights_from_current', false)
            && $user->curr_airport_id !== $pirep->dpt_airport_id) {
            throw new UserNotAtAirport($user, $pirep->dpt_airport);
        }

        // See if this user is allowed to fly this aircraft
        if (setting('operations.restrict_aircraft_to_rank', false)
            && !$user->allowedAircraft()->whereKey($pirep->aircraft_id)->exists()) {
            throw new AircraftPermissionDenied($user, $pirep->aircraft);
        }

        // See if this aircraft is valid
        /** @var ?Aircraft $aircraft */
        $aircraft = Aircraft::find($pirep->aircraft_id);
        if ($aircraft === null) {
            throw new AircraftInvalid($aircraft);
        }

        if (!$aircraft->active) {
            throw new AircraftNotActive($aircraft);
        }

        // See if this aircraft is available for flight
        /** @var ?Aircraft $aircraft */
        $aircraft = Aircraft::where('id', $pirep->aircraft_id)->where('state', AircraftState::PARKED)->first();
        if ($aircraft === null) {
            throw new AircraftNotAvailable($pirep->aircraft);
        }

        // See if this aircraft is held for someone else: another pilot's bid,
        // flight plan, flight, tour or a module
        if (!$aircraft->isAvailableTo($user)) {
            throw new AircraftNotAvailable($aircraft);
        }

        // See if this aircraft is at the departure airport
        /* @noinspection NotOptimalIfConditionsInspection */
        if (setting('operations.only_aircraft_at_dpt_airport') && $aircraft->airport_id !== $pirep->dpt_airport_id) {
            throw new AircraftNotAtAirport($pirep->aircraft);
        }

        // Find if there's a duplicate, if so, let's work on that. Only a leg
        // still in flight is reused: a filed, accepted or rejected PIREP must
        // never be reset to INITIATED or lose its track and logs.
        $dupe_pirep = $this->findDuplicate($pirep, inProgressOnly: true);

        // See if the flight accepts this aircraft. A restarted leg keeps the
        // pair it has, which the list may have dropped since.
        if ($dupe_pirep !== false) {
            $this->assertAircraftOnFlight($dupe_pirep, $pirep->only(['flight_id', 'aircraft_id']));

            $pirep = $dupe_pirep;
            Log::info('Found duplicate PIREP, id='.$dupe_pirep->id);

            // Clear the reused leg's old track and logs so a restarted flight
            // doesn't inherit a stale flight path or fused log. Events must go
            // first: acars_id has an ON DELETE RESTRICT FK, so deleting a
            // referenced acars row before its pirep_events row throws.
            PirepEvent::where('pirep_id', $pirep->id)->delete();

            Acars::where('pirep_id', $pirep->id)
                ->whereIn('type', [AcarsType::FLIGHT_PATH, AcarsType::LOG])
                ->delete();
        } elseif (!$this->mayFlyAircraftOn($pirep->flight_id, $user, $aircraft)) {
            throw new AircraftNotOnFlight($user, $aircraft);
        }

        // The hold needs the PIREP's id, so it is taken after the save, in the
        // same transaction: losing the aircraft meanwhile leaves no PIREP.
        $pirep->status = PirepPhase::INITIATED;
        DB::transaction(function () use ($pirep, $user): void {
            $pirep->save();
            $this->holdAircraftForPirep($pirep, $user);
        });
        $pirep->refresh();
        $this->snapshotScheduledArrival($pirep);

        // Check if there is a simbrief_id, update it to have the pirep_id
        // Keep the flight_id until the end of flight (pirep file)
        if (array_key_exists('simbrief_id', $attrs)) {
            /** @var ?SimBrief $simbrief */
            $simbrief = SimBrief::where('user_id', $pirep->user_id)->find($attrs['simbrief_id']);
            if ($simbrief) {
                $this->simBriefSvc->attachSimbriefToPirep($pirep, $simbrief, true);
            }
        }

        $this->updateCustomFields($pirep->id, $fields);
        $this->fareSvc->saveToPirep($pirep, $fares);

        $this->openPositionRow($pirep);

        event(new PirepPrefiled($pirep));

        return $pirep;
    }

    /**
     * Whether the flight's list lets the pilot use this aircraft. A bid on the
     * flight with it still counts after the list drops it. Always true with the
     * restriction off or without a flight. A deleted flight keeps its list; a
     * deleted aircraft is on none.
     */
    public function mayFlyAircraftOn(?string $flightId, User $user, Aircraft $aircraft): bool
    {
        if (!setting('operations.restrict_aircraft_to_flight', false) || blank($flightId)) {
            return true;
        }

        $flight = Flight::withTrashed()->find($flightId);

        if (!$flight instanceof Flight) {
            return true;
        }

        return !$aircraft->trashed()
            && ($this->fleetResolver->forFlight($flight)->accepts($aircraft)
                || Bid::where([
                    'user_id'     => $user->id,
                    'flight_id'   => $flight->id,
                    'aircraft_id' => $aircraft->id,
                ])->exists());
    }

    /**
     * A write may change the aircraft, the flight or both, so check the pair the
     * PIREP will have. An unchanged pair is skipped, as a list that changed after
     * prefile must not block the PIREP, unless $evenIfUnchanged. A new flight is
     * checked even with the same aircraft: that pair was never accepted, and
     * skipping it would let a pilot prefile without a flight and attach one later.
     *
     * @param array<string, mixed> $attrs
     *
     * @throws AircraftNotOnFlight
     */
    public function assertAircraftOnFlight(Pirep $pirep, array $attrs, bool $evenIfUnchanged = false): void
    {
        if (!setting('operations.restrict_aircraft_to_flight', false)) {
            return;
        }

        $flightId = array_key_exists('flight_id', $attrs) ? $attrs['flight_id'] : $pirep->flight_id;
        $aircraftId = filled($attrs['aircraft_id'] ?? null) ? $attrs['aircraft_id'] : $pirep->aircraft_id;

        if (!$evenIfUnchanged
            && (string) $flightId === (string) $pirep->flight_id
            && (string) $aircraftId === (string) $pirep->aircraft_id) {
            return;
        }

        $user = $pirep->user;
        $aircraft = Aircraft::withTrashed()->find($aircraftId);

        if ($user instanceof User && $aircraft instanceof Aircraft
            && !$this->mayFlyAircraftOn((string) $flightId, $user, $aircraft)) {
            throw new AircraftNotOnFlight($user, $aircraft);
        }
    }

    /**
     * Hold the in-progress PIREP's aircraft for the flight, with no expiry.
     * When the pilot's own bid or flight plan holds it (on whatever flight),
     * that hold is handed over; a hold something else has for the pilot (their
     * tour, a module) is left as it is and the PIREP just uses it.
     *
     * @throws AircraftNotAvailable when someone else took the aircraft meanwhile
     */
    private function holdAircraftForPirep(Pirep $pirep, User $user): void
    {
        if (!(bool) setting('operations.block_aircraft', false) || $pirep->state !== PirepState::IN_PROGRESS) {
            return;
        }

        $aircraft = Aircraft::find($pirep->aircraft_id);
        if (!$aircraft instanceof Aircraft || $aircraft->isHeldBy($pirep)) {
            return;
        }

        if ($aircraft->isHeld() && $aircraft->held_for_user_id === $user->id) {
            if (!in_array($aircraft->held_by_type, [Bid::class, SimBrief::class], true)) {
                return;
            }

            $holder = $aircraft->heldBy;
            if (($holder instanceof Bid || $holder instanceof SimBrief)
                && app(TransferAircraftHold::class)->handle($aircraft, $holder, $pirep)) {
                return;
            }
        }

        try {
            app(HoldAircraft::class)->handle($aircraft, $pirep, $user);
        } catch (AircraftAlreadyHeld) {
            throw new AircraftNotAvailable($aircraft);
        }
    }

    /**
     * Run $write, the PIREP's update. When it moves a flight in progress to
     * another aircraft, that aircraft must be active and available to the pilot, and in
     * the same transaction, if the flight is still in progress after the write
     * (an update, not a file), the new one is held. A PIREP that is no longer
     * in progress takes no hold. Whatever the state, the aircraft it moved off
     * is released by the `Pirep::updated` hook in AircraftHoldsServiceProvider,
     * inside $write.
     *
     * @param array<string, mixed> $attrs
     * @param Closure(): void      $write
     *
     * @throws AircraftNotActive|AircraftNotAvailable|AircraftNotOnFlight before anything is written
     */
    private function writeWithAircraftChange(Pirep $pirep, array $attrs, Closure $write): void
    {
        $this->assertAircraftOnFlight($pirep, $attrs);

        $user = $pirep->user;
        $aircraft = filled($attrs['aircraft_id'] ?? null) && (string) $attrs['aircraft_id'] !== (string) $pirep->aircraft_id
            ? Aircraft::find($attrs['aircraft_id'])
            : null;

        if (!$aircraft instanceof Aircraft || !$user instanceof User || $pirep->state !== PirepState::IN_PROGRESS) {
            $write();

            return;
        }

        if (!$aircraft->active) {
            throw new AircraftNotActive($aircraft);
        }

        if (!$aircraft->isAvailableTo($user)) {
            throw new AircraftNotAvailable($aircraft);
        }

        DB::transaction(function () use ($pirep, $user, $write): void {
            $write();

            $this->holdAircraftForPirep($pirep, $user);
        });
    }

    /**
     * Put a prefiled flight on the map, parked at its departure gate. Real
     * coordinates rather than nulls, so the read path needs no null check.
     * updateOrCreate because prefiling can land on a reused duplicate leg.
     */
    private function openPositionRow(Pirep $pirep): void
    {
        $airport = $pirep->dpt_airport;

        PirepPosition::updateOrCreate(
            ['pirep_id' => $pirep->id],
            [
                'user_id' => $pirep->user_id,
                // Not `pireps`.`status`, which is INITIATED here. Phase and state
                // are allowed to disagree.
                'phase'        => PirepPhase::SCHEDULED->value,
                'lat'          => $airport->lat ?? 0,
                'lon'          => $airport->lon ?? 0,
                'heading'      => 0,
                'distance'     => 0,
                'altitude_agl' => 0,
                'altitude_msl' => 0,
                'vs'           => 0,
                'gs'           => 0,
                'ias'          => 0,
                'flight_time'  => 0,
                'fuel_used'    => 0,
            ]
        );
    }

    /**
     * Create a new PIREP with some given fields
     */
    public function create(Pirep $pirep, array $fields = []): Pirep
    {
        if ($fields === []) {
            $fields = [];
        }

        // Check the block times. If a block on (arrival) time isn't
        // specified, then use the time that it was submitted. It won't
        // be the most accurate, but that might be OK
        if (!$pirep->block_on_time) {
            $pirep->block_on_time = $pirep->submitted_at ?: Carbon::now('UTC');
        }

        // If the depart time isn't set, then try to calculate it by
        // subtracting the flight time from the block_on (arrival) time
        if (!$pirep->block_off_time && $pirep->flight_time > 0) {
            $pirep->block_off_time = $pirep->block_on_time->subMinutes($pirep->flight_time);
        }

        // Check that there's a submit time
        if (!$pirep->submitted_at) {
            $pirep->submitted_at = Carbon::now('UTC');
        }

        $pirep->status = PirepPhase::ARRIVED;

        // Copy some fields over from Flight/SimBrief if we have it
        if ($pirep->flight) {
            $pirep->planned_distance = $pirep->flight->simbrief()->where('user_id', $pirep->user_id)->first()?->ofp?->general->air_distance ?? $pirep->flight->distance;
            $pirep->planned_flight_time = $pirep->flight->flight_time;
        }

        $pirep->save();
        $pirep->refresh();
        $this->snapshotScheduledArrival($pirep);

        $this->updateCustomFields($pirep->id, $fields);

        return $pirep;
    }

    /**
     * @param PirepFieldValue[] $fields
     * @param PirepFare[]       $fares
     *
     * @throws Exception
     */
    public function update(string $pirep_id, array $attrs, array $fields = [], array $fares = []): Pirep
    {
        /** @var Pirep $pirep */
        $pirep = Pirep::findOrFail($pirep_id);
        $this->writeWithAircraftChange($pirep, $attrs, function () use ($pirep, $attrs): void {
            $pirep->update(PirepLevelNormalizer::normalize($attrs));
        });
        $this->pirepFinanceSvc->retakePrices($pirep);
        $pirep->refresh();
        $this->snapshotScheduledArrival($pirep);

        $this->updateCustomFields($pirep_id, $fields);
        $this->fareSvc->saveToPirep($pirep, $fares);

        return $pirep;
    }

    /**
     * When the last ACARS position report for this PIREP came in, or null if
     * the flight carries no telemetry at all — a manually filed report, or one
     * whose client never connected.
     *
     * `Pirep::acars()` is the flight path ordered oldest-first; `reorder()`
     * drops that ordering so the database returns the maximum directly instead
     * of this loading every point to read one timestamp off the end.
     */
    private function lastAcarsReportAt(Pirep $pirep): ?Carbon
    {
        $lastReport = $pirep->acars()->reorder()->max('created_at');

        return $lastReport === null ? null : Carbon::parse($lastReport);
    }

    /**
     * Finalize a PIREP (meaning it's been filed)
     *
     * @param PirepFieldValue[] $fields
     * @param PirepFare[]       $fares
     *
     * @throws Exception
     */
    public function file(Pirep $pirep, array $attrs = [], array $fields = [], array $fares = []): Pirep
    {
        if ($fields === []) {
            $fields = [];
        }

        $attrs['state'] = PirepState::PENDING;
        $attrs['status'] = PirepPhase::ARRIVED;
        $attrs['submitted_at'] = Carbon::now('UTC');

        DB::transaction(function () use ($pirep, $attrs): void {
            // Check again under the lock: another request may have filed it meanwhile
            $state = $this->lockState($pirep);
            $is_already_submitted = in_array($state, [
                PirepState::PENDING,
                PirepState::ACCEPTED,
                PirepState::CANCELLED,
                PirepState::REJECTED,
            ], true);

            if ($is_already_submitted) {
                throw new PirepError($pirep, 'PIREP has already been submitted');
            }

            // A draft can be saved with any aircraft, so it has not passed the check
            if ($state === PirepState::DRAFT) {
                $this->assertAircraftOnFlight($pirep, $attrs, evenIfUnchanged: true);
            }

            $this->writeWithAircraftChange($pirep, $attrs, function () use ($pirep, $attrs): void {
                $pirep->update(PirepLevelNormalizer::normalize($attrs));
            });
        });
        $pirep->refresh();

        // Check if there is a simbrief_id, change it to be set to the PIREP
        // at the end of the flight when it's been filed
        if (array_key_exists('simbrief_id', $attrs)) {
            /** @var ?SimBrief $simbrief */
            $simbrief = SimBrief::where('user_id', $pirep->user_id)->find($attrs['simbrief_id']);
            if ($simbrief) {
                $this->simBriefSvc->attachSimbriefToPirep($pirep, $simbrief);
            }
        }

        // Check the block times. If a block on (arrival) time isn't specified,
        // the last ACARS position report is when the flight actually ended.
        // Filing can happen long after the aircraft is on the gate, so the
        // submit time is only the fallback for a PIREP with no telemetry.
        if (!$pirep->block_on_time) {
            $pirep->block_on_time = $this->lastAcarsReportAt($pirep)
                ?? $pirep->submitted_at
                ?? Carbon::now('UTC');
        }

        // The departure is the arrival less the block time — the same fallback
        // `create()` applies. Derived rather than read off the first ACARS
        // report, because that one lands wherever the client happened to
        // connect, which is not necessarily block off.
        //
        // `copy()` because the cast hands back a cached Carbon and
        // `subMinutes()` mutates in place, which would drag block_on_time
        // backwards with it.
        if (!$pirep->block_off_time && $pirep->flight_time > 0) {
            $pirep->block_off_time = $pirep->block_on_time->copy()->subMinutes($pirep->flight_time);
        }

        // Check that there's a submit time
        if (!$pirep->submitted_at) {
            $pirep->submitted_at = Carbon::now('UTC');
        }

        // Copy some fields over from Flight/SimBrief if we have it
        if ($pirep->flight) {
            $pirep->planned_distance = $pirep->simbrief?->ofp?->general->air_distance ?? $pirep->flight->distance;
            $pirep->planned_flight_time = $pirep->flight->flight_time;
        }

        $pirep->save();
        $pirep->refresh();
        $this->snapshotScheduledArrival($pirep);

        $this->updateCustomFields($pirep->id, $fields);
        $this->fareSvc->saveToPirep($pirep, $fares);
        $this->pirepArchiveSvc->save($pirep);

        return $pirep;
    }

    /**
     * Find if there are duplicates to a given PIREP. Ideally, the passed
     * in PIREP hasn't been saved or gone through the create() method
     *
     * @param bool $excludeSelf    leave out the PIREP being checked when it is already saved
     * @param bool $inProgressOnly match only PIREPs still in flight (in progress or paused)
     */
    public function findDuplicate(Pirep $pirep, bool $excludeSelf = false, bool $inProgressOnly = false): Pirep|false
    {
        $minutes = setting('pireps.duplicate_check_time', 10);
        $time_limit = Carbon::now('UTC')->subMinutes($minutes)->toDateTimeString();

        $where = [
            'user_id'        => $pirep->user_id,
            'airline_id'     => $pirep->airline_id,
            'flight_number'  => $pirep->flight_number,
            'dpt_airport_id' => $pirep->dpt_airport_id,
            'arr_airport_id' => $pirep->arr_airport_id,
        ];

        if (filled($pirep->route_code)) {
            $where['route_code'] = $pirep->route_code;
        }

        if (filled($pirep->route_leg)) {
            $where['route_leg'] = $pirep->route_leg;
        }

        try {
            $found_pireps = Pirep::where($where)
                ->when(
                    $inProgressOnly,
                    fn (Builder $query) => $query->whereIn('state', [PirepState::IN_PROGRESS, PirepState::PAUSED]),
                    fn (Builder $query) => $query->where('state', '!=', PirepState::CANCELLED),
                )
                ->where('created_at', '>=', $time_limit)
                ->when($excludeSelf && $pirep->exists, fn (Builder $query) => $query->whereKeyNot($pirep->getKey()))
                ->get();

            if ($found_pireps->count() === 0) {
                return false;
            }

            return $found_pireps[0];
        } catch (ModelNotFoundException) {
            return false;
        }
    }

    /**
     * Save the route into the ACARS table with AcarsType::ROUTE
     * This attempts to create the route from the navdata and the route
     * entered into the PIREP's route field
     *
     *
     * @throws Exception
     */
    public function saveRoute(Pirep $pirep): Pirep
    {
        // Delete all the existing nav points
        Acars::where([
            'pirep_id' => $pirep->id,
            'type'     => AcarsType::ROUTE,
        ])->delete();

        // See if a route exists
        if (!filled($pirep->route)) {
            return $pirep;
        }

        if (!filled($pirep->dpt_airport)) {
            Log::error('saveRoute: dpt_airport not found: '.$pirep->dpt_airport_id);

            return $pirep;
        }

        $route = $this->geoSvc->getCoordsFromRoute(
            $pirep->dpt_icao,
            $pirep->arr_icao,
            [$pirep->dpt_airport->lat, $pirep->dpt_airport->lon],
            $pirep->route
        );

        $point_count = 1;
        foreach ($route as $point) {
            /** @var Navdata $point */
            $acars = new Acars();
            $acars->pirep_id = $pirep->id;
            $acars->type = AcarsType::ROUTE;
            $acars->nav_type = $point->type;
            $acars->order = $point_count;
            $acars->name = $point->id;
            $acars->lat = $point->lat;
            $acars->lon = $point->lon;

            $acars->save();
            $point_count++;
        }

        return $pirep;
    }

    /**
     * Submit the PIREP. Figure out its default state
     *
     *
     * @throws Exception
     */
    public function submit(Pirep $pirep): void
    {
        // Check if there is a simbrief_id, change it to be set to the PIREP
        // at the end of the flight when it's been submitted finally.
        // Prefile, Save (as draft) and File already have this but the Submit button
        // visible at pireps.show blade uses this function so Simbrief also needs to
        // checked here too (to remove the flight_id and release the aircraft)
        if (!empty($pirep->simbrief)) {
            /** @var ?SimBrief $simbrief */
            $simbrief = SimBrief::find($pirep->simbrief->id);
            if ($simbrief) {
                $this->simBriefSvc->attachSimbriefToPirep($pirep, $simbrief);
            }
        }

        Log::info('New PIREP filed, pirep_id: '.$pirep->id);
        event(new PirepFiled($pirep));

        $pirep->refresh();
        $this->snapshotScheduledArrival($pirep);

        // Snapshot the flight/aircraft/simbrief here as well as in file():
        // only the ACARS API calls file(), and the frontend files a PIREP with
        // create() + submit(), so archiving in file() alone missed every manual
        // PIREP. save() is an updateOrCreate on pirep_id, so covering both
        // paths costs nothing when one PIREP happens to take both.
        $this->pirepArchiveSvc->save($pirep);

        // Figure out what pirep state should be, if nothing provided yet.
        if ($pirep->state != PirepState::ACCEPTED && $pirep->state != PirepState::REJECTED) {
            $default_state = PirepState::PENDING;
        } else {
            $default_state = $pirep->state;
        }

        // If pirep is still at PENDING or DRAFT state decide the default behavior by looking at
        // the user's own flag first, then falling back to their rank settings
        if (($pirep->state === PirepState::PENDING || $pirep->state === PirepState::DRAFT)
            && (!$pirep->needs_review || setting('pireps.auto_accept_flagged'))) {
            if ($pirep->user->auto_accept_pireps) {
                $default_state = PirepState::ACCEPTED;
            } elseif ($pirep->source === PirepSource::ACARS && $pirep->user->rank?->auto_approve_acars) {
                $default_state = PirepState::ACCEPTED;
            } elseif ($pirep->source === PirepSource::MANUAL && $pirep->user->rank?->auto_approve_manual) {
                $default_state = PirepState::ACCEPTED;
            }
        }

        // only update the pilot last state if they are accepted
        if ($default_state === PirepState::ACCEPTED) {
            $pirep = $this->accept($pirep, automatic: true);
        } elseif ($default_state === PirepState::REJECTED) {
            $pirep = $this->reject($pirep, automatic: true);
        } else {
            $pirep->state = $default_state;
        }

        $pirep->save();

        // A filed flight has stopped flying: off the map now, as on cancel(),
        // rather than lingering for PirepPositionExpiration's live_time. Only
        // after the new state is saved, so a position batch that is still being
        // written either sees that state or has already committed its row.
        PirepPosition::where('pirep_id', $pirep->id)->delete();
    }

    private function snapshotScheduledArrival(Pirep $pirep): void
    {
        if ($pirep->scheduled_arrival_at !== null || $pirep->flight_id === null) {
            return;
        }

        $flight = Flight::query()->with(['dpt_airport', 'arr_airport'])->find($pirep->flight_id);
        if ($flight === null
            || $flight->departure_time === null
            || $flight->arrival_time === null
            || $flight->dpt_airport?->timezone === null
            || $flight->arr_airport?->timezone === null
        ) {
            return;
        }

        $blockOff = $pirep->getRawOriginal('block_off_time') === null ? null : $pirep->block_off_time;
        $departureInstant = $blockOff ?? $pirep->created_at ?? Carbon::now('UTC');
        $serviceDate = $departureInstant->copy()->setTimezone($flight->dpt_airport->timezone)->toDateString();
        $departure = CarbonImmutable::parse(
            $serviceDate.' '.$flight->departure_time->format('H:i:s'),
            $flight->dpt_airport->timezone
        );
        $arrival = CarbonImmutable::parse(
            $serviceDate.' '.$flight->arrival_time->format('H:i:s'),
            $flight->arr_airport->timezone
        );

        if ($arrival->lessThanOrEqualTo($departure)) {
            $arrival = $arrival->addDay();
        }

        Pirep::query()
            ->whereKey($pirep->id)
            ->whereNull('scheduled_arrival_at')
            ->update(['scheduled_arrival_at' => $arrival->utc()]);

        $pirep->refresh();
    }

    /**
     * Cancel a PIREP
     */
    public function cancel(Pirep $pirep): Pirep
    {
        if (in_array($pirep->state, Pirep::$cancel_states, true)) {
            Log::info('PIREP '.$pirep->id." can't be cancelled, state=".$pirep->state->value);

            throw new PirepCancelNotAllowed($pirep);
        }

        $pirep->update([
            'state'  => PirepState::CANCELLED,
            'status' => PirepPhase::CANCELLED,
        ]);
        $pirep->refresh();

        // Synchronous, not left to PirepPositionExpiration: the pilot explicitly
        // ended this flight and would watch it linger for five minutes otherwise.
        PirepPosition::where('pirep_id', $pirep->id)->delete();

        $this->releaseSimBrief($pirep);

        event(new PirepCancelled($pirep));

        return $pirep;
    }

    /**
     * The flight did not happen, so its OFP goes back to unused for the pilot to
     * restart or plan again. Call before PirepCancelled, so the aircraft hold that
     * releases can pass to this OFP. A filed PIREP's OFP has no flight_id and stays.
     */
    public function releaseSimBrief(Pirep $pirep): void
    {
        SimBrief::where('pirep_id', $pirep->id)->whereNotNull('flight_id')->get()
            ->each->update(['pirep_id' => null]);
    }

    /**
     * Delete the PIREP and all of the associated data. Does a force delete to make sure that we
     * don't run into problems with foreign keys. Models/tables affected:
     *
     * acars
     * bids
     * journal_transactions (polymorphic, no FK constraint)
     * pirep_comments
     * pirep_fares
     * pirep_field_values
     * pirep_positions
     * simbrief
     */
    public function delete(Pirep $pirep): void
    {
        $user_id = $pirep->user_id;

        DB::transaction(function () use ($pirep): void {
            $current = $this->lockState($pirep);
            if (!$current instanceof PirepState) {
                return;
            }

            // The nightly recount only sees what is left, so take the hours off now
            if ($current === PirepState::ACCEPTED) {
                $this->uncountAccepted($pirep);
            }

            // Drop journal entries first so they don't dangle. ref_model_id
            // is polymorphic (no FK), so a cascading database delete won't
            // catch them; without this the nightly recalc would still see
            // them and skew journal balances.
            $this->pirepFinanceSvc->deleteFinancesForPirep($pirep);

            $w = ['pirep_id' => $pirep->id];

            // pirep_events.acars_id has an ON DELETE RESTRICT FK, so events
            // must be deleted before the acars rows they reference.
            PirepEvent::where($w)->delete();

            // Listed above since this method was written and never actually
            // deleted. The FK covers it too, but SQLite can't express that one.
            Acars::where($w)->delete();
            PirepPosition::where($w)->delete();

            PirepArchive::where($w)->delete();
            PirepComment::where($w)->forceDelete();
            PirepFare::where($w)->forceDelete();
            PirepFieldValue::where($w)->forceDelete();
            // A bulk delete skips SimBriefObserver, so read the pilots first
            $briefPilots = SimBrief::where($w)->whereNotNull('flight_id')->pluck('user_id')->unique();
            SimBrief::where($w)->forceDelete();
            foreach ($briefPilots as $briefPilot) {
                UserBidsChanged::dispatch($briefPilot);
            }

            $pirep->forceDelete();
        });

        // Update the user's last PIREP (outside transaction — independent
        // of the delete cascade and safe to retry if it fails).
        $last_pirep = Pirep::where(['user_id' => $user_id, 'state' => PirepState::ACCEPTED])
            ->latest('submitted_at')
            ->first();

        $user = User::find($user_id);
        $user->last_pirep_id = empty($last_pirep) ? null : $last_pirep->id;
        $user->save();
    }

    /**
     * Update any custom PIREP fields
     *
     * @param PirepFieldValue[] $field_values
     */
    public function updateCustomFields(string $pirep_id, array $field_values): void
    {
        if ($field_values === []) {
            return;
        }

        foreach ($field_values as $fv) {
            PirepFieldValue::updateOrCreate(
                ['pirep_id' => $pirep_id, 'name' => $fv['name']],
                ['value' => $fv['value'], 'source' => $fv['source']]
            );
        }
    }

    /**
     * @throws Exception
     */
    public function changeState(Pirep $pirep, PirepState $new_state): Pirep
    {
        Log::info('PIREP '.$pirep->id.' state change from '.$pirep->state->value.' to '.$new_state->value);

        if ($pirep->state === $new_state) {
            return $pirep;
        }

        /*
         * Move from a PENDING status into either ACCEPTED or REJECTED
         */
        if ($pirep->state === PirepState::PENDING) {
            if ($new_state === PirepState::ACCEPTED) {
                return $this->accept($pirep);
            }

            if ($new_state === PirepState::REJECTED) {
                return $this->reject($pirep);
            }

            return $pirep;
        }

        /*
         * Move from a ACCEPTED to REJECTED status
         */
        if ($pirep->state === PirepState::ACCEPTED) {
            $pirep = $this->reject($pirep);

            return $pirep;
        }

        /*
         * Move from REJECTED to ACCEPTED
         */
        if ($pirep->state === PirepState::REJECTED) {
            $pirep = $this->accept($pirep);

            return $pirep;
        }

        return $pirep->refresh();
    }

    /**
     * @throws Exception
     */
    public function accept(Pirep $pirep, bool $automatic = false): Pirep
    {
        $counted = DB::transaction(fn (): bool => $this->countAccepted($pirep, $automatic));
        if (!$counted) {
            return $pirep;
        }

        // After the commit: the listeners post the pay and send mail
        event(new PirepAccepted($pirep, $automatic));
        event(new ProcessAward($pirep->user));

        return $pirep;
    }

    /**
     * Move a PIREP to ACCEPTED and add it to the pilot and aircraft totals.
     * False when it already was accepted.
     */
    private function countAccepted(Pirep $pirep, bool $automatic): bool
    {
        // moving from a REJECTED state to ACCEPTED, reconcile statuses
        if ($pirep->state === PirepState::ACCEPTED || $this->lockState($pirep) === PirepState::ACCEPTED) {
            $pirep->refresh();

            return false;
        }

        $ft = $pirep->flight_time;
        $pilot = $pirep->user;

        $this->userSvc->adjustFlightTime($pilot, $ft);
        $this->userSvc->adjustFlightCount($pilot, +1);
        $this->userSvc->calculatePilotRank($pilot);

        $pirep->user->refresh();

        if (!$automatic) {
            $this->clearReviewFlag->handle($pirep);
        }

        // Change the status
        $pirep->state = PirepState::ACCEPTED;
        $pirep->save();
        $pirep->refresh();

        Log::info('PIREP '.$pirep->id.' state change to ACCEPTED');

        $fuel_remain = $pirep->block_fuel->internal() - $pirep->fuel_used->internal();
        // A negative fuel_used can push the sum past what the column holds
        $fuel_on_board = Fuel::make(min($fuel_remain, 999_999), config('phpvms.internal_units.fuel'));

        // Update the aircraft
        $pirep->aircraft->increment('flight_time', (int) $pirep->flight_time);
        $pirep->aircraft->airport_id = $pirep->arr_airport_id;
        $pirep->aircraft->landing_time = $pirep->updated_at;
        $pirep->aircraft->fuel_onboard = $fuel_on_board;
        $pirep->aircraft->save();

        $pirep->refresh();

        $this->setPilotState($pilot, $pirep);

        return true;
    }

    public function reject(Pirep $pirep, bool $automatic = false): Pirep
    {
        $rejected = DB::transaction(function () use ($pirep, $automatic): bool {
            $current = $this->lockState($pirep);
            // Another request got here first. A caller that already set REJECTED still
            // needs the event, which is how an automatic rejection reaches the pilot
            if ($current === PirepState::REJECTED && $pirep->state !== PirepState::REJECTED) {
                $pirep->refresh();

                return false;
            }

            // If this was previously ACCEPTED, then reconcile the flight hours
            // that have already been counted, etc
            if ($current === PirepState::ACCEPTED) {
                $this->uncountAccepted($pirep);
            }

            if (!$automatic) {
                $this->clearReviewFlag->handle($pirep);
            }

            // Change the status
            $pirep->state = PirepState::REJECTED;
            $pirep->save();
            $pirep->refresh();

            return true;
        });

        if (!$rejected) {
            return $pirep;
        }

        Log::info('PIREP '.$pirep->id.' state change to REJECTED');

        event(new PirepRejected($pirep, $automatic));

        return $pirep;
    }

    /** Take an accepted PIREP back out of the pilot and aircraft totals */
    private function uncountAccepted(Pirep $pirep): void
    {
        // The caller's copy can be older than the stored row, which holds what was counted
        $stored = Pirep::withTrashed()->lockForUpdate()->findOrFail($pirep->getKey());

        $user = $stored->user;
        if ($user instanceof User) {
            $this->userSvc->adjustFlightTime($user, $stored->flight_time * -1);
            $this->userSvc->adjustFlightCount($user, -1);
            $this->userSvc->calculatePilotRank($user);
            $user->refresh();
        }

        $stored->aircraft?->decrement('flight_time', (int) $stored->flight_time);
    }

    /** The stored state, with the row locked until the transaction ends */
    public function lockState(Pirep $pirep): ?PirepState
    {
        return Pirep::withTrashed()->whereKey($pirep->getKey())->lockForUpdate()->value('state');
    }

    public function setPilotState(User $pilot, Pirep $pirep): void
    {
        $pilot->refresh();

        $previous_airport = $pilot->curr_airport_id;
        $pilot->curr_airport_id = $pirep->arr_airport_id;
        $pilot->last_pirep_id = $pirep->id;
        $pilot->save();

        $pirep->refresh();

        event(new UserStatsChanged($pilot, 'airport', $previous_airport));
    }

    public function handleDiversion(Pirep $pirep): void
    {
        // Return if diversion handling is disabled
        if (!setting('pireps.handle_diversion', false)) {
            return;
        }

        $diversion_airport_id = $pirep->fields->where('slug', 'diversion-airport')->first()?->value;

        // Return if no diversion
        if (!$diversion_airport_id) {
            return;
        }

        $diversion_airport = $this->airportSvc->findAirport((string) $diversion_airport_id);

        // Return if diversion airport not found and airport lookup is disabled
        if (!$diversion_airport && !setting('airports.auto_airport_lookup', false)) {
            return;
        }

        if (!$diversion_airport instanceof Airport) {
            $diversion_airport = $this->airportSvc->lookupAirportIfNotFound($diversion_airport_id);
        }

        // Return if we still not have any diversion airport
        if (!$diversion_airport instanceof Airport) {
            return;
        }

        $pirep->loadMissing('aircraft', 'flight', 'user');
        $aircraft = $pirep->aircraft;
        $user = $pirep->user;

        event(new PirepDiverted($pirep));

        if (setting('notifications.discord_pirep_diverted', false)) {
            Notification::send([app(PublicBroadcast::class)], new PirepDivertedBroadcast($pirep));
        }

        // Update aircraft position
        $aircraft->update(['airport_id' => $diversion_airport->id]);

        // Update user position
        $user->update(['curr_airport_id' => $diversion_airport->id]);

        // Update pirep details
        $pirep->update([
            'notes'          => 'DIVERTED FROM '.$pirep->arr_icao.' TO '.$diversion_airport->icao.' '.$pirep->notes,
            'alt_airport_id' => $pirep->arr_airport_id, // Save intended dest as alternate for fixing it back when needed
            'arr_airport_id' => $diversion_airport->id, // Use diversion dest as the new arrival
            'flight_id'      => null, // Remove the flight id to drop the relationship
            'route_leg'      => null, // Remove the route_leg to exclude this pirep from tour checks
        ]);

        Log::info('Pirep '.$pirep->id.' Flight '.$pirep->ident.' DIVERTED to '.$diversion_airport->icao.', assets MOVED to Diversion Airport');
    }
}
