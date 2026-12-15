<?php

declare(strict_types=1);

namespace Modules\AddonManager\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Modules\AddonManager\Jobs\InstallAddonJob;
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

    public function handle(RegistryClient $registry): int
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

        $entry = $catalog['entries'][$registryId] ?? null;

        if ($entry === null) {
            $this->components->error(sprintf('%s is not in the registry catalog.', $registryId));

            return self::FAILURE;
        }

        $current = (string) ($entry['version'] ?? '');

        if ($current === '') {
            $this->components->error(sprintf('%s has no installable version.', $registryId));

            return self::FAILURE;
        }

        if ($requested !== null && $requested !== $current) {
            $this->components->error(sprintf('%s@%s is not the current version of %s. Only %s@%s can be installed.', $registryId, $requested, $registryId, $registryId, $current));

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
