<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The laracasts/flash messages (`flash()`, `Flash::success()`) for a theme to show.
 */
final class FlashMessages
{
    /**
     * Message objects within the request, plain arrays after a redirect (JSON
     * sessions). Both read as `['level']` and `['message']`.
     */
    public static function all(Request $request): Collection
    {
        return collect($request->session()->get('flash_notification'));
    }

    /**
     * The first message at a level; `error()` writes the level 'danger'.
     */
    public static function first(Request $request, string $level): ?string
    {
        return self::all($request)->firstWhere('level', $level)['message'] ?? null;
    }
}
