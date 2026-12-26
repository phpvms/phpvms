<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The laracasts/flash messages (`flash()`, `Flash::success()`) for a theme to show.
 */
final class FlashMessages
{
    private const string KEY = 'flash_notification';

    /**
     * Takes the messages out of the session, so they show once. Later calls in the
     * same request get the same list.
     *
     * @return list<array{level: string, message: string}>
     */
    public static function all(Request $request): array
    {
        if (!$request->attributes->has(self::KEY)) {
            $messages = [];

            // Message objects within the request, plain arrays after a redirect (JSON sessions).
            foreach (collect($request->session()->pull(self::KEY)) as $message) {
                $message = (array) $message;

                if (filled($message['message'] ?? null)) {
                    $messages[] = ['level' => (string) ($message['level'] ?? 'info'), 'message' => (string) $message['message']];
                }
            }

            $request->attributes->set(self::KEY, $messages);
        }

        return $request->attributes->get(self::KEY);
    }

    /**
     * Puts back what all() took, for a response that is thrown away.
     */
    public static function restore(Request $request): void
    {
        if ($request->attributes->has(self::KEY)) {
            $request->session()->flash(self::KEY, $request->attributes->get(self::KEY));
        }
    }

    /**
     * The first message at a level; `error()` writes the level 'danger'.
     */
    public static function first(Request $request, string $level): ?string
    {
        return collect(self::all($request))->firstWhere('level', $level)['message'] ?? null;
    }
}
