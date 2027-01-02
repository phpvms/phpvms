<?php

namespace App\Filament\Imports;

use App\Enums\FlightType;
use App\Exceptions\AirportDeleted;
use App\Features\Fleet\Actions\AssignFleet;
use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetAssignMode;
use App\Features\Fleet\Enums\FleetOwner;
use App\Filament\Resources\FlightBundles\Resources\Flight\Schemas\FlightForm;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Fare;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use App\Services\AirportService;
use App\Services\BidService;
use App\Services\FareService;
use App\Services\FlightService;
use App\Support\Days;
use App\Support\FlightTimeParser;
use App\Support\Units\Distance;
use App\Support\Utils;
use Closure;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Override;

/**
 * @property Flight $record
 */
class FlightImporter extends Importer
{
    protected static ?string $model = Flight::class;

    /** Names of a skipped aircraft or group shown in the notification; the log has them all. */
    private const int SHOWN_NAMES = 10;

    /** The aircraft and groups of the current row that exist. */
    private FleetSelection $fleet;

    /** @var array{aircraft: list<string>, fleet_groups: list<string>} names of the current row that do not */
    private array $unknownFleet = ['aircraft' => [], 'fleet_groups' => []];

    /** @var list<string> groups of the current row, when it lists nothing but groups with nothing live in them */
    private array $emptyGroups = [];

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('airline')
                ->requiredMapping()
                ->relationship(resolveUsing: fn (?string $state): ?Airline => self::airline($state))
                ->rules(['required']),

