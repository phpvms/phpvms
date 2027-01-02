<?php

declare(strict_types=1);

namespace Modules\AddonManager\Jobs;

use App\Exceptions\AddonInstallException;
use App\Exceptions\AddonTablesPartlyDroppedException;
use App\Features\Addons\Actions\DropAddonTables;
use App\Features\Addons\Actions\PurgeAddonMigrationRecords;
use App\Features\Addons\Actions\RunAddonSetup;
use App\Features\Addons\Actions\RunInFreshProcess;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Sources\UrlSource;
use App\Features\Addons\Support\ManifestParser;
use App\Features\Addons\Support\RegistrySignatureVerifier;
use App\Features\Addons\Support\TimeLimit;
use App\Models\Addon;
use App\Models\User;
use App\Services\CronService;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\AddonManager\Services\RegistryClient;
use Modules\AddonManager\Support\InstallProgress;
use Throwable;

/**
 * Installs or updates an addon from the registry: mint → verify signature →
 * download → verify sha256 → place → optional migrations, reporting progress
 * and delivering a completion notification.
 *
 * One job at a time per addon (WithoutOverlapping on the registry id); a second
 * dispatch while one is running is dropped, and the UI shows the in-progress
 * state.
 */
class InstallAddonJob implements ShouldQueue
{
    use Queueable;

    /** The worker default of 60 s kills a long install halfway. Matches the lock. */
    public int $timeout = 600;

    /**
     * After retry_after (90 s) a second worker gets this job while it still runs.
     * With 2 tries the lock drops that delivery; with 1 the worker fails the job.
     */
    public int $tries = 2;

    /** So a worker timeout reaches failed(). */
    public bool $failOnTimeout = true;

    /**
     * One key per logical install/update, sent with the download mint. It is
     * serialized with the job, so a queued retry reuses it and the registry
     * counts the install once.
     */
    public string $idempotencyKey;

    public function __construct(
        public readonly string $registryId,
        public readonly string $version,
        public readonly bool $runMigrations,
        public readonly int $userId,
    ) {
        $this->idempotencyKey = (string) Str::uuid();
    }

    /**
     * Run the install in this request when nothing will stop it. Queue it only
     * when PHP keeps a short time limit and a live queue-cron can take the job:
     * without one it would sit "queued" forever. Returns true when it ran
     * synchronously (the caller warns the admin).
     */
    public static function dispatchFor(string $registryId, string $version, bool $runMigrations, int $userId): bool
    {
        $job = new self($registryId, $version, $runMigrations, $userId);

        // The middleware drops a second job without a word, so say it here.
        $lock = Cache::lock($job->lockKey(), 1);

        if (!$lock->get()) {
            if (!InstallProgress::isActive($registryId)) {
                InstallProgress::set($registryId, 'error', 100, __('addon-manager::addons.install_locked'), $job->installedAddon() instanceof Addon);
            }

            return true;
        }

        $lock->release();
        InstallProgress::clear($registryId);

        // 0 when there is no limit or PHP lets us lift it. "Short" is less than
        // the time the job itself is allowed.
        $limit = app(TimeLimit::class)->lift();

        $willBeProcessed = $limit > 0 && $limit < $job->timeout
            && config('queue.default') !== 'sync'
            && (bool) config('phpvms.run_queued_jobs_in_cron', false)
            && !app(CronService::class)->cronProblemExists();

        if ($willBeProcessed) {
            // Before dispatch: a fast worker's result must not be overwritten.
            InstallProgress::set($registryId, 'queued', 5, __('addon-manager::addons.queued'), $job->installedAddon() instanceof Addon);
            Bus::dispatch($job);

            return false;
        }

        Bus::dispatchSync($job);

        return true;
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        // Expires: a PHP fatal or worker timeout never releases the lock.
        return [new WithoutOverlapping($this->registryId)->dontRelease()->expireAfter(600)];
    }

