<?php

declare(strict_types=1);

namespace App\Filament\Resources\Countries\Pages;

use App\Filament\Concerns\HasSaveBar;
use App\Filament\Resources\Countries\CountryResource;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditCountry extends EditRecord
{
    use HasSaveBar;

    protected static string $resource = CountryResource::class;

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }
}
