<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pireps\Actions;

use App\Enums\PirepState;
use App\Models\Pirep;
use App\Services\PirepService;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\BulkAction;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;
use Throwable;

/**
 * "Accept selected" and "Reject selected" on the PIREP list. Each PIREP goes
 * through the same state change as the row action.
 */
class DecideBulkAction
{
    public static function accept(): BulkAction
    {
        return self::make('acceptSelected', PirepState::ACCEPTED, 'pireps.bulk_accepted')
            ->color('success')
            ->icon(Phosphor::CheckCircleLight)
            ->label(__('pireps.accept_selected'));
    }

    public static function reject(): BulkAction
    {
        return self::make('rejectSelected', PirepState::REJECTED, 'pireps.bulk_rejected')
            ->color('danger')
            ->icon(Phosphor::XCircleLight)
            ->label(__('pireps.reject_selected'));
    }

    private static function make(string $name, PirepState $decision, string $countKey): BulkAction
    {
        return BulkAction::make($name)
            ->authorize('update')
            ->authorizeIndividualRecords('update')
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            // Filament passes $successCount to the failure notice only; on success all were changed
            ->successNotificationTitle(fn (BulkAction $action): string => trans_choice($countKey, $action->getTotalSelectedRecordsCount()))
            ->failureNotificationTitle(fn (int $successCount): string => trans_choice($countKey, $successCount))
            ->action(function (BulkAction $action, Collection $records, Component $livewire) use ($decision): void {
                // Oldest first: each accept moves the pilot and aircraft to that flight's arrival
                foreach ($records->sortBy('submitted_at') as $record) {
                    try {
                        // Loaded alone, as for a row action: a model from a selection forbids lazy loading
                        $pirep = Pirep::withTrashed()->findOrFail($record->getKey());

                        if ($pirep->state !== PirepState::PENDING) {
                            $action->reportBulkProcessingFailure('skipped', fn (int $failureCount): string => trans_choice('pireps.bulk_skipped', $failureCount));

                            continue;
                        }

                        $changed = app(PirepService::class)->changeState($pirep, $decision)->state === $decision;
                    } catch (Throwable $exception) {
                        report($exception);
                        $changed = false;
                    }

                    if (!$changed) {
                        $action->reportBulkProcessingFailure('failed', fn (int $failureCount): string => trans_choice('pireps.bulk_failed', $failureCount));
                    }
                }

                AcceptAction::refreshCounts($livewire);
            });
    }
}
