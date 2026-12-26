<?php

declare(strict_types=1);

namespace App\Filament\Exports;

use Filament\Actions\Exports\ExportColumn as FilamentExportColumn;
use Override;

/**
 * Heads a column with the name the CSV files have always used, not a title:
 * "flight_number", "airline" for airline.icao, "event_id" for event.id.
 */
class ExportColumn extends FilamentExportColumn
{
    #[Override]
    public function getLabel(): ?string
    {
        $name = $this->getName();

        return $this->evaluate($this->label)
            ?? (str_ends_with($name, '.id') ? str_replace('.', '_', $name) : str($name)->before('.')->value());
    }
}
