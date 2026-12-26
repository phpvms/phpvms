<?php

declare(strict_types=1);

namespace App\Cron\Nightly;

use App\Contracts\Listener;
use App\Events\CronNightly;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Storage;

/**
 * Remove imports and exports older than a month, with their rows and files
 */
class PruneImportExports extends Listener
{
    public function handle(CronNightly $event): void
    {
        $before = now()->subMonth();

        Export::query()->where('created_at', '<', $before)->get()->each(function (Export $export): void {
            $export->deleteFileDirectory();
            $export->delete();
        });

        // Failed rows go with their import.
        Import::query()->where('created_at', '<', $before)->delete();

        // Uploads left by the CSV import that 7.x and early 8.0 builds used.
        $disk = Storage::disk('local');
        $disk->delete(array_filter($disk->files('import'), fn (string $file): bool => $disk->lastModified($file) < $before->getTimestamp()));
    }
}
