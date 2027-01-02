<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\AircraftState;
use App\Enums\AircraftStatus;
use App\Enums\AirframeSource;
use App\Enums\FareType;
use App\Enums\FlightType;
use App\Exceptions\AssetNotFound;
use App\Features\Addons\AddonRegistry;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Flights\Actions\BuildFlightBriefing;
use App\Hooks\Slots\SlotBriefingActions;
use App\Http\Data\EligibleSubfleetData;
use App\Http\Data\FlightDetailData;
use App\Http\Data\OFPPlanningSelectionData;
use App\Http\Data\SimBriefAttemptData;
use App\Http\Data\SimBriefBriefingData;
use App\Http\Data\SimBriefPlanningData;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\SimBrief;
use App\Models\SimBriefLayout;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\BidService;
use App\Services\FareService;
use App\Services\SimBriefEmbedCapabilityService;
use App\Services\SimBriefPlanningService;
use App\Services\SimBriefService;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Inertia\Response as InertiaResponse;

class SimBriefController
{
    public function __construct(
        private readonly FareService $fareSvc,
        private readonly SimBriefService $simBriefSvc,
        private readonly AddonRegistry $addonRegistry,
        private readonly SimBriefPlanningService $simBriefPlanningService,
        private readonly BidService $bidService,
        private readonly SimBriefEmbedCapabilityService $simBriefEmbedCapability,
        private readonly BuildFlightBriefing $buildFlightBriefing,
    ) {}

    /**
     * Return whether the vmsACARS addon is installed and enabled.
     */
    private function acarsEnabled(): bool
    {
        return (bool) $this->addonRegistry->find('VMSAcars')?->isEnabled();
    }

