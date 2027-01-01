<?php

namespace App\Filament\Forms\Components;

use App\Models\Airport;
use App\Services\AirportService;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AirportSelect extends Select
{
    protected const string NO_LOCAL_RESULTS_VALUE = '__no_local_airports__';

    protected const string VACENTRAL_PREFIX = 'vacentral:';

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->searchable()
            ->preload()
            ->native(false)
            ->disableOptionWhen(static fn (string $value): bool => $value === self::NO_LOCAL_RESULTS_VALUE)
            ->live()
            ->afterStateUpdated(static function (AirportSelect $component, AirportService $airportService, mixed $state): void {
                if (!is_string($state) || !str_starts_with($state, self::VACENTRAL_PREFIX)) {
                    return;
                }

                $icao = substr($state, strlen(self::VACENTRAL_PREFIX));
                $airport = $airportService->addAirportFromVacentral($icao);

                if (!$airport instanceof Airport) {
                    $component->state(null);

                    Notification::make()
                        ->danger()
                        ->title(__('airports.lookup_failed'))
                        ->body(__('airports.no_airport_found', ['icao' => $icao]))
                        ->send();

                    return;
                }

                $component->state($airport->getKey());
            });
    }

    public function airportRelationship(string $name): static
    {
        $this
            ->relationship($name, 'icao')
            // The relation includes deleted airports, for the records that already use one.
            ->options(static fn (AirportSelect $component): array => Airport::query()
                ->orderBy('icao')
                ->limit($component->getOptionsLimit())
                ->get()
                ->mapWithKeys(fn (Airport $airport): array => [$airport->getKey() => self::airportLabel($airport)])
                ->all())
            ->getOptionLabelFromRecordUsing(self::airportLabel(...))
            ->getSearchResultsUsing(static fn (AirportSelect $component, AirportService $airportService, string $search): array => $component->airportSearchResults($airportService, $search))
            ->rule(static fn (AirportSelect $component): Closure => $component->refuseNewlyDeleted(...));

        return $this;
    }

    /**
     * An airport can be deleted after it was picked. One the record already
     * has still saves.
     */
    protected function refuseNewlyDeleted(string $attribute, mixed $value, Closure $fail): void
    {
        $record = $this->getRecord();
        $relationship = $this->getRelationship();

        if ($record instanceof Model
            && $relationship instanceof BelongsTo
            && $record->getOriginal($relationship->getForeignKeyName()) === $value) {
            return;
        }

        $airport = Airport::onlyTrashed()->find($value);

        if ($airport instanceof Airport) {
            $fail(__('airports.deleted', ['icao' => $airport->icao]));
        }
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    protected function airportSearchResults(AirportService $airportService, string $search): array
    {
        $localOptions = Airport::query()
            ->where(function (Builder $query) use ($search): void {
                $query
                    ->whereLike('icao', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('iata', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('name', "%{$search}%", caseSensitive: false);
            })
            ->orderBy('icao')
            ->limit($this->getOptionsLimit())
            ->get()
            ->mapWithKeys(fn (Airport $airport): array => [$airport->getKey() => self::airportLabel($airport)])
            ->all();

        $remoteAirports = collect($airportService->searchAirports($search));
        // By ICAO: an airport added from the catalog is stored under the catalog's id.
        $existingIcaos = Airport::query()
            ->whereIn('icao', $remoteAirports->pluck('icao')->all())
            ->pluck('icao')
            ->map(fn (string $icao): string => strtoupper($icao))
            ->all();

        $remoteOptions = $remoteAirports
            ->reject(fn (array $airport): bool => in_array($airport['icao'], $existingIcaos, true))
            ->mapWithKeys(fn (array $airport): array => [
                self::VACENTRAL_PREFIX.$airport['icao'] => $airport['icao'].' - '.$airport['name'],
            ])
            ->all();

        $results = $localOptions;

        if ($localOptions === []) {
            $results[self::NO_LOCAL_RESULTS_VALUE] = __('airports.no_local_airports_found');
        }

        if ($remoteOptions !== []) {
            $results[__('airports.airport_lookup')] = $remoteOptions;
        }

        return $results;
    }

    protected static function airportLabel(Airport $airport): string
    {
        return $airport->icao.' - '.$airport->name;
    }
}
