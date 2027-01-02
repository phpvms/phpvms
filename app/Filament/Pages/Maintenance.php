<?php

namespace App\Filament\Pages;

use App\Enums\Ability;
use App\Enums\NavigationGroup;
use App\Features\Addons\Actions\RunAddonSetup;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Support\OctaneReloader;
use App\Features\Setup\Actions\DetectPendingWork;
use App\Features\Setup\Steps\RelinkAddonAssets;
use App\Features\Setup\Steps\StorageLink;
use App\Features\Setup\Support\CoreSeeds;
use App\Features\Setup\Support\StepContext;
use App\Filament\Concerns\AuthorizesAccess;
use App\Jobs\BackfillPirepsParentFlight;
use App\Services\CronService;
use App\Services\KvpService;
use App\Services\VersionService;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Icon;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\Process\PhpExecutableFinder;
use Throwable;
use UnitEnum;

use function Illuminate\Support\defer;

class Maintenance extends Page
{
    public array $cron = [];

    use AuthorizesAccess;

    /**
     * View opens the page; the mutating actions on it need edit.
     *
     * @return array<int, Ability>
     */
    public static function getPermissionAbilities(): array
    {
        return [Ability::View, Ability::Edit];
    }

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::System;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::WrenchLight;

    // protected string $view = 'filament.pages.maintenance';

    #[Override]
    public function content(Schema $schema): Schema
    {
        $this->cron = [
            'command'   => app(CronService::class)->getCronExecString(),
            'random_id' => match (true) {
                empty(setting('cron.random_id')) => __('common.disabled'),
                // Running the cron by URL is a maintenance action.
                !static::canEdit() => '••••••',
                default            => url(route('api.maintenance.cron', setting('cron.random_id'))),
            },
        ];

        $cronProblemExists = app(CronService::class)->cronProblemExists();
        $upgradePending = app(DetectPendingWork::class)->handle()->blocksPanel();

        return $schema->components([

            Section::make(__('filament.maintenance_actions'))
                ->description(__('filament.maintenance_actions_description'))
                ->schema([
                    Group::make([
                        $this->actionRow($this->updateDatabase($upgradePending), Phosphor::ArrowsClockwiseLight, $upgradePending ? __('filament.maintenance_update_database') : __('filament.maintenance_database_is_up_to_date'), __('filament.maintenance_update_database_description'), editOnly: false),
                        $this->actionRow($this->checkForPhpVMSUpdates(), Phosphor::CloudArrowDownLight, __('filament.maintenance_check_update'), __('filament.maintenance_check_update_description')),
                        $this->actionRow($this->resyncAllSeeds(), Phosphor::DatabaseLight, __('filament.maintenance_resync_all_seeds'), __('filament.maintenance_resync_all_seeds_description')),
                        $this->actionRow($this->flushFailedJobs(), Phosphor::QueueLight, __('filament.maintenance_flush_failed_jobs'), __('filament.maintenance_flush_failed_jobs_description')),
                        $this->actionRow($this->optimizeApp(), Phosphor::WrenchLight, __('filament.maintenance_optimize_app'), __('filament.maintenance_optimize_app_description')),
                        $this->actionRow($this->clearCache(), Phosphor::TrashLight, __('filament.maintenance_clear_cache'), __('filament.maintenance_clear_cache_description')),
                        $this->actionRow($this->fixStorageLinks(), Phosphor::LinkLight, __('filament.maintenance_fix_storage_links'), __('filament.maintenance_fix_storage_links_description'))
                            ->hidden((bool) config('phpvms.managed')),
                        $this->actionRow($this->archivePirepFlights(), Phosphor::ArchiveLight, __('filament.maintenance_archive_pirep_flights'), __('filament.maintenance_backfill_description')),
                    ])->extraAttributes(['class' => 'maintenance-list']),
                ]),

            Section::make(__('filament.maintenance_cron_setup'))
                ->statePath('cron')
                ->schema([
                    TextEntry::make(__('filament.maintenance_cron_run_recently'))
                        ->color( $cronProblemExists ? 'danger' : 'success')
                        ->state(fn (): string => $cronProblemExists ? __('common.no') : __('common.yes')),

                    TextInput::make('command')
                        ->label(__('filament.maintenance_cron_command'))
                        ->hintAction(
                            Action::make('openDocs')
                                ->label(__('common.see_the_docs'))
                                ->url(docs_link('cron'), shouldOpenInNewTab: true)
                        )
                        ->helperText(__('filament.maintenance_cron_command_hint'))
                        ->disabled(),

                    TextInput::make('random_id')
                        ->label(__('filament.maintenance_cron_web_url'))
                        ->hintActions([
                            $this->enableWebCron(),
                            $this->disableWebCron(),
                        ])
                        ->helperText(__('filament.maintenance_cron_web_url_hint'))
                        ->disabled(),
                ]),
        ]);
    }

