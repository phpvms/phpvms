<?php

declare(strict_types=1);

namespace App\Filament\Resources\Subfleets\Resources\Aircraft\Pages;

use App\Filament\Concerns\ReversePrimaryButtons;
use App\Filament\Resources\Subfleets\Resources\Aircraft\AircraftResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateAircraft extends CreateRecord
{
    use ReversePrimaryButtons;

    protected static string $resource = AircraftResource::class;

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }
}
