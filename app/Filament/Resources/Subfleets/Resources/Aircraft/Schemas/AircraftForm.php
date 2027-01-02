<?php

namespace App\Filament\Resources\Subfleets\Resources\Aircraft\Schemas;

use App\Enums\AircraftStatus;
use App\Features\Aircraft\Actions\AirframeWeights;
use App\Features\Aircraft\Actions\GenerateFin;
use App\Features\Aircraft\Actions\GenerateRegistration;
use App\Features\Aircraft\Actions\GenerateSelcal;
use App\Filament\Forms\Components\AirportSelect;
use App\Filament\Resources\Subfleets\Schemas\SubfleetForm;
use App\Models\Aircraft;
use App\Models\SimBriefAircraft;
use App\Models\SimBriefAirframe;
use App\Models\Subfleet;
use App\Support\ICAO;
use App\Support\Units\Mass;
use Closure;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Page;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rules\Unique;

class AircraftForm
{
    /** The weight columns are decimal(10,2); this fits them in kg or lbs. */
    private const int MAX_WEIGHT = 10_000_000;

    /** Form-only value of the "Use subfleet" option; the column stores NULL. */
    public const string USE_SUBFLEET = '_subfleet';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.aircraft_information'))
                    ->schema([
                        self::nameField(),

                        self::registrationField(),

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

                                $name = SimBriefAircraft::where('icao', $value)->value('name');

                                return filled($name) ? $value.' - '.$name : $value;
                            })
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                foreach (app(AirframeWeights::class)->handle($state) as $field => $weight) {
                                    $set($field, $weight);
                                }

                                // An airframe of the old type would go to SimBrief with the new ICAO.
                                // One SimBrief does not list is the admin's own, so it stays.
                                $airframeTypes = SimBriefAirframe::where('airframe_id', $get('simbrief_type'))->pluck('icao');

