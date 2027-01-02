<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\AddonRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Signature('addons:relink')]
#[Description('Rebuild public asset symlinks (storage/app/public/ext/{name}) for all enabled addons')]
class AddonsRelink extends Command
{
    public function handle(AddonRegistry $registry): int
    {
        // composer install runs this before any database or migration exists.
        if (!$this->addonsTableExists()) {
            return self::SUCCESS;
        }

        $registry->relinkAssets(fn (string $path) => $this->warn(__('filament.maintenance_folder_moved', ['path' => $path])));

        $this->info('Addon asset links rebuilt.');

        return self::SUCCESS;
    }

    private function addonsTableExists(): bool
    {
        try {
            return Schema::hasTable('addons');
        } catch (Throwable $throwable) {
            // Logged, not printed: composer install must stay quiet without a database.
            Log::warning('addons:relink skipped, database unreachable: '.$throwable->getMessage());

            return false;
        }
    }
}
