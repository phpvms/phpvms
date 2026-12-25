<?php

namespace App\Filament\Actions;

use App\Enums\ImportExportType;
use App\Filament\Resources\FlightBundles\Resources\Flight\Schemas\FlightForm;
use App\Models\Flight;
use App\Services\ImportService;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\Concerns\CanCustomizeProcess;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImportAction extends Action
{
    use CanCustomizeProcess;
    use KeepsServerArguments;

    public static function getDefaultName(): ?string
    {
        return 'import';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Import from CSV');

        $this->visible(!config('phpvms.use_queued_filament_imports'));

        // Neutral like the vendor ImportAction's defaultColor('gray') —
        // primary fill is reserved for Create-style CTAs.
        $this->defaultColor('gray');

        $this->authorize(fn (array $arguments): bool => ($arguments['importType'] ?? null) instanceof ImportExportType
            && Gate::allows('create', $arguments['importType']->model()));

        $this->schema(function (array $arguments): array {
            $schema = [
                FileUpload::make('importFile')->acceptedFileTypes(['text/csv'])->disk('local')->directory('import')->required(),
            ];

            // A hidden field is not dehydrated.
            $mayDelete = fn (): bool => Gate::allows('deleteAny', $arguments['importType']->model());

            if (isset($arguments['importType']) && $arguments['importType'] === ImportExportType::FLIGHTS) {
                $schema[] = Select::make('deletePrevious')->options([
                    'none' => 'None',
                    'all'  => 'All',
                    'core' => 'Core',
                ])
                    ->visible($mayDelete)
                    ->live()
                    ->helperText(fn (?string $state): ?string => in_array($state, ['all', 'core'], true)
                        ? FlightForm::deleteWarning(Flight::query()
                            ->when($state === 'core', fn ($query) => $query->whereNull('owner_type'))
                            ->select('id'))
                        : null);
            } else {
                $schema[] = Toggle::make('deletePrevious')->label('Delete Existing Data')->default(false)->visible($mayDelete);
            }

            return $schema;
        });

        $this->action(function (array $data, array $arguments): void {
            if (!isset($arguments['resourceTitle']) || !$arguments['importType']) {
                $this->failure();

                return;
            }

            $importSvc = app(ImportService::class);

            $path = Storage::disk('local')->path($data['importFile']);
            Log::info('Uploaded '.$arguments['resourceTitle'].' import file to '.$path);

            switch ($arguments['importType']) {
                case ImportExportType::AIRCRAFT:
                    $logs = $importSvc->importAircraft($path, (bool) ($data['deletePrevious'] ?? false));
                    break;
                case ImportExportType::AIRPORT:
                    $logs = $importSvc->importAirports($path, (bool) ($data['deletePrevious'] ?? false));
                    break;
                case ImportExportType::EXPENSES:
                    $logs = $importSvc->importExpenses($path, (bool) ($data['deletePrevious'] ?? false));
                    break;
                case ImportExportType::FARES:
                    $logs = $importSvc->importFares($path, (bool) ($data['deletePrevious'] ?? false));
                    break;
                case ImportExportType::FLIGHTS:
                    $logs = $importSvc->importFlights($path, $data['deletePrevious'] ?? null);
                    break;
                case ImportExportType::SUBFLEETS:
                    $logs = $importSvc->importSubfleets($path, (bool) ($data['deletePrevious'] ?? false));
                    break;
            }

            if (!isset($logs)) {
                $this->failure();

                return;
            }

            if (count($logs['errors']) > 0) {
                Notification::make()
                    ->title('There were '.count($logs['errors']).' errors importing '.$arguments['resourceTitle'])
                    ->body(implode('<br>', $logs['errors']))
                    ->persistent()
                    ->actions([
                        Action::make('close')->label('Close')->close(),
                    ])
                    ->danger()
                    ->send();
            }

            if (count($logs['success']) > 0) {
                Notification::make()
                    ->title(count($logs['success']).' '.$arguments['resourceTitle'].' imported successfully')
                    ->success()
                    ->send();
            }
        });

        $this->modalHeading('Import from CSV');

        $this->modalSubmitActionLabel('Import');

        $this->icon(Phosphor::FileArrowUpLight);

        $this->groupedIcon(Phosphor::FileArrowUpLight);
    }
}
