<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Live map payloads that every visitor polls, held for a few seconds
 * (`cache.keys.LIVE_MAP`): one build serves every poll in that window, not
 * a query and a serialization per visitor. Only for a payload that is the
 * same for everyone who gets it. The JSON body is cached, not objects.
 */
final class LiveMapResponse
{
    /**
     * @param Closure(): JsonResponse $build
     */
    public static function remember(string $name, Closure $build): JsonResponse
    {
        /** @var array{key: string, time: int} $cache */
        $cache = config('cache.keys.LIVE_MAP');

        $json = Cache::remember(
            $cache['key'].$name,
            $cache['time'],
            fn (): string => (string) $build()->getContent(),
        );

        return JsonResponse::fromJsonString($json);
    }
}
