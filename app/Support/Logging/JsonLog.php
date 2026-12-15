<?php

declare(strict_types=1);

namespace App\Support\Logging;

use Illuminate\Support\Carbon;
use Opcodes\LogViewer\Facades\LogViewer;
use Opcodes\LogViewer\Logs\LaravelLog;
use Override;
use Throwable;

/**
 * The admin log viewer's reader for our log files: the JSON lines Monolog's
 * JsonFormatter writes, and the text lines of older versions. Both, because a
 * file can hold the two formats on the day a site is updated.
 */
class JsonLog extends LaravelLog
{
    #[Override]
    public static function matches(string $text, ?int &$timestamp = null, ?string &$level = null): bool
    {
        $record = self::decode($text);

        if ($record === null) {
            return parent::matches($text, $timestamp, $level);
        }

        try {
            $timestamp = Carbon::parse($record['datetime'])->getTimestamp();
        } catch (Throwable) {
            return false;
        }

        $level = $record['level_name'];

        return true;
    }

    #[Override]
    protected function parseText(array &$matches = []): void
    {
        $record = self::decode((string) $this->text);

        if ($record === null) {
            parent::parseText($matches);

            return;
        }

        $this->datetime = Carbon::parse($record['datetime'])->setTimezone(LogViewer::timezone());
        $this->level = $record['level_name'];
        $this->message = trim((string) ($record['message'] ?? ''));
        $this->context = is_array($record['context'] ?? null) ? $record['context'] : [];
        $this->extra = is_array($record['extra'] ?? null) ? $record['extra'] : [];
        // Monolog's channel name is the environment, as in the text format.
        $this->extra['environment'] = $record['channel'] ?? null;
    }

    /**
     * @return array{datetime: string, level_name: string, message?: string, channel?: string, context?: mixed, extra?: mixed}|null
     */
    private static function decode(string $text): ?array
    {
        $text = trim($text);

        if (!str_starts_with($text, '{')) {
            return null;
        }

        $record = json_decode($text, true);

        if (!is_array($record) || !is_string($record['datetime'] ?? null) || !is_string($record['level_name'] ?? null)) {
            return null;
        }

        /** @var array{datetime: string, level_name: string, message?: string, channel?: string, context?: mixed, extra?: mixed} $record */
        return $record;
    }
}