                                if (filled($state) && $airframeTypes->isNotEmpty() && !$airframeTypes->contains($state)) {
                                    $set('simbrief_type', self::USE_SUBFLEET);
                                }
                            }),

                        Select::make('status')
                            ->label(__('common.status'))
                            ->options(AircraftStatus::class)
                            ->required()
                            ->native(false),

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
                            ->rule('max:5')
                            ->suffixAction(self::generateAction('selcal', fn (): string => app(GenerateSelcal::class)->handle())),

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
                            // Two airlines may use the same FIN.
                            ->unique(modifyRuleUsing: fn (Unique $rule, ?Aircraft $record, object $livewire): Unique => $rule->where(
                                fn (QueryBuilder $query): QueryBuilder => $query->whereIn(
                                    'subfleet_id',
                                    Subfleet::withTrashed()->where('airline_id', self::subfleetOf($record, $livewire)?->airline_id)->select('id'),
                                ),
                            ))
                            ->validationMessages(['unique' => self::deletedAircraftMessage('fin', withinAirline: true)])
                            ->suffixAction(self::generateAction(
                                'fin',
                                fn (?Aircraft $record, object $livewire): string => app(GenerateFin::class)->handle(self::subfleetOf($record, $livewire)?->airline_id),
                            )),

                        TextInput::make('hex_code')
                            ->label(__('aircraft.hex_code'))
                            ->string()
                            ->rule('max:10')
                            ->suffixAction(self::generateAction(
                                'hex_code',
                                fn (?Aircraft $record, object $livewire): string => ICAO::createHexCode(self::countryOf($record, $livewire)),
                            )),

                        SubfleetForm::simbriefTypeSelect()
                            ->rule('max:25')
                            ->options(fn (Get $get, ?Aircraft $record, Page $livewire): array => [self::USE_SUBFLEET => __('aircraft.use_subfleet')]
                                + SubfleetForm::airframeOptions(
                                    $get('icao') ?: $record?->subfleet?->type ?: $livewire->getParentRecord()?->type,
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

    /** An icon button inside the input that fills it; nothing is saved until the form is. */
    private static function generateAction(string $field, Closure $generate): Action
    {
        $label = __('aircraft.generate.'.$field);

        return Action::make('generate_'.$field)
            ->label($label)
            ->tooltip($label)
            ->icon(Phosphor::MagicWandLight)
            ->action(fn (Set $set, ?Aircraft $record, object $livewire): mixed => $set($field, $generate($record, $livewire)));
    }

    public static function nameField(): TextInput
    {
        return TextInput::make('name')
            ->label(__('common.name'))
            ->required()
            ->string()
            ->rule('max:50');
    }

    /** `$ignoreRecord` is false when the form creates a copy of its record. */
    public static function registrationField(bool $ignoreRecord = true): TextInput
    {
        return TextInput::make('registration')
            ->label(__('aircraft.registration'))
            ->required()
            ->string()
            ->rule('max:10')
            ->unique(Aircraft::class, ignoreRecord: $ignoreRecord)
            ->validationMessages(['unique' => self::deletedAircraftMessage('registration')])
            ->suffixAction(self::generateAction(
                'registration',
                fn (?Aircraft $record, object $livewire): string => app(GenerateRegistration::class)->handle(self::countryOf($record, $livewire)),
            ));
    }

    /** The country of the airline that owns the aircraft. */
    private static function countryOf(?Aircraft $record, object $livewire): ?string
    {
        return self::subfleetOf($record, $livewire)?->airline?->country;
    }

    /** A new aircraft has no record yet; its subfleet is the page's parent, or the list's owner. */
    private static function subfleetOf(?Aircraft $record, object $livewire): ?Subfleet
    {
        return $record->subfleet
            ?? ($livewire instanceof RelationManager ? $livewire->getOwnerRecord() : $livewire->getParentRecord());
    }

    /**
     * The unique rules also count deleted aircraft, which the list hides.
     * Null keeps Filament's own "already taken" message.
     */
    private static function deletedAircraftMessage(string $column, bool $withinAirline = false): Closure
    {
        return function (mixed $state, ?Aircraft $record, object $livewire) use ($column, $withinAirline): ?string {
            $aircraft = Aircraft::onlyTrashed()
                ->when($withinAirline, fn (Builder $query): Builder => $query->inFleetOf(self::subfleetOf($record, $livewire)?->airline_id))
                ->with(['subfleet' => fn (Relation $query): Relation => $query->withoutGlobalScope(SoftDeletingScope::class)])
                ->firstWhere($column, $state);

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
        $query = fn (?string $forType): Builder => SimBriefAircraft::query()
            ->forType($forType)
            ->orderBy('icao')
            ->limit(50);

        $types = $query($type)->get();

        if ($types->isEmpty()) {
            $types = $query(null)->get();
        }

        return self::icaoLabels($types);
    }

    /**
     * SimBrief types matching the search by code or name, led by the typed code itself.
     *
     * The table only holds what the SimBrief feed lists, so a type SimBrief
     * does not know (or a table the feed never filled) left nothing to pick.
     * Offering the typed code keeps the field editable; it is limited to the
     * four alphanumerics the `aircraft.icao` column holds.
     *
     * @return array<string, string>
     */
    private static function icaoSearchResults(string $search): array
    {
        $results = self::icaoLabels(SimBriefAircraft::query()
            // whereLike ignores case on Postgres too.
            ->where(function (Builder $query) use ($search): void {
                $query->whereLike('icao', sprintf('%%%s%%', $search))
                    ->orWhereLike('name', sprintf('%%%s%%', $search));
            })
            ->orderBy('icao')
            ->limit(50)
            ->get());

        $code = strtoupper(trim($search));

        if (preg_match('/^[A-Z0-9]{1,4}$/', $code) === 1 && !array_key_exists($code, $results)) {
            return [$code => $code] + $results;
        }

        return $results;
    }

    /**
     * @param  Collection<int, SimBriefAircraft> $types
     * @return array<string, string>
     */
    private static function icaoLabels(Collection $types): array
    {
        return $types
            ->mapWithKeys(fn (SimBriefAircraft $type): array => [$type->icao => $type->icao.' - '.$type->name])
            ->all();
    }
}
