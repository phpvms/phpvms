<?php

declare(strict_types=1);

it('runs queued jobs from cron as 7.x did unless told otherwise', function (array $env, bool $expected): void {
    $saved = [$_ENV, $_SERVER, []];

    foreach (['RUN_QUEUED_JOBS_IN_CRON', 'QUEUE_WORKER'] as $name) {
        $saved[2][$name] = getenv($name);
        unset($_ENV[$name], $_SERVER[$name]);
        putenv($name);
    }

    try {
        foreach ($env as $name => $value) {
            $_SERVER[$name] = $value;
        }

        expect((require config_path('phpvms.php'))['run_queued_jobs_in_cron'])->toBe($expected);
    } finally {
        [$_ENV, $_SERVER] = $saved;

        foreach ($saved[2] as $name => $value) {
            putenv($value === false ? $name : $name.'='.$value);
        }
    }
})->with([
    'nothing set'            => [[], true],
    'only the 7.x worker'    => [['QUEUE_WORKER' => 'true'], false],
    'only the new name'      => [['RUN_QUEUED_JOBS_IN_CRON' => 'false'], false],
    'new name wins over 7.x' => [['RUN_QUEUED_JOBS_IN_CRON' => 'true', 'QUEUE_WORKER' => 'true'], true],
]);
