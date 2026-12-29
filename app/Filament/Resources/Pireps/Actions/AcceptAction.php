<?php

namespace App\Filament\Resources\Pireps\Actions;

use App\Enums\PirepState;
use App\Models\Pirep;
use App\Services\PirepService;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;

class AcceptAction
{
    public static function make(): Action
    {
        return Action::make('accept')
            ->color('success')
            ->icon(Phosphor::CheckCircleLight)
            ->label(__('common.accept'))
            ->authorize('update')
            ->visible(fn (Pirep $record): bool => $record->state === PirepState::PENDING)
            ->action(function (Pirep $record, Component $livewire): void {
                $pirep = app(PirepService::class)->changeState($record, PirepState::ACCEPTED);
                self::refreshCounts($livewire);
                if ($pirep->state === PirepState::ACCEPTED) {
                    Notification::make()
                        ->title(__('pireps.pirep_accepted'))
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

    /**
     * The menu badges are other Livewire components, and a decision taken in the
     * slide-over would otherwise redraw only the slide-over, not the page.
     */
    public static function refreshCounts(Component $livewire): void
    {
        $livewire->dispatch('refresh-sidebar');
        $livewire->dispatch('refresh-topbar');
        $livewire->forceRender();
    }
}
