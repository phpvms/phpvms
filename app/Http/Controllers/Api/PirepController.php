<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Controller;
use App\Enums\AcarsType;
use App\Enums\PirepFieldSource;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Events\PirepUpdated;
use App\Exceptions\AircraftNotAtAirport;
use App\Exceptions\AircraftPermissionDenied;
use App\Exceptions\PirepCancelled;
use App\Exceptions\PirepError;
use App\Exceptions\UserNotAtAirport;
use App\Http\Requests\Acars\CommentRequest;
use App\Http\Requests\Acars\FieldsRequest;
use App\Http\Requests\Acars\FileRequest;
use App\Http\Requests\Acars\OwnPirepRequest;
use App\Http\Requests\Acars\PirepFinancesRequest;
use App\Http\Requests\Acars\PrefileRequest;
use App\Http\Requests\Acars\ReadCommentsRequest;
use App\Http\Requests\Acars\ReadPirepRequest;
use App\Http\Requests\Acars\RouteRequest;
use App\Http\Requests\Acars\UpdateRequest;
use App\Http\Resources\AcarsRouteResource;
use App\Http\Resources\JournalTransactionResource;
use App\Http\Resources\PirepCommentResource;
use App\Http\Resources\PirepFieldCollectionResource;
use App\Http\Resources\PirepResource;
use App\Models\Acars;
use App\Models\Aircraft;
use App\Models\Pirep;
use App\Models\PirepComment;
use App\Models\PirepFare;
use App\Models\PirepFieldValue;
use App\Models\User;
use App\Queries\JournalTransactionQuery;
use App\Services\AirportService;
use App\Services\Finance\PirepFinanceService;
use App\Services\PirepService;
use Carbon\Carbon;
use Exception;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use UnexpectedValueException;

class PirepController extends Controller
{
    public function __construct(
        private readonly PirepFinanceService $financeSvc,
        private readonly JournalTransactionQuery $journalTransactions,
        private readonly PirepService $pirepSvc,
        private readonly AirportService $airportSvc,
    ) {}

    /**
     * Parse any PIREP added in
     *
     * @param list<string> $except more columns the caller may not set on this call
     */
    protected function parsePirep(Request $request, array $except = []): ?array
    {
        // Set by the server. The state moves only through the service; the source and
        // timestamps decide auto approval, duplicates and the posting date of the pay.
        $attrs = Arr::except($request->input(), [
            'id', 'state', 'user_id', 'source', 'submitted_at', 'updated_at', ...$except,
        ]);

        // The API hands out airport ICAOs and clients post them back; store the id.
        foreach (['dpt_airport_id', 'arr_airport_id', 'alt_airport_id'] as $key) {
            if (filled($attrs[$key] ?? null)) {
                $attrs[$key] = $this->airportSvc->findAirport((string) $attrs[$key])->id ?? $attrs[$key];
            }
        }

        // Only prefile takes it: a client dates the flight with it
        if (array_key_exists('created_at', $attrs)) {
            $attrs['created_at'] = Carbon::createFromTimeString($attrs['created_at']);
        }

        return $attrs;
    }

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

    /**
     * Check if a PIREP is cancelled
     *
     *
     * @throws PirepError
     */
    protected function checkReadOnly(Pirep $pirep): void
    {
        if ($pirep->read_only) {
            throw new PirepError($pirep, 'PIREP is read-only');
        }
    }

    /**
     * The rank check must run on the aircraft being asked for, not the one on the PIREP
     *
     * @param array<string, mixed> $attrs
     *
     * @throws AircraftPermissionDenied
     */
    protected function checkAircraftChange(User $user, array $attrs): void
    {
        if (empty($attrs['aircraft_id']) || !setting('operations.restrict_aircraft_to_rank', false)) {
            return;
        }

        if (!$user->allowedAircraft()->whereKey($attrs['aircraft_id'])->exists()) {
            throw new AircraftPermissionDenied($user, Aircraft::findOrFail($attrs['aircraft_id']));
        }
    }

    /**
     * Check that the PIREP's custom fields can still be changed through the
     * API, which is only until the PIREP is filed
     *
     * @throws PirepError
     */
    protected function checkFieldsWritable(Pirep $pirep): void
    {
        if (!$pirep->fields_writable) {
            throw new PirepError($pirep, "PIREP has been filed, its fields can't be changed");
        }
    }

    /**
     * The custom fields sent to update or file an existing PIREP. Once the
     * PIREP has been filed they're ignored, and the rest of the request still
     * goes through.
     *
     * @return ?PirepFieldValue[]
     */
    protected function getFieldsFor(Pirep $pirep, Request $request): ?array
    {
        if (!$pirep->fields_writable) {
            if ($request->filled('fields')) {
                Log::warning('PIREP '.$pirep->id.' has been filed, ignored the fields sent with the request');
            }

            return [];
        }

        return $this->getFields($request);
    }

