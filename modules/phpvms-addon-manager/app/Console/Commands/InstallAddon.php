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
    {registry_id : The addon to install, as author/package}
    {--addon-version= : Must be the catalog\'s current version (the only one that can be installed)}
    {--no-migrations : Do not run the addon\'s migrations}')]
class InstallAddon extends Command
{
    public function handle(RegistryClient $registry): int
    {
        $registryId = (string) $this->argument('registry_id');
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
        $requested = $this->option('addon-version');

        if ($current === '') {
            $this->components->error(sprintf('%s has no installable version.', $registryId));

            return self::FAILURE;
        }

        if (filled($requested) && $requested !== $current) {
            $this->components->error(sprintf('--addon-version=%s is not the current version of %s. Only %s can be installed.', $requested, $registryId, $current));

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