    public function checkForPhpVMSUpdates(): Action
    {
        return Action::make('checkForPhpVMSUpdates')
            ->authorize(fn (): bool => static::canEdit())
            ->label(__('filament.maintenance_check_button'))
            ->action(function (): void {
                app(VersionService::class)->isNewVersionAvailable();

                $kvpRepo = app(KvpService::class);

                $new_version_avail = $kvpRepo->get('new_version_available', false);
                $new_version_tag = $kvpRepo->get('latest_version_tag');

                $current_version = app(VersionService::class)->getCurrentVersion();

                Log::info('Force check, available='.$new_version_avail.', tag='.$new_version_tag);

                if (!$new_version_avail) {
                    Notification::make()
                        ->title(__('filament.maintenance_phpvms_is_up_to_date'))
                        ->success()
                        ->send();
                } else {
                    Notification::make()
                        ->title(__('filament.maintenance_new_version_available', ['version' => $new_version_tag]))
                        ->body(__('filament.maintenance_current_version', ['version' => $current_version]))
                        ->success()
                        ->send();
                }
            });
    }

    public function enableWebCron(): Action
    {
        return Action::make('enableWebCron')
            ->authorize(fn (): bool => static::canEdit())
            ->label(__('filament.maintenance_cron_change_id'))
            ->action(function (): void {
                $id = Str::nanoid(24);
                setting_save('cron.random_id', $id);
                $this->cron['random_id'] = url(route('api.maintenance.cron', $id));

                Notification::make()
                    ->title(__('filament.maintenance_cron_web_updated'))
                    ->success()
                    ->send();
            });
    }

    public function disableWebCron(): Action
    {
        return Action::make('disableWebCron')
            ->authorize(fn (): bool => static::canEdit())
            ->label(__('common.disable'))
            ->color('warning')
            ->action(function (): void {
                setting_save('cron.random_id', '');

                $this->cron['random_id'] = __('common.disabled');

                Notification::make()
                    ->title(__('filament.maintenance_cron_web_updated'))
                    ->success()
                    ->send();
            });
    }

    public function clearCache(): Action
    {
        return Action::make('clearCache')
            ->authorize(fn (): bool => static::canEdit())
            ->label(__('filament.maintenance_clear_button'))
            ->action(function (): void {
                $calls = [
                    'cache:clear',
                    'optimize:clear',
                ];

                $theme_cache_file = base_path().'/bootstrap/cache/themes.php';
                $module_cache_files = base_path().'/bootstrap/cache/*_module.php';

                // Let's clear the module cache files
                $files = File::glob($module_cache_files);
                foreach ($files as $file) {
                    $module_cache = File::delete($file) ? 'Module cache file deleted' : 'Module cache file not found!';
                    Log::debug($module_cache.' | '.$file);
                }

                if (function_exists('proc_open')) {
                    foreach ($calls as $call) {
                        Process::env(['APP_RUNNING_IN_CONSOLE' => true])
                            ->run([$this->getPhpBinary(), base_path('artisan'), $call])->throw();
                    }

                    // Local boots scan addon classes live, and a cached config would hide .env edits.
                    if (!is_local_env()) {
                        // optimize runs addons:cache after route:cache, so build it first or addon routes are left out.
                        foreach (['addons:cache', 'optimize'] as $call) {
                            Process::env(['APP_RUNNING_IN_CONSOLE' => true])
                                ->run([$this->getPhpBinary(), base_path('artisan'), $call])->throw();
                        }

                        app(OctaneReloader::class)->reload();
                    }
                } else {
                    Artisan::call('cache:clear');

                    // We have to defer it because it kills the livewire request, thus throwing errors.
                    defer(function (): void {
                        Artisan::call('optimize:clear');
                        Artisan::call('filament:optimize-clear');

                        Log::info('Clearing cache', [Artisan::output()]);

                        if (!is_local_env()) {
                            // Without a fresh boot cache, optimize would cache routes that miss the addon routes.
                            if (Artisan::call('addons:cache') !== 0) {
                                Log::error('Clearing cache: addons:cache failed, optimize skipped', [Artisan::output()]);

                                return;
                            }

                            if (Artisan::call('optimize') === 0) {
                                app(OctaneReloader::class)->reload();
                            }
                        }
                    });
                }

                Notification::make()
                    ->title(__('filament.maintenance_cache_cleared'))
                    ->success()
                    ->send();
            });
    }

    public function flushFailedJobs(): Action
    {
        return Action::make('flushFailedJobs')
            ->authorize(fn (): bool => static::canEdit())
            ->label(__('filament.maintenance_flush_button'))
            ->action(function (): void {
                if (function_exists('proc_open')) {
                    Process::run([$this->getPhpBinary(), base_path('artisan'), 'queue:flush'])->throw();
                } else {
                    Artisan::call('queue:flush');
                }

                Notification::make()
                    ->title(__('filament.maintenance_failed_jobs_flushed'))
                    ->success()
                    ->send();
            });
    }

