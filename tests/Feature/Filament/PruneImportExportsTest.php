<?php

declare(strict_types=1);

use App\Cron\Nightly\PruneImportExports;
use App\Events\CronNightly;
use App\Filament\Exports\FareExporter;
use App\Filament\Imports\FareImporter;
use App\Models\User;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Storage;

it('removes imports and exports older than a month and keeps newer ones', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();

    $make = function (string $model, string $class, DateTimeInterface $at) use ($user): object {
        $record = new $model();
        $record->user()->associate($user);
        $record->forceFill(['file_name' => 'x.csv', 'total_rows' => 1, 'created_at' => $at]);
        $record->forceFill($model === Import::class
            ? ['importer' => $class, 'file_path' => 'x.csv']
            : ['exporter' => $class, 'file_disk' => 'local'])->save();

        return $record;
    };

    $oldImport = $make(Import::class, FareImporter::class, now()->subMonths(2));
    $oldImport->failedRows()->create(['data' => [], 'validation_error' => 'x']);
    $newImport = $make(Import::class, FareImporter::class, now()->subDay());
    $oldExport = $make(Export::class, FareExporter::class, now()->subMonths(2));
    $newExport = $make(Export::class, FareExporter::class, now()->subDay());

    foreach ([$oldExport, $newExport] as $export) {
        Storage::disk('local')->put($export->getFileDirectory().'/0000000000000001.csv', 'a');
    }

    app(PruneImportExports::class)->handle(new CronNightly());

    expect(Import::pluck('id')->all())->toBe([$newImport->id])
        ->and(Export::pluck('id')->all())->toBe([$newExport->id])
        ->and($oldImport->failedRows()->count())->toBe(0);
    Storage::disk('local')->assertMissing($oldExport->getFileDirectory().'/0000000000000001.csv');
    Storage::disk('local')->assertExists($newExport->getFileDirectory().'/0000000000000001.csv');
});
