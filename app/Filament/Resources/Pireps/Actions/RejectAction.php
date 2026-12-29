<?php

namespace App\Filament\Resources\Pireps\Actions;

use App\Enums\PirepState;
use App\Models\Pirep;
use App\Services\PirepService;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;

class RejectAction
{
    public static function make(): Action
    {
        return Action::make('reject')
            ->color('danger')
            ->icon(Phosphor::XCircleLight)
            ->label(__('common.reject'))
            ->authorize('update')
            ->visible(fn (Pirep $record): bool => $record->state === PirepState::PENDING)
            ->action(function (Pirep $record, Component $livewire): void {
                $pirep = app(PirepService::class)->changeState($record, PirepState::REJECTED);
                AcceptAction::refreshCounts($livewire);
                if ($pirep->state === PirepState::REJECTED) {
                    Notification::make()
                        ->title(__('pireps.pirep_rejected'))
                        ->success()
                        ->send();
                } else {
                    Notification::make()
                        ->title(__('pireps.error_changing_state'))
                        ->danger()
                        ->send();
                }
            });
    }
}
