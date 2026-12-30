<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Enums\AcarsType;
use App\Enums\AirframeSource;
use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Features\AircraftHolds\Actions\ReleaseAircraft;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Models\Acars;
use App\Models\Aircraft;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\SimBriefAircraft;
use App\Models\SimBriefAirframe;
use App\Models\SimBriefLayout;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SimBriefService extends Service
{
    /**
     * Check to see if the OFP exists server-side. If it does, download it and
     * cache it immediately
     *
     * @param  User          $user      User who generated this
     * @param  string        $static_id The SimBrief OFP static ID
     * @param  string        $ofp_id    The SimBrief OFP ID
     * @param  string        $flight_id The flight ID
     * @param  string        $ac_id     The aircraft ID
     * @param  array         $fares     Full list of fares for the flight
     * @return SimBrief|null null when the OFP is not ready or not this pilot's
     *
     * @throws AircraftAlreadyHeld when the aircraft is held for another pilot,
     *                             so the caller can say who instead of "not ready"
     */
    public function downloadOfp(
        User $user,
        string $static_id,
        string $ofp_id,
        string $flight_id,
        string $ac_id,
        array $fares = []
    ): ?SimBrief {
        try {
            $query = [
                'static_id' => $static_id,
                'json'      => 'v2',
            ];
            if (filled($user->simbrief_username)) {
                $query['username'] = $user->simbrief_username;
            }

            $response = Http::timeout(30)->withoutRedirecting()->get(
                config('phpvms.simbrief_ofp_url'),
                $query,
            );

            if ($response->status() !== 200) {
                return null;
            }
        } catch (ConnectionException $connectionException) {
            Log::error('Simbrief HTTP Error: '.$connectionException->getMessage());

            return null;
        }

        $json = $response->json();

        if (empty($json) || data_get($json, 'fetch.status') !== 'Success') {
            Log::error('Simbrief | No data returned for user: '.$user->id.' static_id: '.$static_id);

            return null;
        }

        // The OFP id comes from the client; it must not re-own (or overwrite the
        // stored file of) a briefing that belongs to another pilot.
        if (SimBrief::whereKey($ofp_id)->where('user_id', '!=', $user->id)->exists()) {
            Log::warning('Simbrief | OFP '.$ofp_id.' belongs to another user, refused for user '.$user->id);

            return null;
        }

        $attrs = [
            'user_id'       => $user->id,
            'flight_id'     => $flight_id,
            'aircraft_id'   => $ac_id,
            'ofp_json_path' => 'simbrief/'.$ofp_id.'.json',
        ];

        // encode the fares data to JSONß
        if ($fares !== []) {
            $attrs['fare_data'] = json_encode($fares);
        }

        $aircraft = Aircraft::find($ac_id);
        if ($aircraft instanceof Aircraft && !$aircraft->isAvailableTo($user)) {
            Log::warning('Simbrief | Aircraft '.$aircraft->id.' is held by '.$aircraft->holdLabel().', OFP '.$ofp_id.' refused for user '.$user->id);

            throw new AircraftAlreadyHeld($aircraft);
        }

        // Claim the row before writing the file. Keying on the owner as well
        // means a row another pilot created in the meantime is never matched:
        // the insert hits the primary key instead of re-owning it. The hold is
        // taken in the same transaction, so losing the aircraft to someone else
        // in the meantime leaves no flight plan behind.
        try {
            $simbrief = DB::transaction(function () use ($ofp_id, $user, $attrs, $aircraft): SimBrief {
                $simbrief = SimBrief::updateOrCreate(
                    ['id' => $ofp_id, 'user_id' => $user->id],
                    $attrs
                );

                $this->holdAircraftForOfp($simbrief, $user, $aircraft);

                return $simbrief;
            });
        } catch (UniqueConstraintViolationException) {
            Log::warning('Simbrief | OFP '.$ofp_id.' was claimed by another user, refused for user '.$user->id);

            return null;
        } catch (AircraftAlreadyHeld $aircraftAlreadyHeld) {
            Log::warning('Simbrief | OFP '.$ofp_id.' refused for user '.$user->id.': '.$aircraftAlreadyHeld->getMessage());

            throw $aircraftAlreadyHeld;
        }

        Storage::put('simbrief/'.$ofp_id.'.json', $response->body());

        return $simbrief;
    }

    /**
     * When an OFP's aircraft hold lapses: its age plus `simbrief.expire_hours`,
     * when it is swept by removeExpiredEntries(). Null (no expiry) when that
     * setting is 0: the hold would otherwise lapse the moment it is taken,
     * while the OFP lives on until the hourly removeExpiredEntries() deletes
     * it, and that deletion releases the hold.
     */
    public function ofpHoldUntil(SimBrief $ofp): ?CarbonInterface
    {
        $expireHours = max(0, (int) setting('simbrief.expire_hours', 6));
        if ($expireHours === 0) {
            return null;
        }

        return ($ofp->created_at ?? Carbon::now('UTC'))->copy()->utc()->addHours($expireHours);
    }

    /**
     * Hold the OFP's aircraft for its pilot until the OFP expires, releasing the
     * aircraft a re-download moved away from. Takes no hold when the aircraft
     * is already held for the pilot (their bid, tour or a module).
     *
     * @throws AircraftAlreadyHeld when someone else took the aircraft meanwhile
     */
    private function holdAircraftForOfp(SimBrief $simbrief, User $user, ?Aircraft $aircraft): void
    {
        $previousAircraftId = $simbrief->getPrevious()['aircraft_id'] ?? null;
        if ($previousAircraftId !== null && $simbrief->wasChanged('aircraft_id')) {
            $previousAircraft = Aircraft::find($previousAircraftId);
            if ($previousAircraft instanceof Aircraft) {
                app(ReleaseAircraft::class)->handle($previousAircraft, $simbrief);
            }
        }

        if (!$aircraft instanceof Aircraft) {
            return;
        }

        $aircraft->refresh();
        if ($aircraft->isHeld() && $aircraft->held_for_user_id === $user->id) {
            return;
        }

        app(HoldAircraft::class)->handle($aircraft, $simbrief, $user, $this->ofpHoldUntil($simbrief));
    }

    /**
     * Create a prefiled PIREP from a given brief.
     *
     * 1. Read from the XML the basic PIREP info (dep, arr), and then associate the PIREP
     *    to the flight ID
     * 2. Remove the flight ID from the SimBrief model and assign the pirep ID to the row
     *    at the end of the flight. Keep flight ID until the flight ends (pirep file).
     * 3. Update the planned flight route in the acars table
     * 4. Add additional flight fields (ones which match ACARS)
     *
     * 5. Release the briefing's aircraft hold: a used briefing is never swept
     *    as expired, so a hold it kept would block the aircraft until it lapsed
     *
     * @param SimBrief $simBrief    The briefing to create the PIREP from
     * @param bool     $keep_flight True keeps the flight_id, default is false
     */
    public function attachSimbriefToPirep(Pirep $pirep, SimBrief $simBrief, bool $keep_flight = false): Pirep
    {
        $this->addRouteToPirep($pirep, $simBrief);

        $simBrief->pirep_id = $pirep->id;
        $simBrief->flight_id = empty($keep_flight) ? null : $pirep->flight_id;
        $simBrief->save();

        app(ReleaseAircraft::class)->handleAllHeldBy($simBrief);

        return $pirep;
    }

    /**
     * Add the route from a SimBrief flight plan to a PIREP
     */
    protected function addRouteToPirep(Pirep $pirep, SimBrief $simBrief): Pirep
    {
        // Clear previous entries
        Acars::where(['pirep_id' => $pirep->id, 'type' => AcarsType::ROUTE])->delete();

        // Create the flight route
        $order = 1;

        foreach ($simBrief->ofp->navlog ?? [] as $fix) {
            if ($fix->type === 'apt') {
                continue;
            }

            if ($fix->ident === 'TOC') {
                continue;
            }

            if ($fix->ident === 'TOD') {
                continue;
            }

            $position = [
                'name'     => $fix->ident,
                'pirep_id' => $pirep->id,
                'type'     => AcarsType::ROUTE,
                'order'    => $order++,
                'lat'      => $fix->pos_lat,
                'lon'      => $fix->pos_long,
            ];

            $acars = new Acars($position);
            $acars->save();
        }

        return $pirep;
    }

    /**
     * Remove any expired entries from the SimBrief table.
     * Expired means there's a flight_id attached to it, but no pirep_id
     * (meaning it was never used for an actual flight)
     */
    public function removeExpiredEntries(): void
    {
        $expire_hours = setting('simbrief.expire_hours', 6);
        $expire_time = Carbon::now('UTC')->subHours($expire_hours);

        $briefs = SimBrief::where([
            ['pirep_id', null],
            ['created_at', '<=', $expire_time],
        ])->get();

        foreach ($briefs as $brief) {
            $brief->delete();

            // TODO: Delete any assets (Which assets ?)
        }
    }

    /**
     * Get Aircraft and Airframe Data from SimBrief
     * Insert or Update relevant models, for proper and detailed flight planning
     */
    public function getAircraftAndAirframes(): void
    {
        $url = config('phpvms.simbrief_airframes_url');
        $sbdata = Http::get($url);

        if ($sbdata->ok()) {
            Log::debug('SimBrief | Aircraft and Airframe data obtained');
            $this->importAircraftAndAirframes($sbdata->json());
        } else {
            Log::error('SimBrief | An Error Occured while trying to get aircraft and airframe data!');
        }
    }

    /**
     * Insert or update aircraft and airframes from a SimBrief airframes feed
     *
     * @param array<int|string, array<string, mixed>> $json
     */
    public function importAircraftAndAirframes(array $json): void
    {
        // A type's rows also hold its variants' airframes, each with a "Default" of its own.
        $ownDefaults = collect($json)->flatMap(fn (array $ac): array => $ac['airframes'])
            ->filter(fn (array $af): bool => $af['airframe_comments'] === 'Default' && $af['airframe_options']['basetype'] === $af['airframe_icao'])
            ->pluck('airframe_icao')
            ->flip();

        $ownTypes = collect($json)->filter(fn (array $ac): bool => $ac['aircraft_id'] === $ac['aircraft_icao'])
            ->pluck('aircraft_icao')
            ->flip();

        // Update Or Create Aircraft Entries
        foreach ($json as $ac) {
            Log::debug('SimBrief | Importing Aircraft : '.$ac['aircraft_icao'].' '.$ac['aircraft_name']);

            foreach ($ac['airframes'] as $af) {
                Log::debug('SimBrief | Importing Airframe : '.$af['airframe_name'].' '.$af['airframe_comments']);
                // Rows match on ICAO and name, so a variant's default must not take the type's.
                $basetype = $af['airframe_options']['basetype'];
                $name = $af['airframe_comments'] === 'Default' && $basetype !== $af['airframe_icao'] && $ownDefaults->has($af['airframe_icao'])
                    ? 'Default ('.$basetype.')'
                    : $af['airframe_comments'];

                SimBriefAirframe::updateOrCreate([
                    'icao' => $af['airframe_icao'],
                    'name' => $name,
                ], [
                    'icao'        => $af['airframe_icao'],
                    'name'        => $name,
                    'airframe_id' => ($af['airframe_id'] != false) ? $af['pilot_id'].'_'.$af['airframe_id'] : null,
                    'source'      => AirframeSource::SIMBRIEF,
                    'details'     => json_encode($af),
                    'options'     => json_encode($af['airframe_options']),
                ]);
            }

            // A variant shares its type's ICAO (BBJ2 is a B738) and must not take the type's row.
            if ($ac['aircraft_id'] !== $ac['aircraft_icao'] && $ownTypes->has($ac['aircraft_icao'])) {
                continue;
            }

            unset($ac['airframes']);

            SimBriefAircraft::updateOrCreate([
                'icao' => $ac['aircraft_icao'],
            ], [
                'icao'    => $ac['aircraft_icao'],
                'name'    => $ac['aircraft_name'],
                'details' => json_encode($ac),
            ]);
        }
    }

    /**
     * Get OFP Layouts from SimBrief
     * Insert or Update relevant model for proper flight planning
     */
    public function GetBriefingLayouts(): void
    {
        $url = config('phpvms.simbrief_layouts_url');
        $sbdata = Http::get($url);

        if ($sbdata->ok()) {
            Log::debug('SimBrief | OFP Layouts data obtained');
            $this->importBriefingLayouts($sbdata->json());
        } else {
            Log::error('SimBrief | An Error Occured while trying to get layout data!');
        }
    }

    /**
     * Insert or update OFP layouts from a SimBrief inputs list feed
     *
     * @param array<string, mixed> $json
     */
    public function importBriefingLayouts(array $json): void
    {
        // Update Or Create Layout Entries
        foreach ($json['layouts'] as $sb) {
            Log::debug('SimBrief | Importing Layout : '.$sb['name_long']);

            SimBriefLayout::updateOrCreate([
                'id' => $sb['id'],
            ], [
                'id'        => $sb['id'],
                'name'      => $sb['name_short'],
                'name_long' => $sb['name_long'],
            ]);
        }
    }
}
