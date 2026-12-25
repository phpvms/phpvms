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
use Illuminate\Support\Facades\Log;

class ImportAction extends Action
{
    use CanCustomizeProcess;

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

        $this->schema(function (array $arguments): array {
            $schema = [
                FileUpload::make('importFile')->acceptedFileTypes(['text/csv'])->disk('local')->directory('import'),
            ];

            if (isset($arguments['importType']) && $arguments['importType'] === ImportExportType::FLIGHTS) {
                $schema[] = Select::make('deletePrevious')->options([
                    'none' => 'None',
                    'all'  => 'All',
                    'core' => 'Core',
                ])
                    ->live()
                    ->helperText(fn (?string $state): ?string => in_array($state, ['all', 'core'], true)
                        ? FlightForm::deleteWarning(Flight::query()
                            ->when($state === 'core', fn ($query) => $query->whereNull('owner_type'))
                            ->select('id'))
                        : null);
            } else {
                $schema[] = Toggle::make('deletePrevious')->label('Delete Existing Data')->default(false);
            }

            return $schema;
        });

        $this->action(function (array $data, array $arguments): void {
            if (!isset($arguments['resourceTitle']) || !$arguments['importType']) {
                $this->failure();

                return;
            }

            $importSvc = app(ImportService::class);

            $path = storage_path('app/'.$data['importFile']);
            Log::info('Uploaded '.$arguments['resourceTitle'].' import file to '.$path);

            switch ($arguments['importType']) {
                case ImportExportType::AIRCRAFT:
                    $logs = $importSvc->importAircraft($path, $data['deletePrevious']);
                    break;
                case ImportExportType::AIRPORT:
                    $logs = $importSvc->importAirports($path, $data['deletePrevious']);
                    break;
                case ImportExportType::EXPENSES:
                    $logs = $importSvc->importExpenses($path, $data['deletePrevious']);
                    break;
                case ImportExportType::FARES:
                    $logs = $importSvc->importFares($path, $data['deletePrevious']);
                    break;
                case ImportExportType::FLIGHTS:
                    $logs = $importSvc->importFlights($path, $data['deletePrevious']);
                    break;
                case ImportExportType::SUBFLEETS:
                    $logs = $importSvc->importSubfleets($path, $data['deletePrevious']);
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
