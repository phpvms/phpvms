<?php

declare(strict_types=1);

namespace App\Cron\Monthly;

use App\Contracts\Listener;
use App\Events\CronMonthly;
use App\Models\Airline;
use App\Notifications\Messages\Broadcast\MonthlyFinances;
use App\Notifications\Notifiables\StaffBroadcast;
use App\Queries\FinanceReportQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Post last month's income and expenses of each airline to the staff channel
 */
class SendFinanceReport extends Listener
{
    public function handle(CronMonthly $event): void
    {
        if (!setting('notifications.discord_monthly_finances', false)) {
            return;
        }

        $month = CarbonImmutable::now('UTC')->subMonthNoOverflow();

        $rows = [];
        // An airline deleted since still has its books for that month.
        foreach (Airline::withTrashed()->orderBy('icao')->get() as $airline) {
            $totals = new FinanceReportQuery($month->startOfMonth(), $month->endOfMonth(), [$airline->id])->totals();

            foreach ($totals as $currency => $total) {
                $rows[] = [
                    'airline'  => $airline->name,
                    'currency' => $currency,
                    'credits'  => $total['credits'],
                    'debits'   => $total['debits'],
                    'net'      => $total['net'],
                ];
            }
        }

        if ($rows === []) {
            return;
        }

        Log::info('Monthly: Sending the finance report for '.$month->format('Y-m'));
        Notification::send([app(StaffBroadcast::class)], new MonthlyFinances($month->format('Y-m'), $rows));
    }
}