    /**
     * @return ?PirepFieldValue[]
     */
    protected function getFields(Request $request): ?array
    {
        if (!$request->filled('fields')) {
            return [];
        }

        $pirep_fields = [];
        foreach ($request->input('fields') as $field_name => $field_value) {
            $pirep_fields[] = new PirepFieldValue([
                'name'   => $field_name,
                'value'  => $field_value,
                'source' => PirepFieldSource::ACARS,
            ]);
        }

        return $pirep_fields;
    }

    /**
     * Save the fares
     *
     *
     * @return ?PirepFare[]
     *
     * @throws Exception
     */
    protected function getFares(Request $request): ?array
    {
        if (!$request->filled('fares')) {
            return [];
        }

        $fares = [];
        foreach ($request->post('fares') as $fare) {
            $fares[] = new PirepFare([
                'fare_id' => $fare['id'],
                'count'   => $fare['count'],
            ]);
        }

        return $fares;
    }

    /**
     * @param string $id The PIREP ID
     */
    public function get(string $id): PirepResource
    {
        $with = [
            'aircraft',
            'arr_airport',
            'dpt_airport',
            'alt_airport',
            'comments.user.airline',
            'flight',
            'flight.dpt_airport',
            'flight.arr_airport',
            'flight.alt_airport',
            'simbrief',
            'position',
            'user',
        ];

        $pirep = Pirep::with($with)->findOrFail($id);
        if (!$pirep->visibleTo(request()->user())) {
            throw new AuthenticationException();
        }

        return new PirepResource($pirep);
    }

    /**
     * Create a new PIREP and place it in a "inprogress" and "prefile" state
     * Once ACARS updates are being processed, then it can go into an 'ENROUTE'
     * status, and whatever other statuses may be defined
     *
     *
     * @throws AircraftNotAtAirport
     * @throws UserNotAtAirport
     * @throws PirepCancelled
     * @throws AircraftPermissionDenied
     * @throws Exception
     */
    public function prefile(PrefileRequest $request): PirepResource
    {
        /**
         * @var User $user
         */
        $user = Auth::user();

        $attrs = $this->parsePirep($request);
        $attrs['source'] = PirepSource::ACARS;

        $fields = $this->getFields($request);
        $fares = $this->getFares($request);
        $pirep = $this->pirepSvc->prefile($user, $attrs, $fields, $fares);

        Log::info('PIREP Prefile, pirep_id: '.$pirep->id.', user_id: '.Auth::id());

        return $this->get($pirep->id);
    }

    /**
     * Create a new PIREP and place it in a "inprogress" and "prefile" state
     * Once ACARS updates are being processed, then it can go into an 'ENROUTE'
     * status, and whatever other statuses may be defined
     *
     *
     * @throws PirepCancelled
     * @throws AircraftPermissionDenied
     * @throws Exception
     */
    public function update(string $pirep_id, UpdateRequest $request): PirepResource
    {
        /** @var User $user */
        $user = Auth::user();

        /** @var Pirep $pirep */
        $pirep = Pirep::find($pirep_id);
        $this->checkCancelled($pirep);
        $this->checkReadOnly($pirep);

        $attrs = $this->parsePirep($request, ['created_at']);
        $attrs['user_id'] = Auth::id();

        $this->checkAircraftChange($user, $attrs);

        $fields = $this->getFieldsFor($pirep, $request);
        $fares = $this->getFares($request);
        $pirep = $this->pirepSvc->update($pirep_id, $attrs, $fields, $fares);

        event(new PirepUpdated($pirep));

        return $this->get($pirep->id);
    }

    /**
     * File the PIREP
     *
     *
     * @throws PirepCancelled
     * @throws AircraftPermissionDenied
     * @throws ModelNotFoundException
     * @throws Exception
     */
    public function file(string $pirep_id, FileRequest $request): PirepResource
    {
        Log::info('PIREP File, pirep_id: '.$pirep_id.', user_id: '.Auth::id());

        /** @var User $user */
        $user = Auth::user();

        // Check if the status is cancelled...
        $pirep = Pirep::find($pirep_id);
        $this->checkCancelled($pirep);
        $this->checkReadOnly($pirep);

        $attrs = $this->parsePirep($request, ['created_at']);

        $this->checkAircraftChange($user, $attrs);

        try {
            $fields = $this->getFieldsFor($pirep, $request);
            $fares = $this->getFares($request);
            $pirep = $this->pirepSvc->file($pirep, $attrs, $fields, $fares);
        } catch (Exception $exception) {
            Log::error($exception);

            throw $exception;
        }

        // See if there there is any route data posted
        // If there isn't, then just write the route data from the
        // route that's been posted from the PIREP
        $w = ['pirep_id' => $pirep->id, 'type' => AcarsType::ROUTE];
        $count = Acars::where($w)->count('id');
        if ($count === 0) {
            $this->pirepSvc->saveRoute($pirep);
        }

        $this->pirepSvc->submit($pirep);

        return $this->get($pirep->id);
    }

