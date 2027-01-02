<?php

declare(strict_types=1);

use App\Models\Purchase;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Support.php';

beforeEach(function (): void {
    if (DB::getDriverName() === 'sqlite') {
        $this->markTestSkipped('Concurrent purchase tests require database row locks.');
    }
});

/**
 * @param  list<array{user: int, file: string}>           $attempts
 * @return list<array{status: string, type: string|null}>
 */
function racePurchases(array $attempts): array
{
    $directory = sys_get_temp_dir().'/phpvms-purchase-race-'.bin2hex(random_bytes(8));
    mkdir($directory, 0700);
    $processes = [];
    $connection = config('database.connections.'.DB::getDefaultConnection());

    foreach ($attempts as $index => $attempt) {
        $payload = base64_encode(json_encode([
            'attempt'    => $attempt,
            'ready'      => $directory.'/ready-'.$index,
            'go'         => $directory.'/go',
            'result'     => $directory.'/result-'.$index,
            'kvp'        => config('phpvms.kvp_storage_path'),
            'connection' => [
                'driver'   => DB::getDriverName(),
                'url'      => $connection['url'] ?? null,
                'host'     => $connection['host'] ?? null,
                'port'     => $connection['port'] ?? null,
                'database' => $connection['database'] ?? null,
                'username' => $connection['username'] ?? null,
                'password' => $connection['password'] ?? null,
            ],
        ], JSON_THROW_ON_ERROR));
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, base_path('tests/Support/purchase-race-worker.php')],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            base_path(),
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start concurrent purchase worker.');
        }

        // Not as an argument: it holds the database password, and other users can list arguments
        fwrite($pipes[0], $payload);
        fclose($pipes[0]);

        $processes[] = ['process' => $process, 'pipes' => $pipes];
    }

    try {
        $deadline = microtime(true) + 10;
        do {
            $ready = count(glob($directory.'/ready-*') ?: []);
            if ($ready === count($attempts)) {
                break;
            }

            usleep(1000);
        } while (microtime(true) < $deadline);

        if ($ready !== count($attempts)) {
            throw new RuntimeException('Concurrent purchase workers did not become ready.');
        }

        touch($directory.'/go');
        $deadline = microtime(true) + 60;
        while (array_any($processes, fn (array $worker): bool => proc_get_status($worker['process'])['running'])) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Concurrent purchase workers did not finish.');
            }

            usleep(1000);
        }

        foreach ($processes as $worker) {
            $stdout = stream_get_contents($worker['pipes'][1]);
            $stderr = stream_get_contents($worker['pipes'][2]);
            fclose($worker['pipes'][1]);
            fclose($worker['pipes'][2]);
            $exitCode = proc_close($worker['process']);
            if ($exitCode !== 0) {
                throw new RuntimeException(trim($stderr) ?: trim($stdout));
            }
        }

        return array_map(
            fn (int $index): array => json_decode(
                (string) file_get_contents($directory.'/result-'.$index),
                true,
                flags: JSON_THROW_ON_ERROR,
            ),
            array_keys($attempts),
        );
    } finally {
        foreach ($processes as $worker) {
            if (is_resource($worker['process'])) {
                proc_terminate($worker['process']);
                proc_close($worker['process']);
            }
        }

        foreach (glob($directory.'/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($directory);
    }
}

/**
 * Commit fixtures so forked workers can see them, then restore a clean database
 * and transaction for RefreshDatabase after the race.
 *
 * @param Closure(): void $assertions
 */
function withCommittedPurchaseFixtures(Closure $assertions): void
{
    DB::commit();

    try {
        $assertions();
    } finally {
        DB::disconnect();
        DB::reconnect();
        Artisan::call('migrate:fresh', ['--force' => true]);
        RefreshDatabaseState::$migrated = true;
        DB::beginTransaction();
    }
}

it('charges once when one pilot buys a file twice at the same time', function (): void {
    $user = pilotWith(2000);
    $file = pricedFile(800);

    withCommittedPurchaseFixtures(function () use ($user, $file): void {
        $attempt = ['user' => $user->id, 'file' => $file->id];
        $results = racePurchases([$attempt, $attempt]);

        expect(array_column($results, 'status'))->toBe(['bought', 'bought'])
            ->and(Purchase::count())->toBe(1)
            ->and(app(PurchaseService::class)->balance($user)->getAmount())->toBe(1200)
            ->and($user->journal->refresh()->balance->getAmount())->toBe(1200);
    });
});

it('does not overdraw a pilot who buys two files at the same time', function (): void {
    $user = pilotWith(800);
    $files = [pricedFile(800), pricedFile(800)];

    withCommittedPurchaseFixtures(function () use ($user, $files): void {
        $results = racePurchases([
            ['user' => $user->id, 'file' => $files[0]->id],
            ['user' => $user->id, 'file' => $files[1]->id],
        ]);

        expect(collect($results)->where('status', 'bought')->count())->toBe(1)
            ->and(collect($results)->where('type', 'InsufficientBalance')->count())->toBe(1)
            ->and(app(PurchaseService::class)->balance($user)->getAmount())->toBe(0);
    });
});
