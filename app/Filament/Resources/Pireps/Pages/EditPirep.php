<?php

namespace App\Filament\Resources\Pireps\Pages;

use App\Filament\Concerns\HasSaveBar;
use App\Filament\Resources\Pireps\Actions\AcceptAction;
use App\Filament\Resources\Pireps\Actions\RejectAction;
use App\Filament\Resources\Pireps\PirepResource;
use App\Models\Pirep;
use App\Models\PirepArchive;
use App\Services\Finance\PirepFinanceService;
use Carbon\Carbon;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditPirep extends EditRecord
{
    use HasSaveBar {
        afterSave as refreshSaveBar;
    }

    protected static string $resource = PirepResource::class;

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }

    protected function saveBarDeleteAction(): ?Action
    {
        return DeleteAction::make()->icon(Phosphor::TrashLight);
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            AcceptAction::make(),
            RejectAction::make(),
            ForceDeleteAction::make()->icon(Phosphor::TrashSimpleLight),
            RestoreAction::make()->icon(Phosphor::ArrowUUpLeftLight),
        ];
    }

    /**
     * The stored prices belong to these, so a change to one takes them all again
     */
    protected function afterSave(): void
    {
        $this->refreshSaveBar();

        if (!$this->record->wasChanged(['airline_id', 'aircraft_id', 'dpt_airport_id', 'arr_airport_id', 'flight_type'])) {
            return;
        }

        /** @var Pirep $pirep */
        $pirep = $this->record->fresh();

        // Without an aircraft there is nothing to price
        if ($pirep->aircraft === null) {
            return;
        }

        PirepArchive::whereKey($pirep->id)->whereNotNull('finances')->first()
            ?->update(['finances' => app(PirepFinanceService::class)->getPrices($pirep)]);
    }

    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['distance'] = $data['distance']->toUnit('nmi');
        $data['planned_distance'] = $data['planned_distance']->toUnit('nmi');
        $data['block_fuel'] = $data['block_fuel']->toUnit('lbs');
        $data['fuel_used'] = $data['fuel_used']->toUnit('lbs');

        if ($data['flight_time'] !== null) {
            $data['flight_time'] = Carbon::createFromTime(
                (int) ($data['flight_time'] / 60),
                $data['flight_time'] % 60,
                0
            );
        }

        if ($data['planned_flight_time'] !== null) {
            $data['planned_flight_time'] = Carbon::createFromTime(
                (int) ($data['planned_flight_time'] / 60),
                $data['planned_flight_time'] % 60,
                0
            );
        }

        return $data;
    }

    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($data['flight_time'] !== null) {
            $flt_time = Carbon::parse($data['flight_time']);
            $data['flight_time'] = $flt_time->hour * 60 + $flt_time->minute;
        }

        return $data;
    }
}
