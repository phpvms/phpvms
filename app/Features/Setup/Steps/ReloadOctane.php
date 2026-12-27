<?php

declare(strict_types=1);

namespace App\Features\Setup\Steps;

use App\Features\Addons\Support\OctaneReloader;
use App\Features\Setup\Contracts\Step;
use App\Features\Setup\Enums\SetupStep;
use App\Features\Setup\Support\StepContext;

final class ReloadOctane implements Step
{
    public function step(): SetupStep
    {
        return SetupStep::OctaneReload;
    }

    public function applies(StepContext $ctx): bool
    {
        return true;
    }

    public function run(StepContext $ctx): void
    {
        $skipped = app(OctaneReloader::class)->reloadFromConsole();

        if ($skipped !== null) {
            ($ctx->log)($skipped);
        }
    }
}