    public function handle(RegistryClient $client, RegistrySignatureVerifier $verifier, AddonRegistry $registry): void
    {
        $installed = $this->installedAddon();
        $prior = $installed?->version;
        $finished = false;
        $this->recordFatalOnShutdown($prior, $finished);

        try {
            InstallProgress::set($this->registryId, 'minting', 10, __('addon-manager::addons.requesting_download'), $installed instanceof Addon);

            // A job queued before the key existed unserializes without it (no constructor runs).
            if (!isset($this->idempotencyKey)) {
                $this->idempotencyKey = (string) Str::uuid();
            }

            $mint = $client->mintDownload($this->registryId, $this->version, $this->idempotencyKey);

            if ($mint['status'] >= 400) {
                // Yanked release / artifact not yet uploaded: refresh the catalog
                // so the UI self-corrects, then fail with a clear message.
                $client->refresh();

                throw new AddonInstallException($this->mintErrorMessage($mint['status']));
            }

            // Verify the Ed25519 signature over the RAW body before trusting the
            // url/sha256 it carries. Nothing is downloaded on failure; the reason
            // is specific so the admin can tell a mis-signed registry from a
            // key-pinning problem.
            $reason = $verifier->reason($mint['body'], $mint['signature']);

            if ($reason !== null) {
                throw new AddonInstallException($reason);
            }

            /** @var array<string, mixed> $payload */
            $payload = json_decode((string) $mint['body'], true) ?: [];
            $url = (string) ($payload['url'] ?? '');
            $sha256 = (string) ($payload['sha256'] ?? '');

            if ($url === '' || $sha256 === '') {
                throw new AddonInstallException(__('addon-manager::addons.registry_incomplete'));
            }

            $this->assertSignedFieldsMatch($payload);

            $source = new UrlSource($url, $sha256);
            $existing = $this->installedAddon();

            if ($existing instanceof Addon) {
                InstallProgress::set($this->registryId, 'updating', 60, __('addon-manager::addons.updating'));
                $registry->update(
                    $existing->getName(),
                    $source,
                    $this->runMigrations ? $this->migrationHook() : null,
                );
            } else {
                InstallProgress::set($this->registryId, 'installing', 60, __('addon-manager::addons.installing'));
                $this->freshInstall($registry, $source);
            }

            InstallProgress::set($this->registryId, 'done', 100, __('addon-manager::addons.installed_done'));
            $this->notify(
                true,
                __('addon-manager::addons.'.($existing instanceof Addon ? 'addon_updated' : 'addon_installed')),
                __('addon-manager::addons.addon_ready', ['id' => $this->registryId]),
            );
        } catch (Throwable $throwable) {
            // Log the real exception (the message shown is shortened), then
            // report failure through progress + the bell.
            report($throwable);
            $this->recordFailure($this->reason($throwable), $prior);
        } finally {
            $finished = true;
        }
    }

    /** The queue gave up on the job: a worker timeout, or too many attempts. */
    public function failed(?Throwable $throwable): void
    {
        if ((InstallProgress::get($this->registryId)['status'] ?? null) !== 'error') {
            $this->recordFailure(__('addon-manager::addons.install_interrupted'), null);
        }
    }

    /**
     * A PHP fatal or the time limit never reaches the catch, and never releases
     * the lock that would block the retry.
     */
    private function recordFatalOnShutdown(?string $prior, bool &$finished): void
    {
        register_shutdown_function(function () use ($prior, &$finished): void {
            if ($finished) {
                return;
            }

            // Out of memory must not stop the report.
            ini_set('memory_limit', '-1');

            // Or the bell entry is rolled back with the migration.
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            // First, so the message can say which version is on disk. A restore
            // that fails must not keep the failure from being recorded.
            rescue(fn () => app(AddonRegistry::class)->restoreInterrupted());

            // Without the lock the queue would run the dead job again by itself.
            $this->delete();
            Cache::lock($this->lockKey())->forceRelease();
            $this->recordFailure(__('addon-manager::addons.php_stopped', ['error' => error_get_last()['message'] ?? '']), $prior);
        });
    }

