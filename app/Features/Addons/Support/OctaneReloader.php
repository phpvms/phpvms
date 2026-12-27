<?php

declare(strict_types=1);

namespace App\Features\Addons\Support;

use Closure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Gracefully reloads Octane workers after an addon lifecycle mutation so the
 * new boot-cache state (PSR-4 + providers) takes effect. From the console (cron,
 * queue worker, artisan) it reloads a running server. No-op otherwise.
 *
 * The detection and process-run are injected so the behaviour is unit-testable
 * without spawning a real process.
 */
class OctaneReloader
{
    /** @var Closure(): bool */
    private readonly Closure $underOctane;

    /** @var Closure(array<int, string>): void */
    private readonly Closure $runner;

    /**
     * @param (Closure(): bool)|null                  $underOctane Defaults to runtime detection.
     * @param (Closure(array<int,string>): void)|null $runner      Defaults to a detached Process run.
     */
    public function __construct(?Closure $underOctane = null, ?Closure $runner = null)
    {
        // Octane sets $_SERVER['LARAVEL_OCTANE'] inside its worker processes; it
        // is absent under php-fpm/CLI. This is far more reliable than the
        // octane.enabled config flag (which defaults to true everywhere).
        $this->underOctane = $underOctane ?? static fn (): bool => ($_SERVER['LARAVEL_OCTANE'] ?? false) !== false;
        // Detached: the reload waits for this worker's request to end, so
        // waiting on it here deadlocks until Octane force-kills the thread.
        $this->runner = $runner ?? static function (array $command): void {
            $line = implode(' ', array_map(escapeshellarg(...), $command)).' > /dev/null 2>&1 &';
            Process::fromShellCommandline($line, base_path())->run();
        };
    }

    /**
     * Reload Octane workers from inside one, or from the console.
     * Best-effort: failures are logged, never thrown.
     */
    public function reload(): void
    {
        try {
            if (($this->underOctane)()) {
                ($this->runner)($this->command());
            } else {
                $this->reloadFromConsole();
            }
        } catch (Throwable $throwable) {
            Log::warning('Addon Octane reload failed: '.$throwable->getMessage());
        }
    }

    /**
     * Whether this process is an Octane worker. FrankenPHP kills a request
     * that still runs a few seconds after it asks for a reload.
     */
    public function insideWorker(): bool
    {
        return ($this->underOctane)();
    }

    /**
     * Reload a server that runs beside this console process.
     *
     * @return string|null why there was nothing to reload, or null after a reload
     *
     * @throws RuntimeException when the reload fails
     */
    public function reloadFromConsole(): ?string
    {
        // Octane registers its commands only under the console.
        if (!app()->runningInConsole() || !array_key_exists('octane:status', Artisan::all())) {
            return 'Octane commands are not available, skipping reload';
        }

        // Exit 0 means a server is running; before Octane starts (Docker) there is nothing to reload.
        if (Artisan::call('octane:status') !== 0) {
            return 'Octane is not running, skipping reload';
        }

        if (Artisan::call('octane:reload') !== 0) {
            throw new RuntimeException('octane:reload failed: '.trim(Artisan::output()));
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function command(): array
    {
        $php = new PhpExecutableFinder()->find(false) ?: 'php';
        $php = str_replace('-fpm', '', $php);

        return [$php, base_path('artisan'), 'octane:reload'];
    }
}
