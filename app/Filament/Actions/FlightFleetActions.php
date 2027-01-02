<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Features\Fleet\Actions\AssignFleet;
use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetAssignMode;
use App\Features\Fleet\Enums\FleetOwner;
use App\Features\Fleet\Queries\ListsLeftEmpty;
use App\Filament\Forms\Components\FleetPicker;
use App\Models\FleetGroup;
use App\Models\Flight;
use Closure;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Collection;

/**
 * Changes what the selected rows of the flights table can be flown by.
 */
class FlightFleetActions
{
    public static function assign(): BulkAction
    {
        return BulkAction::make('assign_fleet')
            ->authorize('update', Flight::class)
            ->label(__('filament.flights.bulk_actions.assign_fleet'))
            ->icon(Phosphor::LinkLight)
            ->schema(FleetPicker::fields(required: true))
            ->action(fn (Collection $records, array $data) => self::save($records, $data, FleetAssignMode::Add))
            ->deselectRecordsAfterCompletion();
    }

    public static function remove(): BulkAction
    {
        return BulkAction::make('remove_fleet')
            ->authorize('update', Flight::class)
            ->label(__('filament.flights.bulk_actions.remove_fleet'))
            ->icon(Phosphor::LinkBreakLight)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('filament.fleet_list.remove_description'))
            ->schema(fn (Collection $records): array => self::fieldsWithWarning(
                required: true,
                opened: fn (FleetSelection $picked): int => app(ListsLeftEmpty::class)->without(FleetOwner::Flight, $records->modelKeys(), $picked),
            ))
            ->action(fn (Collection $records, array $data) => self::save($records, $data, FleetAssignMode::Remove))
            ->deselectRecordsAfterCompletion();
    }

    public static function replace(): BulkAction
    {
        return BulkAction::make('replace_fleet')
            ->authorize('update', Flight::class)
            ->label(__('filament.flights.bulk_actions.replace_fleet'))
            ->icon(Phosphor::SwapLight)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('filament.fleet_list.replace_description'))
            ->schema(fn (Collection $records): array => self::fieldsWithWarning(
                required: false,
                opened: fn (FleetSelection $picked): int => self::acceptsNothing($picked) ? $records->count() : 0,
            ))
            ->action(fn (Collection $records, array $data) => self::save($records, $data, FleetAssignMode::Replace))
            ->deselectRecordsAfterCompletion();
    }

    /**
     * @param  Closure(FleetSelection): int $opened how many flights the picked fleet leaves without a list
     * @return array<int, Select|Text>
     */
    private static function fieldsWithWarning(bool $required, Closure $opened): array
    {
        $count = fn (Get $get): int => $opened(FleetPicker::selection([
            'group_ids'    => $get('group_ids') ?? [],
            'subfleet_ids' => $get('subfleet_ids') ?? [],
            'aircraft_ids' => $get('aircraft_ids') ?? [],
        ]));

        return [
            ...array_map(fn (Select $field): Select => $field->live(), FleetPicker::fields($required)),
            Text::make(fn (Get $get): string => trans_choice('filament.fleet_list.opens_flights', $count($get)))
                ->color('warning')
                ->icon(Phosphor::WarningLight)
                ->visible(fn (Get $get): bool => $count($get) > 0),
        ];
    }

    /**
     * The picker only offers live subfleets and aircraft, but a group can be empty.
     */
    private static function acceptsNothing(FleetSelection $picked): bool
    {
        return $picked->subfleetIds === []
            && $picked->aircraftIds === []
            && FleetGroup::query()->whereKey($picked->groupIds)->live()->doesntExist();
    }

    /**
     * @param Collection<int, Flight> $records
     * @param array<string, mixed>    $data
     */
    private static function save(Collection $records, array $data, FleetAssignMode $mode): void
    {
        app(AssignFleet::class)->handle(FleetOwner::Flight, $records->modelKeys(), FleetPicker::selection($data), $mode);

        Notification::make()
            ->title(trans_choice(match ($mode) {
                FleetAssignMode::Add     => 'filament.flights.notifications.fleet_assigned',
                FleetAssignMode::Remove  => 'filament.flights.notifications.fleet_removed',
                FleetAssignMode::Replace => 'filament.flights.notifications.fleet_replaced',
            }, $records->count()))
            ->success()
            ->send();
    }
}
