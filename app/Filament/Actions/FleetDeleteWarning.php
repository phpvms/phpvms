<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetOwner;
use App\Features\Fleet\Queries\GroupsLeftEmpty;
use App\Features\Fleet\Queries\ListsLeftEmpty;
use App\Models\Aircraft;
use App\Models\Subfleet;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Schemas\Components\Text;
use Illuminate\Database\Eloquent\Collection;

/**
 * Says below the confirmation of a delete which flights, bundles and groups it
 * leaves without a usable fleet. Pass a method as the action's schema.
 */
class FleetDeleteWarning
{
    /**
     * @return array<int, Text>
     */
    public static function forRecord(Subfleet|Aircraft $record): array
    {
        return self::text($record instanceof Aircraft
            ? new FleetSelection(aircraftIds: [$record->id])
            : new FleetSelection(subfleetIds: [$record->id]));
    }

    /**
     * @param  Collection<int, Subfleet>|Collection<int, Aircraft> $records
     * @return array<int, Text>
     */
    public static function forRecords(Collection $records): array
    {
        return self::text(FleetGroupActions::selection($records));
    }

    /**
     * @return array<int, Text>
     */
    private static function text(FleetSelection $deleted): array
    {
        // Filament asks several times per render.
        $known = null;
        $warning = function () use ($deleted, &$known): string {
            return $known ??= self::warning($deleted);
        };

        return [
            Text::make($warning)
                ->color('warning')
                ->icon(Phosphor::WarningLight)
                ->visible(fn (): bool => $warning() !== ''),
        ];
    }

    private static function warning(FleetSelection $deleted): string
    {
        $groups = app(GroupsLeftEmpty::class)->whenDeleted($deleted);
        $flights = app(ListsLeftEmpty::class)->whenDeleted(FleetOwner::Flight, $deleted);
        $bundles = app(ListsLeftEmpty::class)->whenDeleted(FleetOwner::Bundle, $deleted);

        return implode(' ', array_filter([
            $groups === [] ? null : trans_choice('filament.fleet_groups.emptied', $groups, ['groups' => implode(', ', $groups)]),
            $flights === 0 ? null : trans_choice('filament.fleet_list.opens_flights', $flights),
            $bundles === 0 ? null : trans_choice('filament.fleet_list.opens_bundles', $bundles),
        ]));
    }
}
