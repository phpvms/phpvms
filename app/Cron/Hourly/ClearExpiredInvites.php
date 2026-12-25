<?php

namespace App\Cron\Hourly;

use App\Contracts\Listener;
use App\Events\CronHourly;
use App\Models\Invite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

/**
 * Clear any expired invites
 */
class ClearExpiredInvites extends Listener
{
    public function handle(CronHourly $event): void
    {
        Log::info('Hourly: Removing expired invites');
        Invite::query()
            ->where('expires_at', '<', now())
            ->orWhere(fn (Builder $used) => $used->where('usage_limit', '>', 0)->whereColumn('usage_count', '>=', 'usage_limit'))
            ->lazyById()
            ->each(fn (Invite $invite) => $invite->delete());
    }
}
