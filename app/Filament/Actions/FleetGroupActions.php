<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Features\Fleet\Actions\AssignFleet;
use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetAssignMode;
use App\Features\Fleet\Enums\FleetOwner;
use App\Features\Fleet\Queries\GroupsLeftEmpty;
use App\Models\Aircraft;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Subfleet;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Puts the selected rows of the subfleet and aircraft tables in fleet groups,
 * or takes them out.
 */
class FleetGroupActions
{
    public static function add(): BulkAction
    {
        return BulkAction::make('add_to_group')
            ->authorize(self::mayEditGroups(...))
            ->label(__('filament.fleet_groups.add_to_group'))
            ->icon(Phosphor::FolderPlusLight)
            ->schema([self::groupSelect(fn (): Builder => FleetGroup::query())])
            ->action(fn (Collection $records, array $data) => self::assign($records, $data['group_ids'], FleetAssignMode::Add))
            ->deselectRecordsAfterCompletion();
    }

    public static function remove(): BulkAction
    {
        return BulkAction::make('remove_from_group')
            ->authorize(self::mayEditGroups(...))
            ->label(__('filament.fleet_groups.remove_from_group'))
            ->icon(Phosphor::FolderMinusLight)
            ->color('danger')
            ->requiresConfirmation()
            ->schema(fn (Collection $records): array => [
                self::groupSelect(fn (): Builder => self::groupsHolding($records))->live(),
                Text::make(fn (Get $get): ?string => self::emptyWarning($get('group_ids') ?? [], self::selection($records)))
                    ->color('warning')
                    ->icon(Phosphor::WarningLight)
                    ->visible(fn (Get $get): bool => self::emptyWarning($get('group_ids') ?? [], self::selection($records)) !== null),
            ])
            ->action(fn (Collection $records, array $data) => self::assign($records, $data['group_ids'], FleetAssignMode::Remove))
            ->deselectRecordsAfterCompletion();
    }

    /**
     * What to say before these members leave these groups, or null when no
     * group in use loses its last live member.
     *
     * @param array<int|string> $groupIds
     */
    public static function emptyWarning(array $groupIds, FleetSelection $removed): ?string
    {
        $names = app(GroupsLeftEmpty::class)->without($groupIds, $removed);

        return $names === [] ? null : __('filament.fleet_groups.leaves_empty', ['groups' => implode(', ', $names)]);
    }

    /**
     * @param Collection<int, Subfleet>|Collection<int, Aircraft> $records
     */
    public static function selection(Collection $records): FleetSelection
    {
        return $records->first() instanceof Aircraft
            ? new FleetSelection(aircraftIds: $records->modelKeys())
            : new FleetSelection(subfleetIds: $records->modelKeys());
    }

    /**
     * In a closure, because authorize('update', FleetGroup::class) would check
     * the table's own model instead.
     */
    private static function mayEditGroups(): bool
    {
        return Gate::allows('update', FleetGroup::class);
    }

    /**
     * @param callable(): Builder<FleetGroup> $groups
     */
    private static function groupSelect(callable $groups): Select
    {
        return Select::make('group_ids')
            ->label(__('filament.fleet_groups.plural_label'))
            ->multiple()
            ->options(fn (): array => $groups()->orderBy('name')->pluck('name', 'id')->all())
            ->searchable()
            ->required();
    }

    /**
     * @param  Collection<int, Subfleet>|Collection<int, Aircraft> $records
     * @return Builder<FleetGroup>
     */
    private static function groupsHolding(Collection $records): Builder
    {
        $selection = self::selection($records);

        return FleetGroup::query()->whereIn('id', FleetAssignment::query()
            ->select('owner_group_id')
            ->whereNotNull('owner_group_id')
            ->where(fn (Builder $members): Builder => $members
                ->whereIntegerInRaw('subfleet_id', $selection->subfleetIds)
                ->orWhereIntegerInRaw('aircraft_id', $selection->aircraftIds)));
    }

    /**
     * @param Collection<int, Subfleet>|Collection<int, Aircraft> $records
     * @param list<int|string>                                    $groupIds
     */
    private static function assign(Collection $records, array $groupIds, FleetAssignMode $mode): void
    {
        app(AssignFleet::class)->handle(FleetOwner::Group, $groupIds, self::selection($records), $mode);

        Notification::make()
            ->title(trans_choice(
                $mode === FleetAssignMode::Add ? 'filament.fleet_groups.added' : 'filament.fleet_groups.removed',
                count($groupIds),
            ))
            ->success()
            ->send();
    }
}
