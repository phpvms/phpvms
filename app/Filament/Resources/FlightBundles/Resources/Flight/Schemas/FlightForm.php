<?php

namespace App\Filament\Resources\FlightBundles\Resources\Flight\Schemas;

use App\Enums\BundleType;
use App\Enums\FlightType;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Models\UserTour;
use App\Filament\Forms\Components\AirportSelect;
use App\Filament\Forms\StateCasts\DaysMaskStateCast;
use App\Filament\Resources\FlightBundles\FlightBundleResource;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Services\AirportService;
use App\Support\Days;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Throwable;

class FlightForm
{
    public static function configure(Schema $schema, bool $withIdentity = true): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.flight_information'))
                    ->schema([
                        // On the edit page these live in the overview's
                        // drawer instead; the create page still needs them
                        // inline, because there is no overview to edit yet.
                        ...($withIdentity ? self::identityFields() : []),

                        TextInput::make('callsign')
                            ->label(__('flights.callsign'))
                            ->string()
                            ->maxLength(10),

                        TextInput::make('pilot_pay')
                            ->minValue(-999999.99)
                            ->maxValue(999999.99)
                            ->label(__('flights.pilotpay'))
                            ->numeric()
                            ->helperText(__('filament.flight_pilot_pay_hint')),

                        Toggle::make('enabled')
                            // The create page has no record; the flight number field checks it there.
                            ->rule(fn (?Flight $record): Closure => self::enableRule($record))
                            ->label(__('common.enabled'))
                            ->belowLabel(__('filament.flight_enabled_hint'))
                            ->columnSpanFull()
                            ->inlineLabel()
                            ->inline()
                            ->offIcon(Phosphor::XLight)
                            ->offColor('danger')
                            ->onIcon(Phosphor::CheckLight)
                            ->onColor('success')
                            ->default(true),
                    ])
                    ->aside()
                    ->description(__('filament.flight_information_description'))
                    ->columnSpanFull()
                    ->columns(3),

                Section::make(__('flights.route'))
                    ->schema([
                        View::make('filament.resources.flight.route-bar')
                            ->viewData(fn (Get $get): array => self::routeBarData($get))
                            ->visible(fn (?Flight $record): bool => $record instanceof Flight)
                            ->columnSpanFull(),

                        Grid::make()->schema([
                            AirportSelect::make('dpt_airport_id')
                                ->label(__('airports.departure'))
                                ->airportRelationship('dpt_airport')
                                ->required()
                                ->afterStateUpdated(self::recalculateRoute(...)),

                            AirportSelect::make('arr_airport_id')
                                ->label(__('airports.arrival'))
                                ->airportRelationship('arr_airport')
                                ->required()
                                ->afterStateUpdated(self::recalculateRoute(...)),
                        ])
                            ->columnSpanFull()
                            ->columns(2),

                        Textarea::make('route')
                            ->label(__('flights.route')),

                        Grid::make()->schema([
                            AirportSelect::make('alt_airport_id')
                                ->label(__('flights.alternateairport'))
                                ->airportRelationship('alt_airport'),

                            TextInput::make('level')
                                ->minValue(0)
                                ->maxValue(2147483647)
                                ->label(__('flights.level'))
                                ->integer()
                                ->live(onBlur: true)
                                ->suffix(__('common.feet_short')),

                            TextInput::make('distance')
                                ->label(__('common.distance'))
                                ->minValue(0)
                                ->maxValue(999999)
                                ->integer()
                                ->live(onBlur: true)
                                ->suffix(__('common.nautical_miles_short')),
                        ])
                            ->columnSpanFull()
                            ->columns(3),
                    ])
                    ->aside()
                    ->description(__('filament.flight_route_description'))
                    ->columnSpanFull()
                    ->columns(1),

                Section::make(__('filament.scheduling'))
                    ->schema([
                        TimePicker::make('departure_time')
                            ->seconds(false)
                            ->label(__('flights.departuretime'))
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::recalculateBlockTime(...)),

                        TimePicker::make('arrival_time')
                            ->seconds(false)
                            ->label(__('flights.arrivaltime'))
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::recalculateBlockTime(...)),

