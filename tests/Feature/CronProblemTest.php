<?php

declare(strict_types=1);

use App\Services\CronService;
use App\Services\KvpService;

test('the cron is reported as a problem after 12 hours without a run', function (int $minutesAgo, bool $problem): void {
    app(KvpService::class)->save('cron_last_run', now('UTC')->subMinutes($minutesAgo)->format(DateTime::ISO8601));

    expect(app(CronService::class)->cronProblemExists())->toBe($problem);
})->with([
    'just now'   => [0, false],
    '59 minutes' => [59, false],
    '11 hours'   => [11 * 60, false],
    '13 hours'   => [13 * 60, true],
    'three days' => [3 * 24 * 60, true],
]);
