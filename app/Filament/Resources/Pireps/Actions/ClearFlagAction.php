<?php

namespace App\Filament\Resources\Pireps\Actions;

use App\Features\Pireps\Actions\ClearPirepReviewFlag;
use App\Models\Pirep;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ClearFlagAction
{
    public static function make(): Action
    {
        return Action::make('clearFlag')
            ->color('gray')
            ->icon(Phosphor::FlagLight)
            ->label(__('pireps.clear_flag'))
            ->authorize('update')
            ->visible(fn (Pirep $record): bool => (bool) $record->needs_review)
            ->action(function (Pirep $record): void {
                app(ClearPirepReviewFlag::class)->handle($record);

                Notification::make()
                    ->title(__('pireps.flag_cleared'))
                    ->success()
                    ->send();
            });
    }
}