    private function recordFailure(string $reason, ?string $prior): void
    {
        $progress = InstallProgress::get($this->registryId);
        $note = $this->versionNote($prior, ($progress['status'] ?? null) === 'migrating');
        $message = InstallProgress::fail($this->registryId, $reason, $note);

        $this->notify(false, __('addon-manager::addons.'.(($progress['update'] ?? false) ? 'addon_update_failed' : 'addon_install_failed')), $message);
    }

    /** What is on disk now. It claims the old version only when the row and the files agree. */
    private function versionNote(?string $prior, bool $migrating): string
    {
        $addon = $this->installedAddon();

        if (!$addon instanceof Addon) {
            return '';
        }

        // Already at the target before this run: a retry of a half done update.
        if ($prior !== null && $addon->version === $prior && ltrim($prior, 'vV') !== ltrim($this->version, 'vV')
            && rescue(fn (): ?string => app(ManifestParser::class)->parse($addon->getPath())?->version, report: false) === $prior) {
            return __('addon-manager::addons.old_version_kept', ['version' => $prior])
                .($migrating ? ' '.__('addon-manager::addons.database_not_undone') : '');
        }

        return ltrim((string) $addon->version, 'vV') === ltrim($this->version, 'vV')
            ? __('addon-manager::addons.update_half_done', ['version' => $addon->version])
            : '';
    }

    private function reason(Throwable $throwable): string
    {
        if ($throwable instanceof ConnectionException) {
            return __('addon-manager::addons.registry_no_answer');
        }

        // The title already says it failed.
        $message = (string) preg_replace('/^(Update|Install) failed: /', '', $throwable->getMessage());

        return str_contains($message, 'Permission denied')
            ? __('addon-manager::addons.no_write_permission', ['error' => $message])
            : $message;
    }

    /**
     * Case-insensitive: the stored registry_id comes from the addon manifest and
     * $this->registryId from the catalog API, and the page merges them the same
     * way. A case-only difference must still resolve to an update, not fall
     * through to a fresh install that aborts as "already installed".
     */
    private function installedAddon(): ?Addon
    {
        return Addon::query()
            ->whereRaw('LOWER(registry_id) = ?', [Str::lower($this->registryId)])
            ->first();
    }

    private function lockKey(): string
    {
        return $this->middleware()[0]->getLockKey($this);
    }

    /**
     * Fresh install: place + register, then run migrations if requested. A
     * migration failure rolls back in dependency-safe order — drop the declared
     * tables while files/manifest still exist, delete the row, then remove files.
     */
    private function freshInstall(AddonRegistry $registry, UrlSource $source): void
    {
        $addon = $registry->install($source, $this->registryId);

        if (!$this->runMigrations) {
            return;
        }

        // Checked before the migrations so rollback can drop ONLY tables this
        // install created — never a pre-existing core table a
        // (publisher-authored) manifest might wrongly declare as its own.
        $declared = app(ManifestParser::class)->parse($addon->getPath())->tables ?? [];
        $newTables = array_values(array_filter($declared, fn (string $table): bool => !Schema::hasTable($table)));

        try {
            InstallProgress::set($this->registryId, 'migrating', 85, __('addon-manager::addons.running_migrations'));
            $this->runAddonSetup($addon);
        } catch (Throwable $throwable) {
            $this->rollbackFreshInstall($registry, $addon, $newTables);

            throw new AddonInstallException(__('addon-manager::addons.migration_failed', ['error' => $throwable->getMessage()]), (int) $throwable->getCode(), $throwable);
        }
    }

