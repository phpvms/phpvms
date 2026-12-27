<?php

declare(strict_types=1);

namespace App\Features\Addons\Actions;

use Closure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessSignaledException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Runs an artisan command in a new PHP process. PHP cannot reload a class, so
 * after an addon's files are replaced only a new process runs the new code.
 */
class RunInFreshProcess
{
    /** Below the 600 s of the install job, so there is still time to restore. */
    private const int TIMEOUT = 540;

    /** Precedes the reason on stderr, where a log channel may write too. */
    public const string REASON = 'addon-process-failed: ';

    /**
     * @param list<string>                 $command the artisan command and its arguments
     * @param (Closure(string): void)|null $log     receives each output line
     *
     * @throws RuntimeException when the process fails, dies or does not end in time
     */
    public function handle(array $command, ?Closure $log = null): void
    {
        // Run here without proc_open, and when a new process cannot see the rows: an
        // in-memory database or an open transaction. Classes loaded before stay old.
        if (!function_exists('proc_open') || DB::transactionLevel() > 0 || config('database.connections.'.config('database.default').'.database') === ':memory:') {
            if (Artisan::call(implode(' ', $command)) !== 0) {
                throw new RuntimeException(Str::limit(trim(Str::afterLast(Artisan::output(), self::REASON)), 600));
            }

            return;
        }

        // Only the file name: a folder may also have "-fpm" in its name.
        $php = (string) preg_replace('#-fpm(?=[^/\\\\]*$)#', '', new PhpExecutableFinder()->find(false) ?: 'php');
        $cgi = str_contains($php, '-cgi') ? ['-d', 'register_argc_argv=On'] : [];

        $process = new Process([$php, ...$cgi, base_path('artisan'), ...$command], base_path(), timeout: self::TIMEOUT);

        try {
            $process->run(function (string $type, string $buffer) use ($log): void {
                if ($type === Process::OUT && $log instanceof Closure) {
                    array_map($log, array_filter(array_map(trim(...), explode("\n", $buffer))));
                }
            });
        } catch (ProcessTimedOutException $exception) {
            throw new RuntimeException(__('errors.addon_process.timeout', ['seconds' => self::TIMEOUT]), 0, $exception);
        } catch (ProcessSignaledException $exception) {
            throw new RuntimeException(__('errors.addon_process.killed', ['signal' => $exception->getSignal()]), 0, $exception);
        }

        if ($process->isSuccessful()) {
            return;
        }

        $errors = $process->getErrorOutput();
        $output = trim($errors) ?: trim($process->getOutput());
        // The child's stderr ends here, so keep it for the log.
        Log::error(sprintf('RunInFreshProcess: "%s" failed with code %d', implode(' ', $command), $process->getExitCode()), ['output' => Str::limit($output, 5000)]);

        $reason = str_contains($errors, self::REASON) ? Str::afterLast($errors, self::REASON) : $output;

        throw new RuntimeException(Str::limit(trim($reason), 600) ?: __('errors.addon_process.stopped', ['code' => $process->getExitCode()]));
    }
}
