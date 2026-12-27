<?php

namespace App\Filament\Resources\Subfleets\Resources\Aircraft\Schemas;

use App\Enums\AircraftStatus;
use App\Filament\Forms\Components\AirportSelect;
use App\Filament\Resources\Subfleets\Schemas\SubfleetForm;
use App\Models\Aircraft;
use App\Models\SimBriefAirframe;
use App\Support\Units\Mass;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class AircraftForm
{
    /** The weight columns are decimal(10,2); this fits them in kg or lbs. */
    private const int MAX_WEIGHT = 10_000_000;

    /** Form-only value of the "Use subfleet" option; the column stores NULL. */
    public const string USE_SUBFLEET = '_subfleet';

    public static function configure(Schema $schema, bool $withIdentity = true): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.aircraft_information'))
                    ->schema([
                        // On the edit page these live in the overview's drawer
                        // instead; the create page still needs them inline,
                        // because there is no overview to edit yet.
                        ...($withIdentity ? self::identityFields() : []),

                        AirportSelect::make('hub_id')
                            ->label(__('airports.home'))
                            ->airportRelationship('home'),

                        AirportSelect::make('airport_id')
                            ->label(__('airports.current'))
                            ->airportRelationship('airport'),
                    ])
                    ->aside()
                    ->description(__('filament.aircraft_information_description'))
                    ->columnSpanFull()
                    ->columns(2),

                Section::make(__('filament.aircraft_identifiers'))
                    ->schema([
                        TextInput::make('selcal')
                            ->label('SELCAL')
                            ->validationAttribute('SELCAL')
                            ->string()
                            ->rule('max:5'),

                        TextInput::make('iata')
                            ->label('IATA')
                            ->validationAttribute('IATA')
                            ->string()
                            ->rule('max:12'),

                        TextInput::make('fin')
                            ->label('FIN')
                            ->validationAttribute('FIN')
                            ->string()
                            ->rule('max:5')
                            ->unique()
                            ->validationMessages(['unique' => self::deletedAircraftMessage('fin')]),

                        TextInput::make('hex_code')
                            ->label(__('aircraft.hex_code'))
                            ->string()
                            ->rule('max:10'),

                        SubfleetForm::simbriefTypeSelect()
                            ->rule('max:25')
                            ->options(fn (?Aircraft $record, Page $livewire): array => [self::USE_SUBFLEET => __('aircraft.use_subfleet')]
                                + SubfleetForm::airframeOptions(
                                    $record?->icao ?: $record?->subfleet?->type ?: $livewire->getParentRecord()?->type,
                                ))
                            ->getOptionLabelUsing(fn (?string $value): ?string => $value === self::USE_SUBFLEET
                                ? __('aircraft.use_subfleet')
                                : SubfleetForm::airframeLabel($value))
                            // No clear button: "Use subfleet" is how the field is cleared.
                            ->selectablePlaceholder(false)
                            ->formatStateUsing(fn (?string $state): string => $state ?: self::USE_SUBFLEET)
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state === self::USE_SUBFLEET ? null : $state),
                    ])
                    ->aside()
                    ->description(__('filament.aircraft_identifiers_description'))
                    ->columnSpanFull()
                    ->columns(2),

                Section::make(__('filament.certified_weights'))
                    ->schema([
                        self::weightField('dow', __('aircraft.weights.dow')),

                        self::weightField('zfw', __('aircraft.weights.mzfw')),

                        self::weightField('mtow', __('aircraft.weights.mtow')),

                        self::weightField('mlw', __('aircraft.weights.mlw')),
                    ])
                    ->aside()
                    ->description(__('filament.aircraft_certified_weights_description'))
                    ->columnSpanFull()
                    ->columns(2),
            ]);
    }

    /**
     * Typed and shown in the admin's unit, stored in the internal one.
     */
    private static function weightField(string $name, string $label): TextInput
    {
        $display = fn (mixed $stored): ?float => blank($stored)
            ? null
            : round(Mass::make((float) $stored, config('phpvms.internal_units.mass'))->toUnit(setting('units.weight')));

        return TextInput::make($name)
            ->label($label)
            ->suffix(fn (): string => setting('units.weight'))
            ->numeric()
            ->minValue(0)
            ->maxValue(self::MAX_WEIGHT)
            ->formatStateUsing(fn (?Aircraft $record): ?float => $display($record?->getRawOriginal($name)))
            ->dehydrateStateUsing(function (mixed $state, ?Aircraft $record) use ($name, $display): mixed {
                if (blank($state)) {
                    return null;
                }

                // The form rounds, so an untouched field must not be converted back.
                $stored = $record?->getRawOriginal($name);

                return filled($stored) && (float) $state === $display($stored)
                    ? $stored
                    : Mass::make((float) $state, setting('units.weight'));
            });
    }

    /**
     * The unique indexes also count deleted aircraft, which the list hides.
     * Null keeps Filament's own "already taken" message.
     */
    private static function deletedAircraftMessage(string $column): Closure
    {
        return function (mixed $state) use ($column): ?string {
            $aircraft = Aircraft::onlyTrashed()->with('subfleet')->firstWhere($column, $state);

            return $aircraft === null ? null : __('aircraft.taken_by_deleted', [
                'aircraft' => $aircraft->name,
                'subfleet' => (string) $aircraft->subfleet?->name,
            ]);
        };
    }

    /**
     * The ICAO codes offered before the admin searches. Scoped to the
     * subfleet's type, falling back to a general slice when the type matches
     * nothing — an empty dropdown is worse than an unfiltered one.
     *
     * @return array<string, string>
     */
    private static function icaoOptions(?string $type): array
    {
        $query = fn (?string $forType): Builder => SimBriefAirframe::query()
            ->forType($forType)
            ->orderBy('icao')
            ->limit(50);

        $airframes = $query($type)->get();

        if ($airframes->isEmpty()) {
            $airframes = $query(null)->get();
        }

        return $airframes
            ->mapWithKeys(fn (SimBriefAirframe $airframe): array => [$airframe->icao => $airframe->icao.' - '.$airframe->name])
            ->all();
    }

    /**
     * SimBrief airframes matching the search, led by the typed code itself.
     *
     * The airframes table only holds what the SimBrief feed lists, so a type
     * SimBrief does not know (or a table the feed never filled) left nothing
     * to pick. Offering the typed code keeps the field editable; it is limited
     * to the four alphanumerics the `aircraft.icao` column holds.
     *
     * @return array<string, string>
     */
    private static function icaoSearchResults(string $search): array
    {
        $results = SimBriefAirframe::query()
            ->where(function (Builder $query) use ($search): void {
                $query->where('icao', 'like', sprintf('%%%s%%', $search))
                    ->orWhere('name', 'like', sprintf('%%%s%%', $search));
            })
            ->orderBy('icao')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (SimBriefAirframe $airframe): array => [$airframe->icao => $airframe->icao.' - '.$airframe->name])
            ->all();

        $code = strtoupper(trim($search));

        if (preg_match('/^[A-Z0-9]{1,4}$/', $code) === 1 && !array_key_exists($code, $results)) {
            return [$code => $code] + $results;
        }

        return $results;
    }

    /**
     * Name, registration, ICAO and status: read in the edit page's overview,
     * edited in the drawer it opens.
     *
     * @return array<int, Field>
     */
    public static function identityFields(): array
    {
        return [
            TextInput::make('name')
                ->label(__('common.name'))
                ->required()
                ->string()
                ->rule('max:50'),

            TextInput::make('registration')
                ->label(__('aircraft.registration'))
                ->required()
                ->string()
                ->rule('max:10')
                ->unique()
                ->validationMessages(['unique' => self::deletedAircraftMessage('registration')]),

            Select::make('icao')
                ->label('ICAO')
                ->searchable()
                ->native(false)
                // The opening list, before anything is typed: the type codes
                // of the subfleet this aircraft sits in. Filament hands
                // `options` to the JS regardless of the search callback, so
                // the two coexist.
                ->options(fn (?Aircraft $record, Page $livewire): array => self::icaoOptions(
                    $record?->subfleet?->type ?: $livewire->getParentRecord()?->type,
                ))
                ->getSearchResultsUsing(fn (string $search): array => self::icaoSearchResults($search))
                ->getOptionLabelUsing(function (?string $value): ?string {
                    if (blank($value)) {
                        return null;
                    }

                    $name = SimBriefAirframe::where('icao', $value)->value('name');

                    return filled($name) ? $value.' - '.$name : $value;
                }),

            Select::make('status')
                ->label(__('common.status'))
                ->options(AircraftStatus::class)
                ->required()
                ->native(false),
        ];
    }
}
