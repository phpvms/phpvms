<?php

declare(strict_types=1);

test('a redis session keeps its key when CACHE_PREFIX changes', function (): void {
    $server = $_SERVER;

    // Nothing connects to Redis: the store only opens a connection on its first command.
    $prefixes = function (string $cachePrefix): array {
        $_SERVER['CACHE_PREFIX'] = $cachePrefix;
        config(['cache' => require config_path('cache.php'), 'session' => require config_path('session.php')]);
        app('cache')->forgetDriver('redis');
        app('session')->forgetDrivers();

        return [
            app('session')->driver('redis')->getHandler()->getCache()->getStore()->getPrefix(),
            app('cache')->store('redis')->getStore()->getPrefix(),
        ];
    };

    try {
        [$session, $cache] = $prefixes('v1-');

        expect($session)->toStartWith('session-')->toBe($prefixes('v2-')[0])
            ->and($cache)->toBe('v1-');
    } finally {
        $_SERVER = $server;
    }
});
