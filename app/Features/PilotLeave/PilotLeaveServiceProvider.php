<?php

declare(strict_types=1);

namespace App\Features\PilotLeave;

use App\Events\UserStateChanged;
use App\Features\PilotLeave\Listeners\UserStateChangedListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class PilotLeaveServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(UserStateChanged::class, UserStateChangedListener::class);
    }
}
