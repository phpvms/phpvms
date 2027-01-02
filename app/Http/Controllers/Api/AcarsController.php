<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Controller;
use App\Enums\AcarsType;
use App\Enums\PirepState;
use App\Events\AcarsUpdate;
use App\Exceptions\PirepCancelled;
use App\Exceptions\PirepNotFound;
use App\Http\Requests\Acars\EventRequest;
use App\Http\Requests\Acars\LogRequest;
use App\Http\Requests\Acars\PositionRequest;
use App\Http\Requests\Acars\ReadPirepRequest;
use App\Http\Resources\AcarsRouteResource;
use App\Http\Resources\PirepResource;
use App\Models\Acars;
use App\Models\Pirep;
use App\Models\PirepEvent;
use App\Models\PirepPosition;
use App\Services\GeoService;
use App\Services\Pirep\EventClassifier;
use App\Support\LiveMapResponse;
use Carbon\Carbon;
use DateTime;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class AcarsController extends Controller
{
    /**
     * AcarsController constructor.
     */
    public function __construct(
        private readonly GeoService $geoSvc
    ) {}

    /**
     * Check if a PIREP is cancelled
     *
     *
     * @throws PirepCancelled
     */
    protected function checkCancelled(Pirep $pirep): void
    {
        if ($pirep->cancelled) {
            throw new PirepCancelled($pirep);
        }
    }

    protected function findPirepOrFail(string $id): Pirep
    {
        $pirep = Pirep::find($id);

        if (empty($pirep)) {
            throw new PirepNotFound($id);
        }

        return $pirep;
    }

    /**
     * Get all the active PIREPs
     */
    public function live_flights(Request $request): JsonResponse
    {
        // No filtering: the join is the whole membership test.
        $with = ['alt_airport', 'aircraft.airport', 'aircraft.home', 'user.home_airport', 'user.current_airport'];

        // Anonymous visitors never see provider ids, so only load them for signed-in callers.
        if ($request->user() !== null) {
            $with[] = 'user.identities';
        }

        $build = fn (): JsonResponse => PirepResource::collection(Pirep::onLiveMap()->with($with)->get())
            ->response($request);

        // The pilot fields depend on who asks, so only the anonymous payload is shared.
        return $request->user() === null ? LiveMapResponse::remember('acars', $build) : $build();
    }

    /**
     * Return all of the flights (as points) in GeoJSON format
     */
    public function pireps_geojson(Request $request): JsonResponse
    {
        return LiveMapResponse::remember('acars.geojson', fn (): JsonResponse => response()->json([
            'data' => $this->geoSvc->getFeatureForLiveFlights(Pirep::onLiveMap()->get()),
        ]));
    }

    /**
     * Return the GeoJSON for the ACARS line
     */
    public function acars_geojson(string $pirep_id, Request $request): JsonResponse
    {
        $pirep = $this->findPirepOrFail($pirep_id);
        if (!$pirep->visibleTo($request->user())) {
            throw new AuthenticationException();
        }

        $geodata = $this->geoSvc->getFeatureFromAcars($pirep);

        return response()->json([
            'data' => $geodata,
        ]);
    }

    /**
     * Return the routes for the ACARS line
     */
    public function acars_get(string $id, ReadPirepRequest $request): AcarsRouteResource
    {
        $acars = Acars::query()
            ->forPirep($id)
            ->flightPath()
            ->orderedBySimTime()
            ->get()
            // The unit objects have no JSON form, so send the stored numbers
            ->each->mergeCasts(['distance' => 'float', 'fuel' => 'float']);

        return new AcarsRouteResource($acars);
    }

    /**
     * Post ACARS updates for a PIREP
     *
     *
     * @throws PirepCancelled
     * @throws BadRequestHttpException
     */
    public function acars_store(string $id, PositionRequest $request): JsonResponse
    {
        // Check if the status is cancelled...
        $pirep = $this->findPirepOrFail($id);

        $this->checkCancelled($pirep);

        /*Log::debug(
            'Posting ACARS update (user: '.Auth::user()->ident.', pirep id :'.$id.'): ',
            $request->post()
        );*/

        $count = 0;
        $latest = null;
        $latestAt = null;
        $positions = $request->post('positions');
        // One commit per block, as one per row is too slow for a long backlog. The
        // transaction around each row stays, as a savepoint: a bad row costs only itself.
        foreach (array_chunk($positions, 500) as $block) {
            DB::transaction(function () use ($block, $id, &$count, &$latest, &$latestAt): void {
                foreach ($block as $position) {
                    $position['pirep_id'] = $id;
                    $position['type'] = AcarsType::FLIGHT_PATH;

                    // ACARS 2.x sends the phase as `status`
                    if (isset($position['status'])) {
                        $position['phase'] ??= $position['status'];
                    }

                    if (isset($position['altitude'])) {
                        $position['altitude_agl'] ??= $position['altitude'];

                        $position['altitude_msl'] ??= $position['altitude'];

                        unset($position['altitude']);
                    }

                    if (!$this->isPossiblePosition($position)) {
                        Log::warning('Dropped an ACARS position no aircraft can be at', [
                            'pirep_id'     => $id,
                            'lat'          => $position['lat'] ?? null,
                            'lon'          => $position['lon'] ?? null,
                            'altitude_agl' => $position['altitude_agl'] ?? null,
                            'altitude_msl' => $position['altitude_msl'] ?? null,
                        ]);

                        continue;
                    }

                    // Integer columns; Postgres rejects a decimal (22P02) and the row is lost.
                    foreach (['gs', 'ias'] as $speed) {
                        if (isset($position[$speed]) && is_numeric($position[$speed])) {
                            $position[$speed] = (int) round((float) $position[$speed]);
                        }
                    }

                    if (isset($position['sim_time'])) {
                        if ($position['sim_time'] instanceof DateTime) {
                            $position['sim_time'] = Carbon::instance($position['sim_time']);
                        } else {
                            $position['sim_time'] = Carbon::createFromTimeString($position['sim_time']);
                        }
                    }

                    if (isset($position['created_at'])) {
                        if ($position['created_at'] instanceof DateTime) {
                            $position['created_at'] = Carbon::instance($position['created_at']);
                        } else {
                            $position['created_at'] = Carbon::createFromTimeString($position['created_at']);
                        }
                    }

                    try {
                        $written = null;

                        // A client id that belongs to another PIREP's row becomes a new row
                        if (!empty($position['id']) && Acars::whereKey($position['id'])->where('pirep_id', '!=', $id)->exists()) {
                            unset($position['id']);
                        }

                        DB::transaction(function () use ($position, &$written): void {
                            if (!empty($position['id'])) {
                                // Keyed on the PIREP too, so a racing write can never
                                // update another PIREP's row; it hits the primary key.
                                Acars::updateOrInsert(
                                    ['id' => $position['id'], 'pirep_id' => $position['pirep_id']],
                                    $position
                                );

                                $written = new Acars($position);
                            } else {
                                $written = Acars::create($position);
                            }
                        });

                        // Newest by collection time, not by position in the array: a
                        // batch can carry its points in any order.
                        $collectedAt = $position['created_at'] ?? Carbon::now('UTC');

                        if ($latestAt === null || $collectedAt->greaterThanOrEqualTo($latestAt)) {
                            $latest = $written;
                            $latestAt = $collectedAt;
                        }

                        $count++;
                    } catch (QueryException $ex) {
                        Log::error('Error on adding ACARS position: '.$ex->getMessage());
                    }
                }
            });
        }

        // Change the PIREP status if it's as SCHEDULED before
        /*if ($pirep->status === PirepPhase::INITIATED) {
            $pirep->status = PirepPhase::AIRBORNE;
        }*/

        $pirep->save();

        $this->syncPosition($pirep, $latest);

        // Still the acars row, not the position row - this event's payload is unchanged.
        event(new AcarsUpdate($pirep, $latest));

        return $this->message($count.' positions added', $count);
    }

    /**
     * Whether an aircraft can be there. A simulator in a menu or reloading can
     * report junk (latitude 0, longitude 90, altitudes of -1.38 million feet),
     * which would also overflow the altitude columns and lose the row anyway.
     */
    private function isPossiblePosition(array $position): bool
    {
        $within = fn (string $key, float $min, float $max): bool => !isset($position[$key])
            || !is_numeric($position[$key])
            || ((float) $position[$key] >= $min && (float) $position[$key] <= $max);

        return $within('lat', -90, 90)
            && $within('lon', -180, 180)
            && $within('altitude_agl', -2000, 100000)
            && $within('altitude_msl', -2000, 100000);
    }

    /**
     * Upsert the position row from the newest point the batch carried.
     *
     * Only IN_PROGRESS gets a row. Filing removes it, so a tail batch the client
     * posts after filing must not put the flight back. Refused batches still write
     * their `acars` rows.
     *
     * The state is read again, locked, in the same transaction as the upsert: the
     * PIREP loaded at the start of the request can be stale by now if the flight
     * was filed while the batch was being written. Filing commits the new state
     * before it deletes the row, so either this sees that state and skips, or it
     * commits first and the delete comes after it.
     */
    private function syncPosition(Pirep $pirep, ?Acars $latest): void
    {
        if (!$latest instanceof Acars) {
            return;
        }

        DB::transaction(function () use ($pirep, $latest): void {
            $state = Pirep::whereKey($pirep->id)->lockForUpdate()->value('state');
            if ($state !== PirepState::IN_PROGRESS) {
                return;
            }

            $this->upsertPosition($pirep, $latest);
        });
    }

    private function upsertPosition(Pirep $pirep, Acars $latest): void
    {
        PirepPosition::updateOrCreate(
            ['pirep_id' => $pirep->id],
            [
                'user_id' => $pirep->user_id,
                // The client's own phase. A client that sends none gets the PIREP status.
                'phase'        => $latest->phase ?? $pirep->status->value,
                'lat'          => $latest->lat ?? 0,
                'lon'          => $latest->lon ?? 0,
                'heading'      => $latest->heading ?? 0,
                'distance'     => $latest->distance?->internal(2) ?? 0,
                'altitude_agl' => $latest->altitude_agl ?? 0,
                'altitude_msl' => $latest->altitude_msl ?? 0,
                'vs'           => $latest->vs ?? 0,
                'gs'           => $latest->gs ?? 0,
                'ias'          => $latest->ias ?? 0,
                // On the PIREP: `acars` has neither, and its `fuel` is fuel remaining.
                'flight_time' => $pirep->flight_time ?? 0,
                'fuel_used'   => $pirep->fuel_used?->internal(2) ?? 0,
            ]
        );
    }

    /**
     * Post ACARS LOG update for a PIREP. These updates won't show up on the map
     * But rather in a log file.
     *
     *
     * @throws PirepCancelled
     * @throws BadRequestHttpException
     */
    public function acars_logs(string $id, LogRequest $request): JsonResponse
    {
        // Check if the status is cancelled...
        $pirep = $this->findPirepOrFail($id);

        $this->checkCancelled($pirep);

        // Log::debug('Posting ACARS log, PIREP: '.$id, $request->post());

        $count = 0;
        $logs = $request->post('logs');
        foreach (array_chunk($logs, 500) as $block) {
            DB::transaction(function () use ($block, $id, &$count): void {
                foreach ($block as $log) {
                    $log['pirep_id'] = $id;

                    if (isset($log['sim_time'])) {
                        $log['sim_time'] = Carbon::createFromTimeString($log['sim_time']);
                    }

                    if (isset($log['created_at'])) {
                        $log['created_at'] = Carbon::createFromTimeString($log['created_at']);
                    }

                    // A client-supplied id is the per-pirep upsert key, not the row's
                    // primary key — leaving it in would set the PK and turn a repost
                    // into a duplicate-key error instead of an update.
                    $log['client_event_id'] = $log['id'] ?? null;
                    unset($log['id']);

                    $log = array_merge($log, EventClassifier::classify($log['log']));

                    try {
                        DB::transaction(function () use ($log): void {
                            if ($log['client_event_id'] === null) {
                                PirepEvent::create($log);

                                return;
                            }

                            PirepEvent::updateOrCreate([
                                'pirep_id'        => $log['pirep_id'],
                                'client_event_id' => $log['client_event_id'],
                            ], $log);
                        });

                        $count++;
                    } catch (QueryException $ex) {
                        Log::info('Error on adding ACARS log: '.$ex->getMessage());
                    }
                }
            });
        }

        return $this->message($count.' logs added', $count);
    }

    /**
     * Post ACARS LOG update for a PIREP. These updates won't show up on the map
     * But rather in a log file.
     *
     *
     * @throws PirepCancelled
     * @throws BadRequestHttpException
     */
    public function acars_events(string $id, EventRequest $request): JsonResponse
    {
        // Check if the status is cancelled...
        $pirep = $this->findPirepOrFail($id);

        $this->checkCancelled($pirep);

        Log::debug('Posting ACARS event, PIREP: '.$id, $request->post());

        $count = 0;
        $logs = $request->post('events');
        foreach ($logs as $log) {
            $log['pirep_id'] = $id;
            $log['log'] = $log['event'];

            if (isset($log['sim_time'])) {
                $log['sim_time'] = Carbon::createFromTimeString($log['sim_time']);
            }

            if (isset($log['created_at'])) {
                $log['created_at'] = Carbon::createFromTimeString($log['created_at']);
            }

            // A client-supplied id is the per-pirep upsert key, not the row's
            // primary key — leaving it in would set the PK and turn a repost
            // into a duplicate-key error instead of an update.
            $log['client_event_id'] = $log['id'] ?? null;
            unset($log['id']);

            $log = array_merge($log, EventClassifier::classify($log['log']));

            try {
                DB::transaction(function () use ($log): void {
                    if ($log['client_event_id'] === null) {
                        PirepEvent::create($log);

                        return;
                    }

                    PirepEvent::updateOrCreate([
                        'pirep_id'        => $log['pirep_id'],
                        'client_event_id' => $log['client_event_id'],
                    ], $log);
                });

                $count++;
            } catch (QueryException $ex) {
                Log::info('Error on adding ACARS event: '.$ex->getMessage());
            }
        }

        return $this->message($count.' logs added', $count);
    }
}