    /**
     * Show the main OFP form
     *
     *
     * @throws Exception
     *
     * @deprecated Blade-theme (seven) flow, removed with seven in the next release.
     *             Themes that opt in to the SPA data (airside) use `ofp.planning`.
     */
    public function generate(Request $request): RedirectResponse|View
    {
        if (theme_uses_spa_data()) {
            return redirect()->route('frontend.ofp.planning', $request->only(['flight_id', 'aircraft_id']));
        }

        /** @var User $user */
        $user = Auth::user();

        if (!$user->simbrief_username) {
            return view('flights.simbrief_username', [
                'user' => $user,
            ]);
        }

        $flight_id = $request->input('flight_id');
        $aircraft_id = $request->input('aircraft_id');

        /** @var ?Flight $flight */
        $flight = Flight::with(['airline', 'alt_airport', 'arr_airport', 'dpt_airport', 'fares', 'subfleets'])->find($flight_id);

        if (!$flight) {
            flash()->error('Unknown flight');

            return redirect(route('frontend.flights.index'));
        }

        $apiKey = setting('simbrief.api_key');
        if (empty($apiKey)) {
            flash()->error('Invalid SimBrief API key!');

            return redirect(route('frontend.flights.index'));
        }

        // Generate SimBrief Static ID
        $static_id = $user->ident.'_'.$flight->id;

        // No aircraft selected, try to find one from a bid
        if (!$aircraft_id) {
            $bid = Bid::where(['user_id' => $user->id, 'flight_id' => $flight_id])->first();
            if ($bid) {
                $aircraft_id = $bid->aircraft_id;
            }
        }

        // No aircraft selected, show selection form
        if (!$aircraft_id) {
            $subfleet_ids = $flight->accessibleSubfleetsFor($user)->pluck('id');

            $aircraft = Aircraft::query()
                ->allowedFor($user, $flight)
                ->where('state', AircraftState::PARKED)
                ->where('status', AircraftStatus::ACTIVE)
                ->whereIn('subfleet_id', $subfleet_ids)
                ->with(['sbaircraft', 'sbairframes'])
                ->orderBy('icao')
                ->orderBy('registration')
                ->get();

            return view('flights.simbrief_aircraft', [
                'flight'    => $flight,
                'aircrafts' => $aircraft,
            ]);
        }

        // Check if a Simbrief profile already exists
        $simbrief = SimBrief::select('id')->where([
            'flight_id' => $flight_id,
            'user_id'   => $user->id,
        ])->first();

        if ($simbrief) {
            return redirect(route('frontend.simbrief.briefing', [$simbrief->id]));
        }

        if (!$this->bidService->eligibleAircraftQuery($flight, $user)->whereKey($aircraft_id)->exists()) {
            flash()->error(__('bids.aircraft_ineligible'));

            return redirect(route('frontend.flights.index'));
        }

        // SimBrief profile does not exists and everything else is ok
        // Select aircraft which will be used for calculations and details
        /** @var Aircraft $aircraft */
        $aircraft = Aircraft::with(['airline', 'sbaircraft', 'sbairframes', 'subfleet.fares'])->where('id', $aircraft_id)->first();

        if (blank($aircraft->airframeType())) {
            flash()->error(__(SimBriefPlanningService::MISSING_TYPE));

            return redirect(route('frontend.flights.index'));
        }

        // Figure out the proper fares to use for this flight/aircraft
        $all_fares = $this->fareSvc->getFareWithOverrides($aircraft->subfleet->fares, $flight->fares);

        // TODO: Reconcile the fares for this aircraft w/ proper for the flight/subfleet

        // Get passenger and baggage weights with failsafe defaults
        if ($flight->flight_type === FlightType::CHARTER_PAX_ONLY) {
            $pax_weight = setting('simbrief.charter_pax_weight', 168);
            $bag_weight = setting('simbrief.charter_baggage_weight', 28);
        } else {
            $pax_weight = setting('simbrief.noncharter_pax_weight', 185);
            $bag_weight = setting('simbrief.noncharter_baggage_weight', 35);
        }

        // Get the load factors with failsafe for loadmax if nothing is defined
        $lfactor = $flight->load_factor ?? setting('flights.default_load_factor');
        $lfactorv = $flight->load_factor_variance ?? setting('flights.load_factor_variance');

        $loadmin = $lfactor - $lfactorv;
        $loadmin = max($loadmin, 0);

        $loadmax = $lfactor + $lfactorv;
        $loadmax = min($loadmax, 100);

        if ($loadmax === 0) {
            $loadmax = 100;
        }

        if (setting('flights.use_cargo_load_factor', false)) {
            $cgolfactor = $flight->load_factor ?? setting('flights.default_cargo_load_factor');
            $cgolfactorv = $flight->load_factor_variance ?? setting('flights.cargo_load_factor_variance');

            $cgoloadmin = $cgolfactor - $cgolfactorv;
            $cgoloadmin = max($cgoloadmin, 0);

            $cgoloadmax = $cgolfactor + $cgolfactorv;
            $cgoloadmax = min($cgoloadmax, 100);

            if ($cgoloadmax === 0) {
                $cgoloadmax = 100;
            }
        } else {
            $cgoloadmin = $loadmin;
            $cgoloadmax = $loadmax;
        }

        // Load fares for passengers

        $loaddist = []; // The load distribution string

        $pax_load_sheet = [];
        $tpaxfig = 0;
        $acd_maxpax = 0;

        /** @var Fare $fare */
        foreach ($all_fares as $fare) {
            if ($fare->type !== FareType::PASSENGER) {
                continue;
            }

            if (empty($fare->capacity)) {
                continue;
            }

            $acd_maxpax += $fare->capacity;
            $count = floor(($fare->capacity * random_int($loadmin, $loadmax)) / 100);
            $tpaxfig += $count;
            $pax_load_sheet[] = [
                'id'       => $fare->id,
                'code'     => $fare->code,
                'name'     => $fare->name,
                'type'     => $fare->type,
                'capacity' => (int) $fare->capacity,
                'count'    => $count,
            ];

            $loaddist[] = $fare->code.' '.$count;
        }

        // Calculate and convert weights according to SimBrief requirements
        if (setting('units.weight') === 'kg') {
            $tpaxload = round(($pax_weight * $tpaxfig) / 2.205);
            $tbagload = round(($bag_weight * $tpaxfig) / 2.205);
        } else {
            $tpaxload = round($pax_weight * $tpaxfig);
            $tbagload = round($bag_weight * $tpaxfig);
        }

        // Load up fares for cargo
        $tcargoload = 0;
        $cargo_load_sheet = [];
        foreach ($all_fares as $fare) {
            if ($fare->type !== FareType::CARGO) {
                continue;
            }

            if (empty($fare->capacity)) {
                continue;
            }

            $count = ceil((($fare->capacity - $tbagload) * random_int($cgoloadmin, $cgoloadmax)) / 100);
            $tcargoload += $count;
            $cargo_load_sheet[] = [
                'id'       => $fare->id,
                'code'     => $fare->code,
                'name'     => $fare->name,
                'type'     => $fare->type,
                'capacity' => $fare->capacity,
                'count'    => $count,
            ];

            $loaddist[] = $fare->code.' '.$count;
        }

        $tpayload = $tpaxload + $tbagload + $tcargoload;

        $request->session()->put('simbrief_fares', array_merge($pax_load_sheet, $cargo_load_sheet));

        // Prepare SimBrief layouts, acdata json and actype code
        $layouts = SimBriefLayout::get();

        $acdata = [
            // Passenger and Baggage Weights needs to pounds, integer like 185
            'paxwgt' => $pax_weight,
            'bagwgt' => $bag_weight,
            // Airframe Weights needs to be thousands of pounds, with 3 digit precision like 85.715
            'mzfw'    => (filled($aircraft->zfw) && $aircraft->zfw->internal(0) > 0) ? round($aircraft->zfw->internal(0) / 1000, 3) : null,
            'mtow'    => (filled($aircraft->mtow) && $aircraft->mtow->internal(0) > 0) ? round($aircraft->mtow->internal(0) / 1000, 3) : null,
            'mlw'     => (filled($aircraft->mlw) && $aircraft->mlw->internal(0) > 0) ? round($aircraft->mlw->internal(0) / 1000, 3) : null,
            'hexcode' => filled($aircraft->hex_code) ? $aircraft->hex_code : null,
            'maxpax'  => $acd_maxpax,
        ];

        $actype = $aircraft->airframeType();
        $sbaircraft = filled($aircraft->sbaircraft) ? collect(json_decode((string) $aircraft->sbaircraft->details)) : null;
        $sbairframes = (setting('simbrief.use_custom_airframes', false)) ? $aircraft->sbairframes->where('source', AirframeSource::INTERNAL) : $aircraft->sbairframes;

        // Show the main simbrief form
        return view('flights.simbrief_form', [
            'user'             => $user,
            'flight'           => $flight,
            'aircraft'         => $aircraft,
            'pax_weight'       => $pax_weight,
            'bag_weight'       => $bag_weight,
            'loadmin'          => $loadmin,
            'loadmax'          => $loadmax,
            'pax_load_sheet'   => $pax_load_sheet,
            'cargo_load_sheet' => $cargo_load_sheet,
            'tpaxfig'          => $tpaxfig,
            'tpaxload'         => $tpaxload,
            'tbagload'         => $tbagload,
            'tpayload'         => $tpayload,
            'tcargoload'       => $tcargoload,
            'loaddist'         => implode(' ', $loaddist).' BAG '.$tbagload,
            'static_id'        => $static_id,
            'sbaircraft'       => $sbaircraft,
            'sbairframes'      => filled($sbairframes) ? $sbairframes : null,
            'acdata'           => json_encode($acdata),
            'actype'           => $actype,
            'layouts'          => $layouts,
        ]);
    }

