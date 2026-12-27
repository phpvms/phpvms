<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\Actions\RunAddonSetup;
use App\Features\Addons\Actions\RunInFreshProcess;
use App\Features\Addons\AddonRegistry;
use App\Models\Addon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Hidden;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * The part of an addon update that needs the new classes. An update starts it
 * as its own process; see RunInFreshProcess.
 */
#[AsCommand(name: 'addons:setup', description: 'Run the migrations and seeders of one addon', hidden: true)]
#[Description('Run the migrations and seeders of one addon')]
#[Hidden]
#[Signature('addons:setup
    {id : The id of the addon row}
    {--updated-from= : Call onUpdate() for an update from this version instead}')]
class AddonsSetup extends Command
{
    public function handle(RunAddonSetup $setup, AddonRegistry $registry): int
    {
        $fail = function (string $reason): void {
            $this->output->getErrorStyle()->writeln(RunInFreshProcess::REASON.$reason, OutputInterface::OUTPUT_RAW);
        };

        // A fatal error skips the catch below.
        register_shutdown_function(static function () use ($fail): void {
            $error = error_get_last();

            if (in_array($error['type'] ?? 0, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
                ini_set('memory_limit', '-1');
                $fail($error['message']);
            }
        });

        try {
            $addon = Addon::query()->findOrFail($this->argument('id'));
            $from = $this->option('updated-from');

            if ($from === null) {
                $setup->handle($addon, function (string $line): void {
                    $this->line($line);
                });
            } else {
                $registry->runUpdateHook($addon, $from);
            }
        } catch (Throwable $throwable) {
            report($throwable);
            $fail($throwable->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
