<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups\Pages;

use App\Filament\Concerns\ReversePrimaryButtons;
use App\Filament\Resources\FleetGroups\FleetGroupResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateFleetGroup extends CreateRecord
{
    use ReversePrimaryButtons;

    protected static string $resource = FleetGroupResource::class;

    protected static bool $canCreateAnother = false;

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }
}
