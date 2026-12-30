<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\CacheBasedSessionHandler;
use Illuminate\Session\Middleware\StartSession as BaseStartSession;
use Illuminate\Support\Facades\Auth;
use Override;

/** Keeps visitors' cached sessions short, so they do not pile up under a long SESSION_LIFETIME. */
class StartSession extends BaseStartSession
{
    private const int GUEST_MINUTES = 120;

    /**
     * @param Request $request
     */
    #[Override]
    protected function saveSession($request): void
    {
        $session = $this->manager->driver();
        $handler = $session->getHandler();

        if ($handler instanceof CacheBasedSessionHandler) {
            $minutes = (int) $this->manager->getSessionConfig()['lifetime'];

            // The session data, not Auth::check(): many requests never resolve the user.
            if (!$session->has(Auth::guard('web')->getName())) {
                $minutes = min(self::GUEST_MINUTES, $minutes);
            }

            $session->setHandler(new CacheBasedSessionHandler($handler->getCache(), $minutes));
        }

        parent::saveSession($request);
    }
}