    public function resyncAllSeeds(): Action
    {
        return Action::make('resyncAllSeeds')
            ->authorize(fn (): bool => static::canEdit())
            ->label(__('filament.maintenance_resync_button'))
            ->action(function (): void {
                app(CoreSeeds::class)->sync();

                $registry = app(AddonRegistry::class);
                $failed = [];

                foreach ($registry->enabled() as $addon) {
                    if (!is_dir($addon->getPath())) {
                        $registry->disableMissing($addon);

                        continue;
                    }

                    // One broken addon must not stop the others.
                    try {
                        app(RunAddonSetup::class)->handle($addon);
                    } catch (Throwable $throwable) {
                        Log::error(sprintf('Addon "%s" setup failed during seed resync: %s', $addon->getName(), $throwable->getMessage()), ['exception' => $throwable]);
                        $failed[] = $addon->getName();
                    }
                }

                if ($failed !== []) {
                    Notification::make()
                        ->title(__('filament.maintenance_seeds_resynced'))
                        ->body(__('filament.maintenance_addon_setup_failed', ['addons' => implode(', ', $failed)]))
                        ->warning()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title(__('filament.maintenance_seeds_resynced'))
                    ->success()
                    ->send();
            });
    }

    public function optimizeApp(): Action
    {
        return Action::make('optimizeApp')
            ->authorize(fn (): bool => static::canEdit())
            ->label(__('filament.maintenance_optimize_button'))
            ->action(function (): void {
                if (function_exists('proc_open')) {
                    Process::env(['APP_RUNNING_IN_CONSOLE' => true])
                        ->run([$this->getPhpBinary(), base_path('artisan'), 'optimize'])->throw();
                    app(OctaneReloader::class)->reload();
                } else {
                    // We have to defer it because it kills the livewire request, thus throwing errors.
                    defer(function (): void {
                        $optimized = Artisan::call('optimize') === 0;
                        Artisan::call('filament:optimize');

                        if ($optimized) {
                            app(OctaneReloader::class)->reload();
                        }
                    });
                }

                Notification::make()
                    ->title(__('filament.maintenance_app_optimized'))
                    ->success()
                    ->send();
            });
    }

    public function fixStorageLinks(): Action
    {
        return Action::make('fixStorageLinks')
            // A managed host looks after the links itself.
            ->authorize(fn (): bool => static::canEdit() && !config('phpvms.managed'))
            ->label(__('filament.maintenance_fix_button'))
            ->action(function (): void {
                $lines = [];
                $ctx = new StepContext(false, function (string $line) use (&$lines): void {
                    $lines[] = $line;
                }, function (): void {});

                $notification = Notification::make();

                try {
                    app(StorageLink::class)->run($ctx);
                    app(RelinkAddonAssets::class)->run($ctx);
                    $notification->title(__('filament.maintenance_storage_links_fixed'))->success();
                } catch (Throwable $throwable) {
                    Log::error('Fixing the storage links failed', ['exception' => $throwable]);
                    $lines[] = $throwable->getMessage();
                    $notification->title(__('filament.maintenance_storage_links_failed'))->danger();
                }

                // Kept open: it can name the folder that holds the admin's files.
                if ($lines !== []) {
                    $notification->body(implode('<br>', array_map(e(...), $lines)))->persistent();
                }

                $notification->send();
            });
    }

    public function archivePirepFlights(): Action
    {
        return Action::make('archivePirepFlights')
            ->authorize(fn (): bool => static::canEdit())
            ->label(__('filament.maintenance_backfill_button'))
            ->requiresConfirmation()
            ->modalHeading(__('filament.maintenance_archive_pirep_flights'))
            ->modalDescription(__('filament.maintenance_archive_pirep_flights_confirm'))
            ->action(function (): void {
                BackfillPirepsParentFlight::dispatch();

                Notification::make()
                    ->title(__('filament.maintenance_archive_pirep_flights_queued'))
                    ->success()
                    ->send();
            });
    }

    public function updateDatabase(bool $upgradePending): Action
    {
        return Action::make('updateDatabase')
            ->extraAttributes(['style' => 'text-align: center;'])
            ->label(__('filament.maintenance_update_button'))
            ->disabled(!$upgradePending)
            ->url('/'); // TODO: link to the system page
    }

    /**
     * One list row: icon tile, title and description, the action on the right.
     * Edit-gated rows hide with their action so view-only admins see no empty rows.
     */
    private function actionRow(Action $action, Phosphor $icon, string $title, string $description, bool $editOnly = true): Flex
    {
        return Flex::make([
            Icon::make($icon)->grow(false)->extraAttributes(['class' => 'maintenance-tile']),
            Group::make([
                Text::make($title)->weight(FontWeight::SemiBold),
                Text::make($description)->size(TextSize::Small),
            ]),
            $action->extraAttributes(['aria-label' => e($title)], merge: true),
        ])
            ->dense()
            ->verticallyAlignCenter()
            ->visible(!$editOnly || static::canEdit())
            ->extraAttributes(['class' => 'maintenance-row']);
    }

    private function getPhpBinary(): string
    {
        $finder = new PhpExecutableFinder();
        $php_path = $finder->find(false);
        $php = str_replace('-fpm', '', $php_path);

        // If this is the cgi version of the exec, add this arg, otherwise there's
        // an error with no arguments existing
        if (str_contains($php, '-cgi')) {
            $php .= ' -d register_argc_argv=On';
        }

        return $php;
    }
}
