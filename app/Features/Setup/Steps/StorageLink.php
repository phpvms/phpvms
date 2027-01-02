<?php

declare(strict_types=1);

namespace App\Features\Setup\Steps;

use App\Features\Addons\Support\AddonAssetLinker;
use App\Features\Setup\Contracts\Step;
use App\Features\Setup\Enums\SetupStep;
use App\Features\Setup\Support\StepContext;
use App\Support\PublicPath;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class StorageLink implements Step
{
    public function step(): SetupStep
    {
        return SetupStep::StorageLink;
    }

    public function applies(StepContext $ctx): bool
    {
        return true;
    }

    public function run(StepContext $ctx): void
    {
        // A split layout's web root gets the new public files; a no-op otherwise.
        PublicPath::sync(app());

        $this->clearTheWay($ctx);

        $failure = null;

        try {
            Artisan::call('storage:link', ['--relative' => true]);
        } catch (Throwable $throwable) {
            $failure = $throwable;
            Log::warning('Could not create the public/storage link', ['exception' => $throwable]);
        }

        // storage:link reports a refusal without throwing, so verify the target.
        $target = realpath(storage_path('app/public'));

        if ($target === false || realpath(public_path('storage')) !== $target) {
            throw new RuntimeException('public/storage could not be linked to storage/app/public'.($failure instanceof Throwable ? ': '.$failure->getMessage() : ''), 0, $failure);
        }
    }

    /**
     * Remove whatever storage:link would refuse to replace: a wrong link, or a
     * real folder left by an upload or a copy, which is moved and never deleted.
     */
    private function clearTheWay(StepContext $ctx): void
    {
        $link = public_path('storage');

        if (realpath($link) === realpath(storage_path('app/public'))) {
            return;
        }

        if (!is_writable(public_path())) {
            throw new RuntimeException(__('filament.maintenance_web_folder_not_writable', ['path' => public_path()]));
        }

        if (is_link($link)) {
            unlink($link);
        } elseif (file_exists($link)) {
            ($ctx->log)(__('filament.maintenance_folder_moved', ['path' => AddonAssetLinker::moveAside($link)]));
        }
    }
}
