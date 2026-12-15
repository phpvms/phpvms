<?php

declare(strict_types=1);

namespace Modules\AddonManager\Console\Commands;

use App\Models\Addon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Modules\AddonManager\Jobs\InstallAddonJob;
use Modules\AddonManager\Services\CompatibilityEvaluator;
use Modules\AddonManager\Services\RegistryClient;
use Modules\AddonManager\Support\InstallProgress;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Install (or update, when already installed) an addon from the registry by
 * running the same InstallAddonJob the Addons page uses, synchronously.
 */
#[AsCommand(name: 'addons:install', description: 'Install or update an addon from the registry')]
#[Description('Install or update an addon from the registry')]
#[Signature('addons:install
    {registry_id : The addon to install, as author/package, or author/package@version (only the catalog\'s current version can be installed)}
    {--no-migrations : Do not run the addon\'s migrations}')]
class InstallAddon extends Command
{
    /** Semantic version, with an optional pre-release and build part. */
    private const string VERSION_PATTERN = '/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?(?:\+[0-9A-Za-z.-]+)?$/';

    public function handle(RegistryClient $registry, CompatibilityEvaluator $evaluator): int
    {
        $registryId = (string) $this->argument('registry_id');
        $requested = null;

        // author/package@1.2.0: the version is whatever follows the last @.
        $at = strrpos($registryId, '@');

        if ($at !== false) {
            $requested = substr($registryId, $at + 1);
            $registryId = substr($registryId, 0, $at);

            if (preg_match(self::VERSION_PATTERN, $requested) !== 1) {
                $this->components->error(sprintf('"%s" is not a valid version. Use author/package@1.2.0.', $requested));

                return self::FAILURE;
            }
        }

        $catalog = $registry->refresh();

        if ($catalog['error'] !== null) {
            $this->components->error('Could not reach the registry: '.$catalog['error']);

            return self::FAILURE;
        }

        // A forced refresh comes back stale only when the fetch failed and the
        // last cached catalog was served instead; the mint would fail the same way.
        if ($catalog['stale']) {
            $this->components->error('Could not reach the registry. Only an older cached catalog is available.');

            return self::FAILURE;
        }

        // Case-insensitive, as on the Addons page; the catalog's own id is used from here on.
        $entry = collect($catalog['entries'])->first(fn (array $entry, string $key): bool => Str::lower($key) === Str::lower($registryId));

        if ($entry === null) {
            $this->components->error(sprintf('%s is not in the registry catalog.', $registryId));

            return self::FAILURE;
        }

        $registryId = (string) $entry['registry_id'];

        $current = (string) ($entry['version'] ?? '');

        if ($current === '') {
            $this->components->error(sprintf('%s has no installable version.', $registryId));

            return self::FAILURE;
        }

        if ($requested !== null && $requested !== $current) {
            $this->components->error(sprintf('%s@%s is not the current version of %s. Only %s@%s can be installed.', $registryId, $requested, $registryId, $registryId, $current));

            return self::FAILURE;
        }

        $compatibility = $evaluator->evaluate($entry);

        if (!$compatibility['compatible']) {
            $this->components->error(sprintf('%s cannot be installed: %s.', $registryId, $compatibility['reason']));

            return self::FAILURE;
        }

        $installed = (string) Addon::query()
            ->whereRaw('LOWER(registry_id) = ?', [Str::lower($registryId)])
            ->value('version');

        if ($evaluator->isNewer($installed, $current)) {
            $this->components->error(sprintf("%s %s is installed, which is newer than the catalog's %s.", $registryId, $installed, $current));

            return self::FAILURE;
        }

        if (InstallProgress::isActive($registryId)) {
            $this->components->error(sprintf('An install of %s is already running.', $registryId));

            return self::FAILURE;
        }

        // No user to notify from the CLI (the job skips the bell for an unknown
        // id); the result is read back from the progress record instead.
        InstallProgress::clear($registryId);
        Bus::dispatchSync(new InstallAddonJob($registryId, $current, !$this->option('no-migrations'), 0));

        $progress = InstallProgress::get($registryId);

        if (($progress['status'] ?? null) !== 'done') {
            $this->components->error($progress['message'] ?? sprintf('Installing %s failed.', $registryId));

            return self::FAILURE;
        }

        $this->components->info(sprintf('%s %s installed.', $registryId, $current));

        return self::SUCCESS;
    }
}
