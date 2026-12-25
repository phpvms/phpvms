<?php

declare(strict_types=1);

namespace App\Notifications;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\URL;
use Override;

/**
 * Builds every notification's links (mail, Discord, database) from APP_URL, whether a web
 * request, queue worker or web cron sends it. A site that never set APP_URL uses
 * the address an admin last signed in on ({@see remember()}).
 */
final class SiteUrlChannelManager extends ChannelManager
{
    private const string KVP_KEY = 'site_url';

    private int $depth = 0;

    /** Called for signed-in admins only: they use the site on its real address. */
    public static function remember(Request $request): void
    {
        if (self::isUnset() && kvp(self::KVP_KEY) !== $request->root()) {
            kvp_save(self::KVP_KEY, $request->root());
        }
    }

    /** Blank as .env.example ships it, or the framework's default when the line is missing. */
    private static function isUnset(): bool
    {
        return in_array((string) config('app.url'), ['', 'http://localhost'], true);
    }

    #[Override]
    public function send($notifiables, $notification): void
    {
        $this->onSiteUrl(fn () => parent::send($notifiables, $notification));
    }

    #[Override]
    public function sendNow($notifiables, $notification, ?array $channels = null): void
    {
        $this->onSiteUrl(fn () => parent::sendNow($notifiables, $notification, $channels));
    }

    private function onSiteUrl(Closure $send): void
    {
        if ($this->depth++ === 0) {
            $url = (string) config('app.url');
            $url = self::isUnset() ? (string) kvp(self::KVP_KEY, $url) : $url;
            URL::forceRootUrl($url);
            URL::forceScheme(parse_url($url, PHP_URL_SCHEME) ?: null);
        }

        try {
            $send();
        } finally {
            if (--$this->depth === 0) {
                URL::forceRootUrl(null);
                URL::forceScheme(null);
            }
        }
    }
}
