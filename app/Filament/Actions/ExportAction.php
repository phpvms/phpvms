<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\ExportAction as FilamentExportAction;
use Override;

class ExportAction extends FilamentExportAction
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament.export_to_csv'));
        $this->modalHeading(__('filament.export_to_csv'));
        $this->icon(Phosphor::FileArrowDownLight);
        $this->groupedIcon(Phosphor::FileArrowDownLight);
    }
}
