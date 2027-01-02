<?php

namespace App\Cron\Hourly;

use App\Contracts\Listener;
use App\Enums\PirepPhase;
use App\Enums\PirepState;
use App\Events\CronHourly;
use App\Events\PirepCancelled;
use App\Models\Pirep;
use App\Services\PirepService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * Remove expired live flights
 */
class RemoveExpiredLiveFlights extends Listener
{
    /**
     * Remove expired live flights that haven't had an update in the live time
     *
     *
     * @throws Exception
     */
    public function handle(CronHourly $event): void
    {
        if (setting('pireps.tombstone_time') === 0) {
            return;
        }

        $date = Carbon::now('UTC')->subHours(setting('pireps.tombstone_time'));
        $pireps = Pirep::where('updated_at', '<', $date)
            ->where('state', PirepState::IN_PROGRESS)
            ->where('status', '<>', PirepPhase::PAUSED)
            ->get();

        foreach ($pireps as $pirep) {
            app(PirepService::class)->releaseSimBrief($pirep);
            event(new PirepCancelled($pirep));
            Log::info('Cron: Deleting Expired Live PIREP id='.$pirep->id.', state='.$pirep->state->getLabel());
            $pirep->delete();
        }
    }
}
