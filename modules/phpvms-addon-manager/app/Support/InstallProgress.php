<?php

declare(strict_types=1);

namespace Modules\AddonManager\Support;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;

/**
 * Cache-backed install progress for an addon, keyed by its registry id. The
 * install job writes each phase; the Addons page polls and renders it while a
 * job is active. The durable record of an install is the addons row + the
 * completion notification. A failure is kept until it is dismissed or retried.
 *
 * @phpstan-type Progress array{status: string, pct: int, message: string, at?: int, update?: bool}
 */
class InstallProgress
{
    private const int TTL_MINUTES = 15;

    public static function key(string $registryId): string
    {
        return 'addon-install:'.$registryId;
    }

    /** A running install that reports nothing for this long is dead. The job's own timeout. */
    private const int STALE_SECONDS = 600;

    /**
     * @param ?bool $update whether an installed addon is being updated; null keeps the last value
     */
    public static function set(string $registryId, string $status, int $pct, string $message, ?bool $update = null): void
    {
        $value = [
            'status'  => $status,
            'pct'     => $pct,
            'message' => $message,
            'at'      => now()->getTimestamp(),
            'update'  => $update ?? self::cache()->get(self::key($registryId))['update'] ?? false,
        ];

        // A running or failed state must outlive the next page load, however late. A job
        // that is only waiting can be lost with its queue, so that one still expires.
        if (in_array($status, ['queued', 'done'], true)) {
            self::cache()->put(self::key($registryId), $value, now()->addMinutes(self::TTL_MINUTES));
        } else {
            self::cache()->forever(self::key($registryId), $value);
        }
    }

    /**
     * Record why an install failed, safe to show: URLs keep only their host.
     *
     * @param  string $note appended after the reason is shortened, so it is never cut off
     * @return string the message as stored
     */
    public static function fail(string $registryId, string $reason, string $note = ''): string
    {
        // A database error lists the connection and the bound values.
        $reason = Str::before($reason, ' (Connection: ');
        $reason = (string) preg_replace('#\b(https?://)(?:[^\s/@]*@)?([^\s/?\#:]+(?::\d+)?)[^\s"\')]*#i', '$1$2/…', $reason);
        $reason = Str::limit(trim($reason), 600);
        $reason = $note === '' ? $reason : rtrim($reason, '.').'. '.$note;

        self::set($registryId, 'error', 100, $reason);

        return $reason;
    }

    /**
     * @return Progress|null
     */
    public static function get(string $registryId): ?array
    {
        /** @var Progress|null $value */
        $value = self::cache()->get(self::key($registryId));

        // Killed with no chance to say so. A waiting job has not started its clock.
        if ($value !== null && !in_array($value['status'], ['queued', 'done', 'error'], true)
            && isset($value['at']) && now()->getTimestamp() - $value['at'] > self::STALE_SECONDS) {
            self::fail($registryId, __('addon-manager::addons.install_interrupted'));
            $value = self::cache()->get(self::key($registryId));
        }

        return $value;
    }

    /**
     * True while a job is mid-flight (any non-terminal phase).
     */
    public static function isActive(string $registryId): bool
    {
        $progress = self::get($registryId);

        return $progress !== null && !in_array($progress['status'], ['done', 'error'], true);
    }

    public static function clear(string $registryId): void
    {
        self::cache()->forget(self::key($registryId));
    }

    /**
     * Persistent store so progress written by the install job is readable by the
     * later poll requests — the app's non-persistent `array` default would drop
     * it between requests. Store resolution is shared with RegistryClient via
     * RegistryCache.
     */
    private static function cache(): Repository
    {
        return RegistryCache::store();
    }
}
