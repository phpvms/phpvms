<?php

declare(strict_types=1);

namespace App\Features\Setup\Steps;

use App\Features\Addons\AddonRegistry;
use App\Features\Setup\Contracts\Step;
use App\Features\Setup\Enums\SetupStep;
use App\Features\Setup\Support\StepContext;

/**
 * Rebuild every enabled addon's asset link under storage/app/public/ext, so a
 * restored or redeployed site serves theme and addon assets without a manual
 * addons:relink. Also clears the links the old layout left in public/ext.
 */
final readonly class RelinkAddonAssets implements Step
{
    public function __construct(private AddonRegistry $registry) {}

    public function step(): SetupStep
    {
        return SetupStep::AddonAssets;
    }

    public function applies(StepContext $ctx): bool
    {
        return true;
    }

    public function run(StepContext $ctx): void
    {
        foreach ($this->registry->relinkAssets() as $path) {
            ($ctx->log)(__('filament.maintenance_folder_moved', ['path' => $path]));
        }
    }
}