            ImportColumn::make('flight_number')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'integer']),

            ImportColumn::make('callsign')
                ->rules(['max:10']),

            ImportColumn::make('route_code')
                ->rules(['max:5']),

            ImportColumn::make('route_leg')
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('dpt_airport')
                ->requiredMapping()
                ->fillRecordUsing(function (Flight $record, string $state): void {
                    $record->dpt_airport_id = self::airport($state)->id;
                })
                ->rules(['required']),

            ImportColumn::make('arr_airport')
                ->requiredMapping()
                ->fillRecordUsing(function (Flight $record, string $state): void {
                    $record->arr_airport_id = self::airport($state)->id;
                })
                ->rules(['required']),

            ImportColumn::make('bundle_id')
                ->numeric()
                ->rules(['nullable', 'integer', 'exists:flight_bundles,id'])
                ->fillRecordUsing(function (Flight $record, ?string $state): void {
                    // A blank cell keeps the flight where it is; beforeSave() places new ones.
                    if ($state !== null && $state !== '') {
                        $record->bundle_id = (int) $state;
                    }
                }),

            ImportColumn::make('alt_airport')
                ->fillRecordUsing(function (Flight $record, ?string $state): void {
                    if ($state) {
                        $record->alt_airport_id = self::airport($state)->id;
                    }
                }),

            ImportColumn::make('dpt_time')
                ->rules(['max:10'])
                ->fillRecordUsing(function (Flight $record, ?string $state): void {
                    if ($state !== null && $state !== '') {
                        $record->setAttribute('departure_time', FlightTimeParser::parse($state));
                    }
                }),

            ImportColumn::make('arr_time')
                ->rules(['max:10'])
                ->fillRecordUsing(function (Flight $record, ?string $state): void {
                    if ($state !== null && $state !== '') {
                        $record->setAttribute('arrival_time', FlightTimeParser::parse($state));
                    }
                }),

            ImportColumn::make('level')
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('distance')
                ->fillRecordUsing(function (Flight $record, ?float $state): void {
                    $record->distance = $state === null ? null : Distance::make($state, setting('units.distance'));
                })
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('flight_time')
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('flight_type')
                ->requiredMapping()
                ->rules(['required', Rule::enum(FlightType::class)]),

            ImportColumn::make('load_factor')
                ->numeric()
                ->rules(['nullable', 'numeric', 'min:0', 'max:100']),

            ImportColumn::make('load_factor_variance')
                ->numeric()
                ->rules(['nullable', 'numeric', 'min:0', 'max:100']),

            ImportColumn::make('route')
                ->fillRecordUsing(function (Flight $record, ?string $state): void {
                    $record->route = strtoupper((string) $state);
                }),

            ImportColumn::make('pilot_pay')
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('notes'),

            ImportColumn::make('days')
                ->fillRecordUsing(function (Flight $record, ?string $state): void {
                    $record->days = self::setDays($state);
                }),

            ImportColumn::make('start_date')
                ->rules(['nullable', 'date']),

            ImportColumn::make('end_date')
                ->rules(['nullable', 'date']),

            ImportColumn::make('enabled')
                ->guess(['active'])
                ->fillRecordUsing(function (Flight $record, ?bool $state): void {
                    if ($state !== null) {
                        $record->enabled = $state;
                    }
                })
                ->boolean()
                ->rules(['nullable', 'boolean']),

            ImportColumn::make('event')
                ->guess(['event_id'])
                ->relationship(),

            ImportColumn::make('user')
                ->guess(['user_id'])
                ->relationship(),

            ImportColumn::make('owner_type')
                ->rules(['max:191']),

            ImportColumn::make('owner_id')
                ->rules(['max:36']),

            ImportColumn::make('subfleets')
                ->fillRecordUsing(function (): void {}),

            ImportColumn::make('aircraft')
                ->fillRecordUsing(function (): void {}),

            ImportColumn::make('fleet_groups')
                ->fillRecordUsing(function (): void {}),

            ImportColumn::make('fares')
                ->fillRecordUsing(function (): void {}),

            ImportColumn::make('fields')
                ->fillRecordUsing(function (): void {}),
        ];
    }

    #[Override]
    public function resolveRecord(): Flight
    {
        $airline = self::airline($this->data['airline'] ?? null);

        // Missing a required value: validation reports it.
        if (!$airline instanceof Airline || blank($this->data['dpt_airport'] ?? null) || blank($this->data['arr_airport'] ?? null)) {
            return new Flight();
        }

        $match = [
            'airline_id'     => $airline->id,
            'flight_number'  => $this->data['flight_number'] ?? null,
            'dpt_airport_id' => self::airport($this->data['dpt_airport'])->id,
            'arr_airport_id' => self::airport($this->data['arr_airport'])->id,
        ];

        // Every identifying column the file has is part of the match; one it
        // lacks is not, so a partial file can still update.
        foreach (['route_code', 'route_leg', 'days', 'owner_type', 'owner_id'] as $column) {
            if (blank($this->columnMap[$column] ?? null)) {
                continue;
            }

            $value = $this->data[$column] ?? null;
            $match[$column] = $column === 'days' ? self::setDays($value) : (filled($value) ? $value : null);
        }

        // A blank bundle_id is a placement for new flights, not an identity.
        if (filled($this->data['bundle_id'] ?? null)) {
            $match['bundle_id'] = (int) $this->data['bundle_id'];
        }

        if (Flight::withTrashed()->where($match)->count() > 1) {
            throw new RowImportFailedException(__('filament.import_errors.ambiguous_flight'));
        }

        /** @var Flight */
        return $this->findOrNew($match);
    }

    protected function beforeSave(): void
    {
        try {
            app(FlightService::class)->refuseDeletedAirports($this->record);
        } catch (AirportDeleted $airportDeleted) {
            throw new RowImportFailedException($airportDeleted->getMessage(), previous: $airportDeleted);
        }

        if (blank($this->record->bundle_id)) {
            $this->record->bundle_id = $this->getImportBundleId()
                ?? throw new RowImportFailedException(__('filament.import_errors.no_flight_bundle'));
        }

        if (!$this->record->exists) {
            $this->record->enabled ??= false;
        }

        if (blank($this->record->getAttributes()['distance'] ?? null)) {
            $this->record->distance = app(AirportService::class)->calculateDistance($this->record->dpt_airport_id, $this->record->arr_airport_id);
        }

        $this->resolveFleet();
    }

    #[Override]
    public static function deleteExisting(mixed $choice): ?Closure
    {
        $flights = Flight::query()
            ->whereHas('bids')
            ->when($choice === 'core', fn (Builder $query) => $query->whereNull('owner_type'))
            ->with('airline')
            ->get();

        // Neither delete fires model events, so FlightObserver never sees them.
        if ($choice === 'all') {
            DB::table('fleet_assignments')->whereNotNull('flight_id')->delete();

            foreach (['flights', 'flight_field_values'] as $table) {
                DB::table($table)->delete();
            }
        } else {
            Flight::whereNull('owner_type')->delete();
        }

        // After the commit: pilots are told only about flights that are gone.
        return fn () => app(BidService::class)->removeBidsForFlights($flights);
    }

    #[Override]
    protected static function unitNote(): ?string
    {
        return __('filament.import_units_flights', ['distance' => setting('units.distance')]);
    }

    #[Override]
    protected static function deleteField(): Field
    {
        return Select::make('deletePrevious')
            ->label(__('filament.import_delete_existing'))
            ->options(['none' => __('filament.import_delete_none'), 'all' => __('filament.import_delete_all'), 'core' => __('filament.import_delete_core')])
            ->visible(fn (): bool => Gate::allows('deleteAny', Flight::class))
            ->live()
            ->helperText(fn (?string $state): ?string => in_array($state, ['all', 'core'], true)
                ? FlightForm::deleteWarning(Flight::query()
                    ->when($state === 'core', fn (Builder $query) => $query->whereNull('owner_type'))
                    ->select('id'))
                : null);
    }

    protected function afterSave(): void
    {
        if (array_key_exists('subfleets', $this->data) && $this->data['subfleets'] != '') {
            $this->processSubfleets($this->record, $this->data['subfleets']);
        }

        app(AssignFleet::class)->handle(FleetOwner::Flight, [$this->record->id], $this->fleet, FleetAssignMode::Add);

        if (array_key_exists('fares', $this->data) && $this->data['fares'] != '') {
            $this->processFares($this->record, $this->data['fares']);
        }

        if (array_key_exists('fields', $this->data) && $this->data['fields'] != '') {
            $this->processFields($this->record, $this->data['fields']);
        }

        // Last, so that a row that fails reports only its error.
        $this->reportFleet();
    }

    /**
     * Finds what the `aircraft` and `fleet_groups` columns name, and refuses a
     * row that names something unknown and nothing a flight can accept: saved,
     * the flight would be open to its bundle's or the whole fleet. A row of
     * known but empty groups passes, as its flight was open when exported.
     */
    private function resolveFleet(): void
    {
        $registrations = Utils::parseNameList($this->data['aircraft'] ?? null);
        $groupNames = Utils::parseNameList($this->data['fleet_groups'] ?? null);

        $aircraft = $this->findAircraft($registrations);

        $groups = $groupNames === [] ? collect() : FleetGroup::query()
            ->pluck('id', 'name')
            ->keyBy(fn (int $id, string $name): string => FleetGroup::normalizeName($name))
            ->only(array_map(FleetGroup::normalizeName(...), $groupNames));

        $this->fleet = new FleetSelection(aircraftIds: array_values(array_unique($aircraft)), groupIds: $groups->values()->all());
        $this->unknownFleet = [
            'aircraft'     => array_values(array_filter($registrations, fn (string $name): bool => !isset($aircraft[$name]))),
            'fleet_groups' => array_values(array_filter($groupNames, fn (string $name): bool => !$groups->has(FleetGroup::normalizeName($name)))),
        ];

        $this->emptyGroups = [];

        // A subfleet that does not exist is created, so naming one is enough.
        if ($aircraft !== []
            || $this->subfleetTypes($this->data['subfleets'] ?? null) !== []
            || FleetGroup::query()->whereKey($groups->values())->live()->exists()) {
            return;
        }

        $unknown = array_merge(...array_values($this->unknownFleet));

        if ($unknown !== []) {
            throw new RowImportFailedException(__('filament.import_errors.fleet_not_found', ['names' => implode(', ', $unknown)]));
        }

        $this->emptyGroups = $groupNames;
    }

    /**
     * Whatever the case, which only some databases ignore. An exact match wins,
     * because the others can hold both N1 and n1.
     *
     * @param  list<string>       $registrations
     * @return array<string, int> aircraft id by the registration asked for
     */
    private function findAircraft(array $registrations): array
    {
        if ($registrations === []) {
            return [];
        }

        $lower = array_map(Str::lower(...), $registrations);

        $found = Aircraft::query()
            // No flight accepts an aircraft of a deleted subfleet.
            ->has('subfleet')
            ->where(fn (Builder $query): Builder => $query
                ->whereIn('registration', $registrations)
                ->orWhereRaw('lower(registration) in ('.implode(', ', array_fill(0, count($lower), '?')).')', $lower))
            ->orderByDesc('id')
            ->pluck('id', 'registration');
        $anyCase = $found->keyBy(fn (int $id, string $registration): string => Str::lower($registration));

        return collect($registrations)
            ->mapWithKeys(fn (string $name): array => [$name => $found->get($name) ?? $anyCase->get(Str::lower($name))])
            ->filter()
            ->all();
    }

    /**
     * A saved row has no message of its own in Filament, so the names wait for
     * the notification that ends the import. In the cache, because each chunk of
     * the file is a separate job.
     */
    private function reportFleet(): void
    {
        $unknown = array_filter($this->unknownFleet);

        if ($unknown !== []) {
            Log::warning('Flight '.$this->record->ident.' was imported without what was not found: '
                .collect($unknown)->map(fn (array $names, string $column): string => $column.' '.implode(', ', $names))->implode('; '));
        }

        // An existing flight may already list something else that it accepts.
        $emptyGroups = $this->emptyGroups !== []
            && FleetAssignment::query()->where('flight_id', $this->record->id)->live()->doesntExist()
                ? $this->emptyGroups
                : [];

        if ($emptyGroups !== []) {
            Log::warning('Flight '.$this->record->ident.' lists only empty fleet groups, so it is open to the fleet of its bundle or a wider one: '
                .implode(', ', $emptyGroups));
        }

        $report = array_filter([...$unknown, 'empty_groups' => $emptyGroups]);

        if ($report === []) {
            return;
        }

        $key = self::fleetReportKey($this->import);
        $all = Cache::get($key, []);

        foreach ($report as $column => $names) {
            $all[$column] = array_values(array_unique([...$all[$column] ?? [], ...$names]));
        }

        Cache::put($key, $all, now()->addDay());
    }

    private static function fleetReportKey(Import $import): string
    {
        return 'flight-import:'.$import->getKey().':fleet-report';
    }

    /**
     * What the finished import skipped and which groups it found empty, as HTML,
     * or null when there is nothing to say.
     */
    private static function fleetNotice(Import $import): ?string
    {
        // A "delete existing" import that failed was rolled back as a whole.
        $report = $import->successful_rows > 0 ? Cache::get(self::fleetReportKey($import), []) : [];

        if ($report === []) {
            return null;
        }

        $groups = __('filament.fleet_groups.plural_label');
        $lines = [];

        if (isset($report['aircraft']) || isset($report['fleet_groups'])) {
            $lines[] = __('filament.import_fleet_skipped');
            $lines[] = self::shownNames(__('common.aircraft'), $report['aircraft'] ?? []);
            $lines[] = self::shownNames($groups, $report['fleet_groups'] ?? []);
        }

        if (isset($report['empty_groups'])) {
            $lines[] = __('filament.import_fleet_empty_groups');
            $lines[] = self::shownNames($groups, $report['empty_groups']);
        }

        return implode('<br>', array_filter($lines));
    }

    /**
     * @param list<string> $names
     */
    private static function shownNames(string $label, array $names): ?string
    {
        if ($names === []) {
            return null;
        }

        $more = count($names) - self::SHOWN_NAMES;

        return $label.': '.e(implode(', ', array_slice($names, 0, self::SHOWN_NAMES)))
            .($more > 0 ? ' '.trans_choice('filament.import_fleet_skipped_more', $more) : '');
    }

    #[Override]
    public static function getCompletedNotificationBody(Import $import): string
    {
        return implode('<br>', array_filter([parent::getCompletedNotificationBody($import), self::fleetNotice($import)]));
    }

    #[Override]
    public static function modifyCompletedNotification(Notification $notification, Import $import): Notification
    {
        return self::fleetNotice($import) === null ? $notification : $notification->warning();
    }

    private static function setDays(?string $state): int
    {
        if (in_array($state, [null, '', '0'], true)) {
            return 0;
        }

        $days = [];
        if (str_contains($state, '1')) {
            $days[] = Days::MONDAY;
        }

        if (str_contains($state, '2')) {
            $days[] = Days::TUESDAY;
        }

        if (str_contains($state, '3')) {
            $days[] = Days::WEDNESDAY;
        }

        if (str_contains($state, '4')) {
            $days[] = Days::THURSDAY;
        }

        if (str_contains($state, '5')) {
            $days[] = Days::FRIDAY;
        }

        if (str_contains($state, '6')) {
            $days[] = Days::SATURDAY;
        }

        if (str_contains($state, '7')) {
            $days[] = Days::SUNDAY;
        }

        return Days::getDaysMask($days);
    }

    /**
     * @return list<string>
     */
    private function subfleetTypes(?string $col): array
    {
        return collect(Utils::parseMultiColumnValues((string) $col))
            ->map(fn (mixed $type): string => trim((string) $type))
            ->reject(fn (string $type): bool => in_array($type, ['', '0'], true))
            ->values()
            ->all();
    }

    private function processSubfleets(Flight $flight, string $col): void
    {
        $count = 0;
        foreach ($this->subfleetTypes($col) as $subfleet_type) {
            $subfleet = Subfleet::firstOrCreate(
                ['type' => $subfleet_type],
                [
                    'name'       => $subfleet_type,
                    'airline_id' => $flight->airline_id,
                ]
            );

            $subfleet->save();

            // sync
            $flight->subfleets()->syncWithoutDetaching([$subfleet->id]);
            $count++;
        }

        Log::info('Subfleets added/processed: '.$count);
    }

    private function processFares(Flight $flight, ?string $state): void
    {
        $fares = Utils::parseMultiColumnValues($state);
        foreach ($fares as $fare_code => $fare_attributes) {
            if (\is_int($fare_code)) {
                $fare_code = $fare_attributes;
                $fare_attributes = [];
            }

            $fare = Fare::firstOrCreate(['code' => $fare_code], ['name' => $fare_code]);
            app(FareService::class)->setForFlight($flight, $fare, $fare_attributes);
            $fare->save();
        }
    }

    /**
     * Parse all of the subfields
     */
    private function processFields(Flight $flight, ?string $col): void
    {
        $pass_fields = [];
        $fields = Utils::parseMultiColumnValues($col);

        foreach ($fields as $field_name => $field_value) {
            $pass_fields[] = [
                'name'  => $field_name,
                'value' => $field_value,
            ];
        }

        app(FlightService::class)->updateCustomFields($flight, $pass_fields);
    }

    /**
     * Filament import-options form: lets the admin pick a target bundle for rows
     * whose `bundle_id` column is empty. Defaults to the seeded "Default" bundle.
     */
    #[Override]
    public static function getOptionsFormComponents(): array
    {
        return [
            ...parent::getOptionsFormComponents(),
            Select::make('bundle_id')
                ->label(__('filament.flights.fields.bundle'))
                ->relationship('bundle', 'name', modifyQueryUsing: fn (Builder $query) => $query->orderBy('name'))
                ->default(fn (Component $livewire): ?int => $livewire instanceof RelationManager && $livewire->getOwnerRecord() instanceof FlightBundle
                    ? $livewire->getOwnerRecord()->getKey()
                    : FlightBundle::query()->where('name', 'Default')->value('id'))
                ->preload()
                ->required(),
        ];
    }

    /**
     * Resolve the bundle id to use for a row whose CSV `bundle_id` is empty.
     * Reads from the import-options form first, falls back to the "Default" bundle.
     */
    public function getImportBundleId(): ?int
    {
        $optionId = $this->getOptions()['bundle_id'] ?? null;

        if ($optionId !== null && $optionId !== '') {
            return (int) $optionId;
        }

        $id = FlightBundle::query()->where('name', 'Default')->value('id');

        return $id === null ? null : (int) $id;
    }
}
