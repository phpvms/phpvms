<?php

declare(strict_types=1);

namespace App\Features\Addons\Support;

/**
 * PHP's execution time limit in this process.
 */
class TimeLimit
{
    /**
     * Turn the limit off if PHP allows it, and put it back when the request ends:
     * a FrankenPHP worker keeps the changed limit for later requests.
     *
     * @return int the limit in seconds that still applies, 0 for none
     */
    public function lift(): int
    {
        $limit = (int) ini_get('max_execution_time');

        if ($limit === 0 || !function_exists('set_time_limit')) {
            return $limit;
        }

        // Read the limit back: Xdebug's coverage mode changes it but returns false.
        @set_time_limit(0);
        if ((int) ini_get('max_execution_time') !== 0) {
            return $limit;
        }

        app()->terminating(static fn (): bool => @set_time_limit($limit));

        return 0;
    }
}
