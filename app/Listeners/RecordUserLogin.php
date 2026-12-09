<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;

/**
 * Stamps the last sign-in time (and, when the "record user IP" setting is on, the
 * address) for every way into an account: password, two-factor challenge, passkey,
 * social sign-in and the admin panel.
 */
final readonly class RecordUserLogin
{
    /**
     * The listener is built for each event, so this is the request that signed in.
     */
    public function __construct(private Request $request) {}

    public function handle(Login $event): void
    {
        if (!$event->user instanceof User) {
            return;
        }

        $event->user->lastlogin_at = now();

        if (setting('general.record_user_ip', true)) {
            $event->user->last_ip = $this->request->ip();
        }

        $event->user->save();
    }
}
