<?php

declare(strict_types=1);

namespace App\Filament\Resources\Airports\Actions;

use App\Models\Airport;
use App\Services\AirportService;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;

/**
 * Deleting an airport in use is fine: its records keep it. Permanently deleting
 * one is not, and AirportObserver refuses it; these actions say so.
 */
class AirportDeleteActions
{
    public static function delete(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription(fn (Airport $record): string => self::usageText([$record->id])
                ?? __('filament-actions::modal.confirmation'));
    }

    public static function bulkDelete(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->modalDescription(fn (Collection $records): string => self::usageText($records->modelKeys())
                ?? __('filament-actions::modal.confirmation'));
    }

    public static function forceDelete(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->before(function (Airport $record, ForceDeleteAction $action): void {
                if (self::notifyInUse([$record->id])) {
                    $action->cancel();
                }
            });
    }

    public static function bulkForceDelete(): ForceDeleteBulkAction
    {
        // The observer skips the airports in use; the rest are deleted.
        return ForceDeleteBulkAction::make()
            ->before(function (Collection $records): void {
                self::notifyInUse($records->modelKeys());
            });
    }

    /**
     * @param list<string> $airportIds
     */
    private static function usageText(array $airportIds): ?string
    {
        $usage = app(AirportService::class)->airportUsage($airportIds);

        if ($usage === []) {
            return null;
        }

        return __('airports.delete_in_use', [
            'usage' => collect($usage)
                ->map(fn (int $count, string $table): string => trans_choice('airports.usage.'.$table, $count, ['count' => $count]))
                ->implode(', '),
        ]);
    }

    /**
     * @param list<string> $airportIds
     */
    private static function notifyInUse(array $airportIds): bool
    {
        $inUse = Airport::withTrashed()->whereKey($airportIds)->inUse()->orderByIcao()->pluck('icao');

        if ($inUse->isEmpty()) {
            return false;
        }

        Notification::make()
            ->title(__('airports.force_delete_in_use', ['airports' => $inUse->implode(', ')]))
            ->danger()
            ->send();

        return true;
    }
}
