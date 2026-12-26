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

        $this->label('Export to CSV');
        $this->modalHeading('Export to CSV');
        $this->icon(Phosphor::FileArrowDownLight);
        $this->groupedIcon(Phosphor::FileArrowDownLight);
    }
}