    /**
     * Show the briefing
     *
     * @param string $id The OFP ID
     *
     * @deprecated Blade-theme (seven) flow, removed with seven in the next release.
     *             Themes that opt in to the SPA data (airside) use `ofp.briefing`.
     */
    public function briefing(string $id): RedirectResponse|View
    {
        if (theme_uses_spa_data()) {
            return redirect()->route('frontend.ofp.briefing', $id);
        }

        /** @var User $user */
        $user = Auth::user();

        /** @var ?SimBrief $simbrief */
        $simbrief = SimBrief::with(['flight.airline', 'pirep.airline'])->where('user_id', $user->id)->find($id);
        if (!$simbrief) {
            flash()->error('SimBrief briefing not found');

            return redirect(route('frontend.flights.index'));
        }

        $str = $simbrief->ofp->aircraft->equip;
        $wc = stripos($str, '-');
        $tr = stripos($str, '/');
        $wakecat = substr($str, 0, $wc);
        $equipment = substr($str, $wc + 1, $tr - 2);
        $transponder = substr($str, $tr + 1);

        // See if a bid exists for this flight
        $bid = Bid::where(['user_id' => $user->id, 'flight_id' => $simbrief->flight_id])->first();

        return view('flights.simbrief_briefing', [
            'user'         => $user,
            'simbrief'     => $simbrief,
            'wakecat'      => $wakecat,
            'equipment'    => $equipment,
            'transponder'  => $transponder,
            'bid'          => $bid,
            'flight'       => $simbrief->flight,
            'acars_plugin' => $this->acarsEnabled(),
        ]);
    }

