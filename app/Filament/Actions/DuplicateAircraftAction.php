<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Enums\AircraftState;
use App\Enums\AircraftStatus;
use App\Filament\Resources\Subfleets\Resources\Aircraft\AircraftResource;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Schemas\AircraftForm;
use App\Models\Aircraft;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\ReplicateAction;

/**
 * A new airframe like this one: same subfleet, type, weights and airports,
 * none of its identity or history.
 */
class DuplicateAircraftAction
{
    public static function make(): ReplicateAction
    {
        return ReplicateAction::make()
            ->label(__('aircraft.duplicate'))
            ->modalHeading(__('aircraft.duplicate'))
            ->modalSubmitActionLabel(__('aircraft.duplicate'))
            ->successNotificationTitle(__('aircraft.duplicated'))
            ->icon(Phosphor::CopyLight)
            ->color('gray')
            ->authorize(fn (): bool => AircraftResource::canCreate())
            ->excludeAttributes([
                'registration',
                'fin',
                'selcal',
                // The observer gives the copy its own.
                'hex_code',
                'flight_time',
                'landing_time',
                'fuel_onboard',
                'held_by_type',
                'held_by_id',
                'held_for_user_id',
                'held_until',
                // The list's "Deleted records" filter offers this on a deleted aircraft too.
                'deleted_at',
            ])
            // Not the record's attributes: Livewire cannot hold the weight objects.
            ->fillForm(fn (Aircraft $record): array => ['name' => $record->name])
            ->schema([
                AircraftForm::nameField(),
                AircraftForm::registrationField(ignoreRecord: false),
            ])
            ->beforeReplicaSaved(function (Aircraft $replica): void {
                $replica->status = AircraftStatus::ACTIVE;
                $replica->state = AircraftState::PARKED;
            })
            ->successRedirectUrl(fn (Aircraft $replica): string => AircraftResource::getUrl('edit', [
                'subfleet' => $replica->subfleet_id,
                'record'   => $replica,
            ]));
    }
}