    /**
     * Roll back a failed fresh install in dependency-safe order: drop only the
     * declared tables that did not exist before it, purge its migration
     * records, delete the row, then remove the files. Bounding the drop to new
     * tables enforces the design's safety premise — a fresh install's tables did
     * not exist before — so a manifest naming a core table can never drop it.
     * Once a table is dropped, what cannot be removed is logged and the rollback
     * finishes.
     *
     * @param list<string> $newTables declared tables that did not exist before migrations
     */
    private function rollbackFreshInstall(AddonRegistry $registry, Addon $addon, array $newTables): void
    {
        $path = $addon->getPath();

        try {
            app(DropAddonTables::class)->handle($newTables);
        } catch (AddonTablesPartlyDroppedException $addonTablesPartlyDroppedException) {
            rescue(fn () => Log::error(sprintf('InstallAddonJob: the failed install of "%s" was only partly rolled back; drop the remaining tables by hand.', $addon->getName()), [
                'dropped'     => $addonTablesPartlyDroppedException->dropped,
                'not_dropped' => $addonTablesPartlyDroppedException->notDropped,
                'exception'   => $addonTablesPartlyDroppedException,
            ]), report: false);
        }

        $purge = app(PurgeAddonMigrationRecords::class);

        try {
            $purge->handle($addon);
        } catch (Throwable $throwable) {
            rescue(fn () => Log::error(sprintf('InstallAddonJob: the migration records of "%s" could not be purged after its failed install; delete them by hand before installing it again.', $addon->getName()), [
                'migrations' => $purge->migrationNames($addon),
                'exception'  => $throwable,
            ]), report: false);
        }

        // removeTables:false — we already dropped exactly the new tables above;
        // delete() only removes the row + asset links here.
        $registry->delete($addon->getName(), removeTables: false);
        File::deleteDirectory($path);
    }

    /**
     * Post-placement hook for updates: runs the new version's migrations inside
     * AddonRegistry::update()'s protected window, so a failure restores the
     * previous version (never dropping tables). In a new process, because this
     * one may hold the previous version's classes.
     *
     * @return Closure(Addon):void
     */
    private function migrationHook(): Closure
    {
        return function (Addon $addon): void {
            InstallProgress::set($this->registryId, 'migrating', 85, __('addon-manager::addons.running_migrations'));
            app(RunInFreshProcess::class)->handle(['addons:setup', (string) $addon->id], function (string $line): void {
                InstallProgress::set($this->registryId, 'migrating', 85, $line);
            });
        };
    }

    private function runAddonSetup(Addon $addon): void
    {
        app(RunAddonSetup::class)->handle($addon, function (string $line): void {
            InstallProgress::set($this->registryId, 'migrating', 85, $line);
        });
    }

    /**
     * Checks that the signed answer is for this request. `name` is the registry id.
     * A field the registry does not send is not checked.
     *
     * @param array<string, mixed> $payload
     */
    private function assertSignedFieldsMatch(array $payload): void
    {
        if (isset($payload['name']) && strcasecmp((string) $payload['name'], $this->registryId) !== 0) {
            throw new AddonInstallException(__('addon-manager::addons.registry_other_addon'));
        }

        if (isset($payload['version']) && ltrim((string) $payload['version'], 'vV') !== ltrim($this->version, 'vV')) {
            throw new AddonInstallException(__('addon-manager::addons.registry_other_version'));
        }

        if (isset($payload['expires_at']) && !(strtotime((string) $payload['expires_at']) > now()->getTimestamp())) {
            throw new AddonInstallException(__('addon-manager::addons.registry_expired'));
        }
    }

    private function mintErrorMessage(int $status): string
    {
        return match ($status) {
            404     => __('addon-manager::addons.release_unavailable'),
            503     => __('addon-manager::addons.release_not_ready'),
            default => __('addon-manager::addons.mint_failed', ['status' => $status]),
        };
    }

    private function notify(bool $success, string $title, string $body): void
    {
        $user = User::find($this->userId);

        if ($user === null) {
            return;
        }

        $notification = Notification::make()->title($title)->body($body);
        $success ? $notification->success() : $notification->danger();
        $notification->sendToDatabase($user);
    }
}
