<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Features\Fleet\Data\FleetSelection;
use App\Models\Aircraft;
use App\Models\FleetGroup;
use App\Models\Subfleet;
use Filament\Forms\Components\Select;
use Illuminate\Support\Collection;

/**
 * Picks any mix of fleet groups, subfleets and aircraft.
 */
class FleetPicker
{
    /**
     * @param  bool               $required whether something must be picked in at least one of them
     * @return array<int, Select>
     */
    public static function fields(bool $required = false): array
    {
        return [
            Select::make('group_ids')
                ->label(__('filament.fleet_groups.plural_label'))
                ->multiple()
                ->searchable()
                ->options(fn (): array => FleetGroup::query()->orderBy('name')->pluck('name', 'id')->all())
                ->requiredWithoutAll($required ? ['subfleet_ids', 'aircraft_ids'] : [])
                ->validationMessages(['required_without_all' => __('filament.fleet_list.choose_one')]),

            Select::make('subfleet_ids')
                ->label(trans_choice('common.subfleet', 2))
                ->multiple()
                ->searchable()
                ->options(fn (): array => Subfleet::query()
                    ->with('airline')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn (Subfleet $subfleet): array => [$subfleet->id => self::subfleetLabel($subfleet)])
                    ->all()),

            // Fleets can be large, so the list stays on the server.
            Select::make('aircraft_ids')
                ->label(__('common.aircraft'))
                ->multiple()
                ->searchable()
                ->getSearchResultsUsing(fn (Select $component, string $search): array => self::aircraftLabels(
                    Aircraft::query()
                        // An aircraft of a deleted subfleet is never accepted.
                        ->has('subfleet')
                        ->whereLike('registration', "%{$search}%", caseSensitive: false)
                        ->with('subfleet')
                        ->orderBy('registration')
                        ->limit($component->getOptionsLimit())
                        ->get()
                ))
                ->getOptionLabelsUsing(fn (array $values): array => self::aircraftLabels(
                    Aircraft::query()->has('subfleet')->with('subfleet')->findMany($values)
                )),
        ];
    }

    /**
     * @param array<string, mixed> $data state of the fields
     */
    public static function selection(array $data): FleetSelection
    {
        return new FleetSelection(
            subfleetIds: $data['subfleet_ids'] ?? [],
            aircraftIds: $data['aircraft_ids'] ?? [],
            groupIds: $data['group_ids'] ?? [],
        );
    }

    public static function subfleetLabel(Subfleet $subfleet): string
    {
        return implode(' - ', array_filter([$subfleet->airline?->name, $subfleet->type, $subfleet->name]));
    }

    public static function aircraftLabel(Aircraft $aircraft): string
    {
        return implode(' - ', array_filter([$aircraft->registration, $aircraft->subfleet?->type, $aircraft->name]));
    }

    /**
     * @param  Collection<int, Aircraft> $aircraft
     * @return array<int, string>
     */
    private static function aircraftLabels(Collection $aircraft): array
    {
        return $aircraft
            ->mapWithKeys(fn (Aircraft $one): array => [$one->id => self::aircraftLabel($one)])
            ->all();
    }
}