                        DatePicker::make('start_date')
                            ->label(__('common.start_date'))
                            ->live()
                            ->native(false)
                            ->minDate(fn (?Flight $record): ?Carbon => $record instanceof Flight ? null : now())
                            ->visible(fn (?Flight $record): bool => !self::parentBundleOwnsDates($record)),

                        DatePicker::make('end_date')
                            ->label(__('common.end_date'))
                            ->native(false)
                            ->minDate(function (Get $get, ?Flight $record): Carbon|string|null {
                                if ($record instanceof Flight) {
                                    return $get('start_date');
                                }

                                return $get('start_date') ?? now();
                            })
                            ->visible(fn (?Flight $record): bool => !self::parentBundleOwnsDates($record)),

                        TextEntry::make('bundle_dates_message')
                            ->visible(fn (?Flight $record): bool => self::parentBundleOwnsDates($record))
                            ->state(fn (?Flight $record): HtmlString => new HtmlString(self::parentBundleOwnedDatesMessage($record)))
                            ->html()
                            ->label('')
                            ->columnSpanFull(),

                        TimePicker::make('flight_time')
                            ->seconds(false)
                            ->label(__('flights.flight_time'))
                            ->native(false)
                            ->required()
                            ->helperText(__('filament.flight_block_time_hint')),