    /**
     * Remove the flight_id from the SimBrief Briefing (to a create a new one)
     * or if no pirep_id is attached to the briefing delete it completely
     *
     *
     * @throws Exception
     */
    public function generate_new(Request $request): RedirectResponse
    {
        $simbrief = SimBrief::where('user_id', Auth::id())->find($request->id);

        // Invalid Simbrief ID/profile, go back to the main flight index
        if (!$simbrief) {
            return redirect(route('frontend.flights.index'));
        }

        // Cleanup the current Simbrief entry and redirect to the new generation form
        // If there isn't a PIREP ID, then delete the entry, otherwise, remove the flight
        $flight_id = $simbrief->flight_id;
        if (!$simbrief->pirep_id) {
            $simbrief->delete();
        } else {
            $simbrief->flight_id = null;
            $simbrief->save();
        }

        return redirect(route('frontend.simbrief.generate').'?flight_id='.$flight_id);
    }

    /**
     * Create a prefile of this PIREP with a given OFP. Then redirect the
     * user to the newly prefiled PIREP
     */
    public function prefile(Request $request): RedirectResponse
    {
        $sb = SimBrief::where('user_id', Auth::id())->find($request->id);
        if (!$sb) {
            return redirect(route('frontend.flights.index'));
        }

        // Redirect to the prefile page, with the flight_id and a simbrief_id
        $rd = route('frontend.pireps.create').'?sb_id='.$sb->id;

        return redirect($rd);
    }

    /**
     * Cancel the SimBrief request
     */
    public function cancel(Request $request): RedirectResponse
    {
        $sb = SimBrief::where('user_id', Auth::id())->find($request->id);
        if ($sb) {
            $sb->delete();
        }

        return redirect(route('frontend.simbrief.prefile', ['id' => $request->id]));
    }

