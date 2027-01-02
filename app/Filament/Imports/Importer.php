<?php

declare(strict_types=1);

namespace App\Filament\Imports;

use App\Models\Airline;
use App\Models\Airport;
use App\Models\Subfleet;
use App\Services\AirportService;
use App\Services\CronService;
use App\Support\FareOverride;
use Closure;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\Importer as FilamentImporter;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Text;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Override;
use Throwable;

/**
 * What every phpvms CSV importer shares: "delete existing first", created
 * airlines and subfleets, and failed rows that always say why.
 */
abstract class Importer extends FilamentImporter
{
    /** Column that names a record again after "delete existing first", so it keeps its id. */
    protected static ?string $naturalKey = null;

    /** @var array<string, int> natural key => id of the rows just deleted */
    public static array $previousIds = [];

    /**
     * @param array<string, mixed> $data
     */
    #[Override]
    public function __invoke(array $data): void
    {
        // "\N" is how common airport data sets write an empty cell.
        $data = array_map(fn (mixed $value): mixed => $value === '\N' ? '' : $value, $data);

        try {
            // A row that fails leaves nothing behind.
            DB::transaction(function () use ($data): void {
                $this->refuseNonNumbers($data);

                parent::__invoke($data);
            });
        } catch (RowImportFailedException|ValidationException|DeadlockException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            $message = $e instanceof QueryException ? ($e->errorInfo[2] ?? null) : $e->getMessage();

            throw new RowImportFailedException($message ?: __('filament.import_errors.unexpected_type', ['type' => $e::class]), previous: $e);
        }
    }

    /**
     * The fare overrides of a row ("50" or "50%") as columns.
     *
     * @param  array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    protected function fareColumns(string $fareCode, array $overrides): array
    {
        try {
            return FareOverride::toColumns($overrides);
        } catch (InvalidArgumentException $invalidArgumentException) {
            throw new RowImportFailedException(__('filament.import_errors.fare_override', ['fare' => $fareCode]), previous: $invalidArgumentException);
        }
    }

    /** @param array<string, mixed> $options */
    public static function isReplacing(array $options): bool
    {
        return in_array($options['deletePrevious'] ?? false, [true, 'all', 'core'], true);
    }

    /**
     * Deletes what "delete existing first" replaces. Runs inside the import's
     * transaction; the returned closure runs once that has committed.
     */
    public static function deleteExisting(mixed $choice): ?Closure
    {
        $table = app(static::getModel())->getTable();

        if (static::$naturalKey !== null) {
            static::$previousIds = DB::table($table)->pluck('id', static::$naturalKey)->all();
        }

        // Not truncate(): MariaDB commits it on the spot, and it cannot be undone.
        DB::table($table)->delete();

        return null;
    }

    public static function airline(?string $icao): ?Airline
    {
        if (blank($icao)) {
            return null;
        }

        $airline = Airline::withTrashed()->firstOrCreate(['icao' => strtoupper(trim($icao))], ['name' => trim($icao)]);

        if ($airline->trashed()) {
            $airline->restore();
        }

        return $airline;
    }

    public static function airport(?string $id): ?Airport
    {
        if (blank($id)) {
            return null;
        }

        return app(AirportService::class)->lookupAirportIfNotFound($id)
            ?? throw new RowImportFailedException(__('filament.import_errors.airport_not_found', ['icao' => $id]));
    }

    public static function subfleet(?string $type): ?Subfleet
    {
        if (blank($type)) {
            return null;
        }

        $subfleet = Subfleet::withTrashed()->firstOrCreate(['type' => trim($type)], [
            'name'       => trim($type),
            'airline_id' => Airline::where('active', true)->value('id'),
        ]);

        if ($subfleet->trashed()) {
            $subfleet->restore();
        }

        return $subfleet;
    }

    /** @param array<string, mixed> $attributes */
    protected function findOrNew(array $attributes): mixed
    {
        $record = static::getModel()::query()
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->firstOrNew($attributes);

        if (!$record->exists && static::$naturalKey !== null) {
            $id = static::$previousIds[$attributes[static::$naturalKey] ?? ''] ?? null;

            if ($id !== null) {
                $record->setAttribute('id', $id);
            }
        }

        return $record;
    }

    protected function beforeUpdate(): void
    {
        if (method_exists($this->record, 'trashed') && method_exists($this->record, 'restore') && $this->record->trashed()) {
            $this->record->restore();
        }
    }

    /**
     * Filament's numeric cast strips what it cannot read, so "abc" would be saved as 0.
     *
     * @param array<string, mixed> $data
     */
    private function refuseNonNumbers(array $data): void
    {
        foreach ($this->getCachedColumns() as $column) {
            if (!$column->isNumeric()) {
                continue;
            }

            $header = $this->columnMap[$column->getName()] ?? null;
            $value = trim((string) ($data[$header ?? ''] ?? ''));

            if ($value !== '' && !is_numeric($value)) {
                throw new RowImportFailedException(__('filament.import_errors.not_a_number', ['column' => $header, 'value' => $value]));
            }
        }
    }

    /** Which units the file must use, for the importers that have any. */
    protected static function unitNote(): ?string
    {
        return null;
    }

    protected static function deleteField(): Field
    {
        // A hidden field is not dehydrated, so this is also the permission check.
        return Toggle::make('deletePrevious')
            ->label(__('filament.import_delete_existing'))
            ->default(false)
            ->visible(fn (): bool => Gate::allows('deleteAny', static::getModel()));
    }

    #[Override]
    public static function getOptionsFormComponents(): array
    {
        return [
            Text::make(fn (): ?string => static::unitNote())
                ->visible(fn (): bool => static::unitNote() !== null),
            Text::make(__('filament.import_queue_not_running'))
                ->color('danger')
                ->visible(fn (): bool => config('queue.default') !== 'sync'
                    && config('phpvms.run_queued_jobs_in_cron')
                    && app(CronService::class)->cronProblemExists()),
            static::deleteField(),
        ];
    }

    #[Override]
    public static function getCompletedNotificationBody(Import $import): string
    {
        $noun = str(class_basename(static::getModel()))->lower()->toString();
        $record = Lang::has('filament.csv_records.'.$noun) ? __('filament.csv_records.'.$noun) : $noun;
        $failed = $import->failedRows()->count();

        if (static::isReplacing($import->getOptions()) && $import->successful_rows === 0) {
            if ($failed > 0) {
                $rows = $import->failedRows()->limit(10)->pluck('validation_error')->map(fn (mixed $error): string => e((string) $error))->implode('<br>');

                return __('filament.import_nothing_imported', ['count' => $failed]).'<br>'.$rows;
            }

            if ($import->processed_rows === 0) {
                return __('filament.import_unfinished');
            }
        }

        $body = trans_choice('filament.import_completed', $import->successful_rows, ['record' => $record, 'count' => Number::format($import->successful_rows)]);

        if (($failedRowsCount = $import->getFailedRowsCount()) !== 0) {
            $body .= ' '.trans_choice('filament.import_failed_rows', $failedRowsCount, ['count' => Number::format($failedRowsCount)]);
        }

        return $body;
    }
}