    /**
     * Cancel the PIREP
     *
     *
     * @return mixed
     */
    public function cancel(string $pirep_id, OwnPirepRequest $request)
    {
        Log::info('PIREP Cancel, pirep_id: '.$pirep_id.', user_id: '.Auth::id());

        $pirep = Pirep::find($pirep_id);
        if (!empty($pirep)) {
            $this->pirepSvc->cancel($pirep);
        }

        return $this->message('PIREP '.$pirep_id.' cancelled');
    }

    /**
     * Get the comments on a PIREP
     */
    public function comments_get(string $id, ReadCommentsRequest $request): AnonymousResourceCollection
    {
        $pirep = Pirep::find($id);

        return PirepCommentResource::collection($pirep->comments->load('user.airline'));
    }

    /**
     * Add a new comment
     *
     *
     * @throws PirepCancelled
     */
    public function comments_post(string $id, CommentRequest $request): PirepCommentResource
    {
        $pirep = Pirep::find($id);
        $this->checkCancelled($pirep);

        Log::debug('Posting comment, PIREP: '.$id, $request->post());

        // Add it
        $comment = new PirepComment($request->post());
        $comment->pirep_id = $id;
        $comment->user_id = Auth::id();
        $comment->save();

        return new PirepCommentResource($comment);
    }

    /**
     * Get all of the fields for a PIREP
     */
    public function fields_get(string $pirep_id, ReadPirepRequest $request): PirepFieldCollectionResource
    {
        $pirep = Pirep::findOrFail($pirep_id);

        return new PirepFieldCollectionResource($pirep->fields);
    }

    /**
     * Set any fields for a PIREP
     */
    public function fields_post(string $pirep_id, FieldsRequest $request): PirepFieldCollectionResource
    {
        $pirep = Pirep::findOrFail($pirep_id);
        $this->checkCancelled($pirep);
        $this->checkFieldsWritable($pirep);

        $fields = $this->getFields($request);
        $this->pirepSvc->updateCustomFields($pirep_id, $fields);

        return new PirepFieldCollectionResource($pirep->fields);
    }

    /**
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function finances_get(string $id, ReadPirepRequest $request): AnonymousResourceCollection
    {
        $pirep = Pirep::findOrFail($id);
        $transactions = $this->journalTransactions->build($pirep);

        return JournalTransactionResource::collection($transactions['transactions']);
    }

    /**
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     * @throws Exception
     */
    public function finances_recalculate(string $id, PirepFinancesRequest $request): AnonymousResourceCollection
    {
        $pirep = Pirep::findOrFail($id);
        if ($pirep->state !== PirepState::ACCEPTED) {
            throw new PirepError($pirep, 'Finances can only be recalculated for an accepted PIREP');
        }

        $this->financeSvc->processFinancesForPirep($pirep);

        $pirep->refresh();

        $transactions = $this->journalTransactions->build($pirep);

        return JournalTransactionResource::collection($transactions['transactions']);
    }

    public function route_get(string $id, ReadPirepRequest $request): AnonymousResourceCollection
    {
        return AcarsRouteResource::collection(Acars::where([
            'pirep_id' => $id,
            'type'     => AcarsType::ROUTE,
        ])->orderBy('order', 'asc')->get()
            // The unit objects have no JSON form, so send the stored numbers
            ->each->mergeCasts(['distance' => 'float', 'fuel' => 'float']));
    }

    /**
     * Post the ROUTE for a PIREP, can be done from the ACARS log
     *
     *
     * @throws PirepCancelled
     * @throws BadRequestHttpException
     * @throws Exception
     */
    public function route_post(string $id, RouteRequest $request): JsonResponse
    {
        // Check if the status is cancelled...
        $pirep = Pirep::find($id);
        $this->checkCancelled($pirep);

        Log::info('Posting ROUTE, pirep_id: '.$id);

        // Delete the route before posting a new one
        Acars::where([
            'pirep_id' => $id,
            'type'     => AcarsType::ROUTE,
        ])->delete();

        $count = 0;
        $route = $request->post('route', []);
        if (\count($route) === 0) {
            return $this->message('No points to add');
        }

        foreach ($route as $position) {
            $position['pirep_id'] = $id;
            $position['type'] = AcarsType::ROUTE;

            // A client id that belongs to another PIREP's row becomes a new row
            if (isset($position['id']) && Acars::whereKey($position['id'])->where('pirep_id', '!=', $id)->exists()) {
                unset($position['id']);
            }

            if (isset($position['id'])) {
                // Keyed on the PIREP too, so a racing write can never update
                // another PIREP's row; it hits the primary key.
                // Through the model, which drops unknown keys and maps `altitude`
                Acars::updateOrCreate(['id' => $position['id'], 'pirep_id' => $id], $position);
            } else {
                $acars = Acars::create($position);
                $acars->save();
            }

            $count++;
        }

        return $this->message($count.' points added', $count);
    }

    /**
     * @throws Exception
     */
    public function route_delete(string $id, OwnPirepRequest $request): JsonResponse
    {
        Pirep::find($id);

        Acars::where([
            'pirep_id' => $id,
            'type'     => AcarsType::ROUTE,
        ])->delete();

        return $this->message('Route deleted');
    }
}