    /**
     * Check whether the OFP was generated. Pass in two items, the flight_id and ofp_id
     * This does the actual "attachment" of the Simbrief to the flight
     */
    public function check_ofp(Request $request): JsonResponse
    {
        // A browser still caching the pre-JSON simbrief.apiv1.js polls without
        // static_id, which downloadOfp() cannot take.
        $request->validate([
            'static_id'   => ['required', 'string'],
            'ofp_id'      => ['required', 'string'],
            'flight_id'   => ['required', 'string'],
            'aircraft_id' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $static_id = $request->input('static_id');
        $ofp_id = $request->input('ofp_id');
        $flight_id = $request->input('flight_id');
        $aircraft_id = $request->input('aircraft_id');
        $fares = $request->session()->get('simbrief_fares', []);

        try {
            $simbrief = $this->simBriefSvc->downloadOfp($user, $static_id, $ofp_id, $flight_id, $aircraft_id, $fares);
        } catch (AircraftAlreadyHeld $aircraftAlreadyHeld) {
            return $aircraftAlreadyHeld->getResponse();
        }

        if (!$simbrief instanceof SimBrief) {
            $error = new AssetNotFound(new Exception(__('simbrief.ofp_not_found')));

            return $error->getResponse();
        }

        return response()->json([
            'id' => $simbrief->id,
        ]);
    }

    /**
     * Get the latest generated OFP. Pass in two additional items, the Simbrief userid and static_id
     * This will get the latest edited/regenerated of from Simbrief and update our records
     * We do not need to send the fares again, so used an empty array
     */
    public function update_ofp(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $ofp_id = $request->input('ofp_id');
        $flight_id = $request->input('flight_id');
        $aircraft_id = $request->input('aircraft_id');
        $request->input('sb_userid');
        $sb_static_id = $request->input('sb_static_id');
        $fares = [];

        try {
            $simbrief = $this->simBriefSvc->downloadOfp($user, $sb_static_id, $ofp_id, $flight_id, $aircraft_id, $fares);
        } catch (AircraftAlreadyHeld $aircraftAlreadyHeld) {
            flash()->error($aircraftAlreadyHeld->getMessage());

            return back();
        }

        if (!$simbrief instanceof SimBrief) {
            $error = new AssetNotFound(new Exception(__('simbrief.ofp_not_found')));

            return $error->getResponse();
        }

        return redirect(route('frontend.simbrief.briefing', [$ofp_id]));
    }

    /**
     * Generate the API code
     *
     *
     * @throws Exception
     */
    public function api_code(Request $request): RedirectResponse|JsonResponse
    {
        $apiKey = setting('simbrief.api_key');
        if (empty($apiKey)) {
            flash()->error('Invalid SimBrief API key!');

            return redirect(route('frontend.flights.index'));
        }

        $api_code = md5($apiKey.$request->input('api_req'));

        return response()->json([
            'api_code' => $api_code,
        ]);
    }

    public function ofpPlanning(Request $request): InertiaResponse|View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $bidId = $request->integer('bid_id') ?: null;
        $bid = $bidId === null
            ? null
            : $user->bids()->whereKey($bidId)->firstOrFail();
        $flight = $this->planningFlight(
            $user,
            $bid instanceof Bid ? $bid->flight_id : (string) $request->query('flight_id'),
        );
        $aircraftId = $bid instanceof Bid
            ? $bid->aircraft_id
            : ($request->integer('aircraft_id') ?: null);
        $this->simBriefPlanningService->assertAvailable($user, $flight);

        $existing = $this->simBriefPlanningService->existingBriefingFor($user, $flight);
        if ($existing instanceof SimBrief) {
            return redirect()->route('frontend.ofp.briefing', $existing->id);
        }

        $result = null;
        if ($aircraftId !== null) {
            try {
                $result = $this->simBriefPlanningService->begin($user, $flight, $aircraftId);
            } catch (ValidationException $exception) {
                // A GET has no form to send errors back to, so show the message over the aircraft picker.
                $request->session()->now('error', collect($exception->errors())->flatten()->first());
            }
        }

        if ($result === null) {
            return response()->themed(
                'Ofp/Simbrief/Planning',
                'ofp.planning',
                spa: fn (): array => [
                    'planning'          => null,
                    'aircraftSelection' => $this->ofpAircraftSelection($flight, $user, $bid?->id),
                ],
            );
        }

        if ($result instanceof SimBrief) {
            return redirect()->route('frontend.ofp.briefing', $result->id);
        }

        $result->load(['aircraft.airport', 'aircraft.subfleet', 'flight.airline', 'flight.arr_airport', 'flight.dpt_airport', 'flight.alt_airport']);

        return response()->themed(
            'Ofp/Simbrief/Planning',
            'ofp.planning',
            spa: fn (): array => [
                'planning' => SimBriefPlanningData::fromModels(
                    $result,
                    $flight,
                    $result->aircraft,
                    $user,
                    $this->simBriefEmbedCapability->allowed(),
                ),
                'aircraftSelection' => $this->ofpAircraftSelection($flight, $user, $bid?->id),
            ],
        );
    }

    public function ofpApiCode(Request $request, string $staticId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attempt = $this->simBriefPlanningService->attemptFor($user, $staticId);
        $request->validate(['apiRequest' => ['required', 'string', 'max:2048']]);

        return response()->json([
            'attempt'     => SimBriefAttemptData::fromModel($attempt),
            'apiCode'     => md5(setting('simbrief.api_key').$request->string('apiRequest')->toString()),
            'providerUrl' => SimBriefEmbedCapabilityService::PROVIDER_URL,
        ]);
    }

    public function ofpPoll(Request $request, string $staticId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attempt = $this->simBriefPlanningService->attemptFor($user, $staticId);

        try {
            $briefing = $this->simBriefPlanningService->download($user, $attempt);
        } catch (AircraftAlreadyHeld $aircraftAlreadyHeld) {
            return $this->aircraftHeldResponse($aircraftAlreadyHeld);
        }

        if (!$briefing instanceof SimBrief) {
            return response()->json([
                'type'    => 'ofp-not-ready',
                'message' => __('simbrief.ofp_not_ready'),
            ], 409);
        }

        return response()->json([
            'briefing'    => SimBriefBriefingData::fromModel($briefing, $user->bids()->where('flight_id', $briefing->flight_id)->first()),
            'briefingUrl' => route('frontend.ofp.briefing', $briefing->id),
        ]);
    }

    public function ofpBriefing(Request $request, string $id): InertiaResponse|View
    {
        /** @var User $user */
        $user = $request->user();
        $briefing = $this->simBriefPlanningService->briefingFor($user, $id);

        // Built once, on demand: both the page props and the render hook read it.
        $data = null;
        $briefingData = function () use (&$data, $briefing, $user): SimBriefBriefingData {
            return $data ??= SimBriefBriefingData::fromModel(
                $briefing,
                $user->bids()->where('flight_id', $briefing->flight_id)->first(),
            );
        };

        return response()->themed(
            'Ofp/Simbrief/Briefing',
            'ofp.briefing',
            // The timeline first: it loads the flight's airports with the deleted ones.
            spa: fn (): array => [
                'flightBriefing' => $this->buildFlightBriefing->handle($briefing->flight, $user, $briefing),
                'reports'        => SimBriefBriefingData::reports($briefing->ofp),
                'briefing'       => $briefingData(),
            ],
            renderHooks: fn (): array => [
                new SlotBriefingActions(
                    $briefingData()->flight,
                    $briefingData()->bid,
                    $briefingData(),
                    $briefingData()->aircraft,
                ),
            ],
        );
    }

    public function ofpCancel(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $briefing = $this->simBriefPlanningService->cancel($user, $id);

        return response()->json([
            'flightUrl' => route('frontend.flights.show', $briefing->flight_id),
        ]);
    }

    public function ofpRegenerate(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $briefing = $this->simBriefPlanningService->regenerate($user, $id);

        return response()->json([
            'planningUrl' => route('frontend.ofp.planning', [
                'flight_id'   => $briefing->flight_id,
                'aircraft_id' => $briefing->aircraft_id,
            ]),
        ]);
    }

    public function ofpEditSync(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        try {
            $briefing = $this->simBriefPlanningService->syncEdited($user, $id);
        } catch (AircraftAlreadyHeld $aircraftAlreadyHeld) {
            return $this->aircraftHeldResponse($aircraftAlreadyHeld);
        }

        if (!$briefing instanceof SimBrief) {
            return response()->json([
                'type'    => 'provider-error',
                'message' => __('simbrief.ofp_not_published'),
            ], 409);
        }

        return response()->json([
            'briefing' => SimBriefBriefingData::fromModel(
                $briefing,
                $user->bids()->where('flight_id', $briefing->flight_id)->first(),
            ),
        ]);
    }

    /**
     * The flight plan was refused because another pilot holds the aircraft:
     * a 409 the Airside client shows at once instead of polling on.
     */
    private function aircraftHeldResponse(AircraftAlreadyHeld $exception): JsonResponse
    {
        return response()->json([
            'type'    => $exception->getErrorType(),
            'message' => $exception->getMessage(),
        ], 409);
    }

    private function planningFlight(User $user, string $id): Flight
    {
        return Flight::query()
            ->visibleTo($user)
            ->whereHas('airline', fn (Builder $query) => $query->where('active', true))
            ->when(
                (bool) setting('pilots.restrict_to_company', false),
                fn (Builder $query) => $query->where('airline_id', $user->airline_id),
            )
            ->with(['airline', 'alt_airport', 'arr_airport', 'dpt_airport', 'fares'])
            ->findOrFail($id);
    }

    private function ofpAircraftSelection(Flight $flight, User $user, ?int $bidId): OFPPlanningSelectionData
    {
        return new OFPPlanningSelectionData(
            flight: FlightDetailData::fromModel($flight, $bidId ? [$flight->id => $bidId] : []),
            dispatchUrl: route('frontend.flights.dispatch', $flight->id),
            planningUrl: route('frontend.ofp.planning', $bidId
                ? ['bid_id' => $bidId]
                : ['flight_id' => $flight->id]),
            aircraftAssignmentUrl: $bidId
                ? route('frontend.flights.bid.store', $flight->id)
                : null,
            subfleets: $this->bidService->configuredSubfleets($flight)
                ->map(function (Subfleet $subfleet) use ($flight, $user): EligibleSubfleetData {
                    $eligibleAircraftCount = $this->bidService
                        ->eligibleAircraftQuery($flight, $user, $subfleet->id)
                        ->count();

                    return EligibleSubfleetData::fromModel($subfleet, $eligibleAircraftCount);
                })
                ->values()
                ->all(),
        );
    }
}