                        ToggleButtons::make('days')
                            ->label(__('common.days_text'))
                            ->helperText(__('filament.flight_days_hint'))
                            ->options(self::dayOptions())
                            ->multiple()
                            ->inline()
                            ->grouped()
                            ->extraAttributes(['class' => 'daypick'])
                            ->stateCast(new DaysMaskStateCast())
                            ->columnSpanFull(),
                    ])
                    ->aside()
                    ->description(__('filament.flight_scheduling_description'))
                    ->columnSpanFull()
                    ->columns(2),

                Section::make(__('filament.flights.sections.loadsheet'))
                    ->schema([
                        TextInput::make('load_factor')
                            ->label(__('filament.flights.load_factor'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->stripCharacters('%')
                            ->helperText(__('filament.flight_load_factor_hint')),

                        TextInput::make('load_factor_variance')
                            ->label(__('filament.flights.load_factor_variance'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('±%')
                            ->stripCharacters('%')
                            ->helperText(__('filament.flight_load_factor_variance_hint')),
                    ])
                    ->aside()
                    ->description(__('filament.flight_loadsheet_description'))
                    ->columnSpanFull()
                    ->columns(2),

                Section::make(__('common.notes'))
                    ->schema([
                        Textarea::make('notes')
                            ->hiddenLabel()
                            ->rows(3)
                            ->placeholder(__('filament.flight_notes_placeholder'))
                            ->columnSpanFull(),
                    ])
                    ->aside()
                    ->description(__('filament.flight_notes_description'))
                    ->columnSpanFull()
                    ->columns(1),
            ]);
    }

    /**
     * The flight's identity: who operates it and how it is numbered. Shown in
     * the edit page's overview and edited through its drawer, so the two
     * places that render them stay in step.
     *
     * Every element is a Field (Select/TextInput), not just a Component --
     * EditFlight maps over these calling getName(), which only Field has.
     *
     * @return array<int, Field>
     */
    public static function identityFields(): array
    {
        return [
            Select::make('airline_id')
                ->label(__('common.airline'))
                ->relationship('airline', 'name')
                ->searchable()
                ->required()
                ->preload()
                ->native(false),

            Select::make('flight_type')
                ->label(__('flights.flighttype'))
                ->searchable()
                ->native(false)
                ->required()
                ->options(FlightType::class),

            TextInput::make('flight_number')
                ->minValue(0)
                ->rule(fn (?Flight $record, ?Page $livewire, Get $get): Closure => self::flightNumberRule($record, $livewire, $get))
                ->label(__('flights.flightnumber'))
                ->integer()
                ->maxLength(4)
                ->required(),

            TextInput::make('route_code')
                ->label(__('flights.routecode'))
                ->string()
                ->maxLength(5),

            // A tour is bid as an ordered chain, so its legs must be numbered
            // 1..N with no repeats. `flights` bundles keep route_leg exactly as
            // permissive as it has always been -- both rules go quiet there.
            TextInput::make('route_leg')
                ->minValue(0)
                ->maxValue(2147483647)
                ->label(__('flights.routeleg'))
                ->integer()
                ->required(fn (?Flight $record, ?Page $livewire): bool => self::parentBundleIsTour($record, $livewire))
                ->rules(fn (?Flight $record, ?Page $livewire): array => self::tourLegRules($record, $livewire))
                ->validationMessages([
                    'required' => __('filament.flights.tour_leg_required'),
                    'unique'   => __('filament.flights.tour_leg_duplicate'),
                ])
                ->helperText(fn (?Flight $record, ?Page $livewire): ?string => self::parentBundleIsTour($record, $livewire)
                    ? __('filament.flights.tour_leg_hint')
                    : null)
                // Warns, never blocks: the admin decides whether a live run is
                // worth disturbing. See design.md, "Admins are warned about leg
                // edits, not blocked".
                ->hint(fn (?Flight $record, ?Page $livewire): ?string => self::liveTourWarning(
                    self::resolveParentBundle($record, $livewire),
                ))
                ->hintColor('warning')
                ->hintIcon(Phosphor::WarningLight),
        ];
    }

    /**
     * Why this identity cannot be an enabled flight, or null. Mirrors the
     * `flights_dup_key_unique` index, which also counts deleted flights.
     */
    public static function duplicateError(mixed $bundleId, mixed $airlineId, mixed $number, mixed $code, mixed $leg, ?Flight $ignore = null): ?string
    {
        if ($ignore?->owner_type !== null || blank($bundleId) || blank($airlineId) || !is_numeric($number)) {
            return null;
        }

        // The model stores an empty or zero code and leg as NULL.
        $none = fn (mixed $value): bool => in_array($value, [null, '', 0, '0'], true);

        $others = Flight::withTrashed()
            ->when($ignore instanceof Flight, fn (Builder $query) => $query->whereKeyNot($ignore->getKey()))
            ->whereNull('owner_type')
            ->where(['enabled' => true, 'bundle_id' => $bundleId, 'airline_id' => $airlineId, 'flight_number' => (int) $number])
            ->when($none($code), fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('route_code')->orWhere('route_code', '')))
            ->when(!$none($code), fn (Builder $query) => $query->where('route_code', $code))
            ->when($none($leg), fn (Builder $query) => $query->whereNull('route_leg'))
            ->when(!$none($leg), fn (Builder $query) => $query->where('route_leg', (int) $leg))
            ->get(['id', 'deleted_at']);

        if ($others->isEmpty()) {
            return null;
        }

        return $others->every->trashed()
            ? __('filament.flights.duplicate_deleted')
            : __('filament.flights.duplicate');
    }

    /** The same check for a saved flight that is about to be enabled. */
    public static function enableRule(?Flight $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            if (!$record instanceof Flight || !$value) {
                return;
            }

            $error = self::duplicateError($record->bundle_id, $record->airline_id, $record->flight_number, $record->route_code, $record->route_leg, $record);

            if ($error !== null) {
                $fail($error);
            }
        };
    }

    private static function flightNumberRule(?Flight $record, ?Page $livewire, Get $get): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($record, $livewire, $get): void {
            // The identity drawer has no enabled toggle.
            if (!($get('enabled') ?? $record->enabled ?? true)) {
                return;
            }

            $error = self::duplicateError(self::resolveParentBundle($record, $livewire)?->id, $get('airline_id'), $value, $get('route_code'), $get('route_leg'), $record);

            if ($error !== null) {
                $fail($error);
            }
        };
    }

    /**
     * How many pilots are mid-tour on this bundle, phrased for an admin about
     * to change a leg, or null when nobody is or the bundle is not a tour.
     *
     * Counted off the (bundle_id, status) index on `user_tours`.
     */
    public static function liveTourWarning(?FlightBundle $bundle): ?string
    {
        if (!$bundle instanceof FlightBundle || $bundle->type !== BundleType::Tour) {
            return null;
        }

        $count = UserTour::query()
            ->where('bundle_id', $bundle->id)
            ->where('status', TourStatus::InProgress)
            ->count();

        if ($count === 0) {
            return null;
        }

        return trans_choice('filament.flights.tour_live_runs_warning', $count, ['count' => $count]);
    }

    /**
     * What deleting these flights takes with it, for the confirmation dialog, or
     * null when no pilot has a bid on any of them.
     *
     * @param array<int, string>|Builder<Flight> $flightIds
     */
    public static function deleteWarning(array|Builder $flightIds): ?string
    {
        // A tour in progress holds a bid on every leg it has yet to fly
        $stake = Bid::query()
            ->whereIn('flight_id', $flightIds)
            ->toBase()
            ->selectRaw('count(distinct user_id) as pilots, count(distinct user_tour_id) as tours')
            ->first();

        $pilots = (int) $stake->pilots;
        $tours = (int) $stake->tours;

        if ($pilots === 0) {
            return null;
        }

        return implode(' ', array_filter([
            trans_choice('filament.flights.delete_warning.pilots', $pilots, ['count' => $pilots]),
            $tours > 0 ? trans_choice('filament.flights.delete_warning.tours', $tours, ['count' => $tours]) : null,
            __('filament.flights.delete_warning.bids'),
            $tours > 0 ? __('filament.flights.delete_warning.legs') : null,
            __('filament.flights.delete_warning.restore'),
        ]));
    }

    /**
     * Uniqueness of the leg within its own tour, and nothing at all for a
     * `flights` bundle.
     *
     * Soft-deleted flights are excluded so the rule agrees with
     * FlightBundle::tourLegSequence(), which reads through the soft-delete
     * scope: a deleted flight is not occupying its leg, and blocking on one
     * would leave a gap nobody can fill.
     *
     * @return array<int, Unique>
     */
    private static function tourLegRules(?Flight $record, ?Page $livewire): array
    {
        $bundle = self::resolveParentBundle($record, $livewire);

        if (!$bundle instanceof FlightBundle || $bundle->type !== BundleType::Tour) {
            return [];
        }

        $rule = Rule::unique('flights', 'route_leg')
            ->where('bundle_id', $bundle->id)
            ->whereNull('deleted_at');

        return [$record instanceof Flight ? $rule->ignore($record) : $rule];
    }

    private static function parentBundleIsTour(?Flight $record, ?Page $livewire): bool
    {
        $bundle = self::resolveParentBundle($record, $livewire);

        return $bundle instanceof FlightBundle && $bundle->type === BundleType::Tour;
    }

    /**
     * The route band's contents, read from live form state so it tracks the
     * airports and times edited directly beneath it instead of lagging a save.
     *
     * @return array<string, string|int|null>
     */
    public static function routeBarData(Get $get): array
    {
        $departure = self::airport($get('dpt_airport_id'));
        $arrival = self::airport($get('arr_airport_id'));
        $blockTime = self::clockTime($get('flight_time'));

        return [
            // `?->` only where there is no `??` to fall back on: the coalesce
            // already swallows a property read on null, so `$departure?->name ?? ''`
            // is the nullsafe doing nothing.
            'dptIcao'       => $departure?->icao,
            'dptName'       => $departure->name ?? '',
            'arrIcao'       => $arrival?->icao,
            'arrName'       => $arrival->name ?? '',
            'departureTime' => blank($get('departure_time')) ? null : self::clockTime($get('departure_time')),
            'arrivalTime'   => blank($get('arrival_time')) ? null : self::clockTime($get('arrival_time')),
            'blockTime'     => $blockTime === '' ? '—' : $blockTime,
            'distance'      => blank($get('distance')) ? null : (int) $get('distance'),
            'level'         => blank($get('level')) ? null : intdiv((int) $get('level'), 100),
        ];
    }

    private static function airport(mixed $airportId): ?Airport
    {
        return blank($airportId) ? null : Airport::withTrashed()->find($airportId);
    }

    /**
     * Both figures a leg carries — block time and distance — belong to the pair
     * of airports, so changing either end has to redo both. Left alone, a
     * re-routed flight keeps quoting the mileage of the leg it used to be.
     */
    public static function recalculateRoute(Get $get, Set $set): void
    {
        foreach (self::routeCalculations([
            'dpt_airport_id' => $get('dpt_airport_id'),
            'arr_airport_id' => $get('arr_airport_id'),
            'departure_time' => $get('departure_time'),
            'arrival_time'   => $get('arrival_time'),
        ]) as $field => $value) {
            $set($field, $value);
        }
    }

    /**
     * @param  array{dpt_airport_id?: mixed, arr_airport_id?: mixed, departure_time?: mixed, arrival_time?: mixed} $data
     * @return array{distance?: int, flight_time?: string}
     */
    public static function routeCalculations(array $data): array
    {
        $calculations = [];
        $departureAirport = $data['dpt_airport_id'] ?? null;
        $arrivalAirport = $data['arr_airport_id'] ?? null;

        if (filled($departureAirport) && filled($arrivalAirport)) {
            $distance = app(AirportService::class)->calculateDistance($departureAirport, $arrivalAirport);

            if ($distance !== null) {
                $calculations['distance'] = (int) round($distance->toUnit('nmi'));
            }
        }

        $blockTime = self::blockTimeFromValues(
            $data['departure_time'] ?? null,
            $data['arrival_time'] ?? null,
            $departureAirport,
            $arrivalAirport,
        );

        if ($blockTime !== null) {
            $calculations['flight_time'] = $blockTime;
        }

        return $calculations;
    }

    /**
     * Derive block time from the scheduled local times and the two airports'
     * timezones, and write it into flight_time.
     *
     * A leg is quoted in each end's local clock, so the elapsed time is only
     * visible once both are pulled to UTC — KATL 06:25 to KAUS 08:15 is 2:50,
     * not the 1:50 the raw clock difference suggests. Both are anchored to the
     * same calendar date so each end resolves its own DST offset for that day.
     *
     * Leaves the existing value alone when anything it needs is missing: a
     * required field is worse blanked than stale.
     */
    public static function recalculateBlockTime(Get $get, Set $set): void
    {
        $blockTime = self::blockTimeFrom($get);

        if ($blockTime !== null) {
            $set('flight_time', $blockTime);
        }
    }

    /** @return string|null `H:i`, or null when it cannot be worked out */
    private static function blockTimeFrom(Get $get): ?string
    {
        return self::blockTimeFromValues(
            $get('departure_time'),
            $get('arrival_time'),
            $get('dpt_airport_id'),
            $get('arr_airport_id'),
        );
    }

    private static function blockTimeFromValues(
        mixed $departure,
        mixed $arrival,
        mixed $departureAirport,
        mixed $arrivalAirport,
    ): ?string {
        if (blank($departure) || blank($arrival)) {
            return null;
        }

        $departureZone = self::airportTimezone($departureAirport);
        $arrivalZone = self::airportTimezone($arrivalAirport);

        if ($departureZone === null || $arrivalZone === null) {
            return null;
        }

        $date = CarbonImmutable::now()->toDateString();

        try {
            $departsAt = CarbonImmutable::parse($date.' '.self::clockTime($departure), $departureZone);
            $arrivesAt = CarbonImmutable::parse($date.' '.self::clockTime($arrival), $arrivalZone);
        } catch (Throwable) {
            return null;
        }

        // An arrival at or before the departure is the next day: red-eyes are
        // ordinary, a zero or negative block time is not.
        if ($arrivesAt <= $departsAt) {
            $arrivesAt = $arrivesAt->addDay();
        }

        $minutes = $departsAt->diffInMinutes($arrivesAt);

        return sprintf('%02d:%02d', intdiv((int) $minutes, 60), (int) $minutes % 60);
    }

    /**
     * A TimePicker hands back either a bare clock time or a full datetime
     * depending on how it was filled; only the clock part is wanted, and it
     * must not be read in the app timezone on the way through.
     */
    private static function clockTime(mixed $value): string
    {
        $value = $value instanceof DateTimeInterface
            ? $value->format('H:i')
            : (string) $value;

        return str_contains($value, ' ')
            ? substr((string) strrchr($value, ' '), 1, 5)
            : substr($value, 0, 5);
    }

    private static function airportTimezone(mixed $airportId): ?string
    {
        if (blank($airportId)) {
            return null;
        }

        $timezone = Airport::withTrashed()->whereKey($airportId)->value('timezone');

        return blank($timezone) ? null : (string) $timezone;
    }

    /**
     * Two-letter day labels for the operating-days picker, keyed by the
     * Days::* bitmask constant. Carbon supplies the localised abbreviations
     * (Mo, Tu, We ...) so the row stays narrow in any locale.
     *
     * @return array<int, string>
     */
    private static function dayOptions(): array
    {
        $monday = Carbon::now()->startOfWeek(CarbonInterface::MONDAY);

        $options = [];
        foreach (Days::$isoDayMap as $iso => $mask) {
            $options[$mask] = $monday->copy()->addDays($iso - 1)->minDayName;
        }

        return $options;
    }

    /**
     * Resolve the parent FlightBundle from the record, the nested resource
     * page, or the route.
     *
     * The page is consulted because the create page has no record yet and,
     * under Livewire, no route parameter either -- `parentRecord` is how
     * Filament carries the bundle there, and how the tests mount it.
     *
     * Per-request memoization is provided by Laravel's container; we register
     * a shared instance keyed by the route parameter on first lookup so the 4
     * form closures that consult this method don't each hit the DB. The
     * container is reset between requests, between Pest tests, and per queue
     * job, so stale-instance leaks (the bug a `static` cache would cause when
     * PKs are reused across tests) are not possible.
     */
    private static function resolveParentBundle(?Flight $record = null, ?Page $livewire = null): ?FlightBundle
    {
        if ($record instanceof Flight) {
            if ($record->relationLoaded('bundle')) {
                $bundle = $record->bundle;
                if ($bundle instanceof FlightBundle) {
                    return $bundle;
                }
            }

            if ($record->bundle_id !== null) {
                return $record->bundle;
            }
        }

        if ($livewire instanceof Page) {
            $parent = $livewire->getParentRecord();

            if ($parent instanceof FlightBundle) {
                return $parent;
            }
        }

        $route = request()->route();
        if ($route !== null) {
            $value = $route->parameter('flight_bundle');
            if ($value instanceof FlightBundle) {
                return $value;
            }

            if (is_scalar($value)) {
                $key = 'phpvms.flight_form.bundle.'.$value;
                if (app()->bound($key)) {
                    return app($key);
                }

                $bundle = FlightBundle::query()->find($value);
                app()->instance($key, $bundle);

                return $bundle;
            }
        }

        return null;
    }

    private static function parentBundleOwnsDates(?Flight $record = null): bool
    {
        $bundle = self::resolveParentBundle($record);

        return $bundle instanceof FlightBundle && $bundle->has_dates;
    }

    private static function parentBundleOwnedDatesMessage(?Flight $record = null): string
    {
        $bundle = self::resolveParentBundle($record);

        if (!$bundle instanceof FlightBundle) {
            return '';
        }

        return __('filament.flights.bundle_owned_dates_message', [
            'bundle' => e($bundle->name),
            'start'  => e($bundle->start_date?->toFormattedDateString() ?? '—'),
            'end'    => e($bundle->end_date?->toFormattedDateString() ?? '—'),
            'url'    => e(FlightBundleResource::getUrl('edit', ['record' => $bundle])),
        ]);
    }

    /**
     * Four-state status badge derived from flight + bundle state.
     *
     * @return array{0: string, 1: string} [label, color]
     */
    public static function flightStatusBadge(Flight $record): array
    {
        if (!$record->enabled) {
            return [__('filament.flights.status.disabled'), 'danger'];
        }

        $bundle = $record->bundle;
        $bundleBlocking = $bundle instanceof FlightBundle
            && ($bundle->deleted_at !== null || !$bundle->enabled);

        if ($bundleBlocking) {
            return [__('filament.flights.status.disabled_by_bundle'), 'danger'];
        }

        if ($record->visible) {
            return [__('filament.flights.status.enabled_in_window'), 'success'];
        }

        return [__('filament.flights.status.enabled_out_of_window'), 'warning'];
    }
}
