<?php

declare(strict_types=1);

namespace App\Filament\Resources\Airlines\Pages;

use App\Filament\Concerns\ReversePrimaryButtons;
use App\Filament\Resources\Airlines\AirlineResource;
use App\Filament\Resources\Airlines\Schemas\AirlineForm;
use App\Models\Airline;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateAirline extends CreateRecord
{
    use ReversePrimaryButtons;

    protected static string $resource = AirlineResource::class;

    protected function afterCreate(): void
    {
        /** @var Airline $record */
        $record = $this->getRecord();

        AirlineForm::persistHubs($record, $this->form->getRawState()['hubs'] ?? []);
    }

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }
}
