<?php

declare(strict_types=1);

namespace App\Features\Reactions;

use App\Events\AwardRemoved;
use App\Features\Reactions\Listeners\AwardRemovedListener;
use App\Features\Reactions\Listeners\PirepForceDeletingListener;
use App\Features\Reactions\Listeners\UserForceDeletingListener;
use App\Features\Reactions\Queries\ReactionSummaries;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Override;

/**
 * Registers `<livewire:reactions::reaction-bar />` and the clean-up listeners.
 * Feed entries are deleted by query, so ForgetEntries clears their reactions.
 */
class ReactionsServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(ReactionSummaries::class);
    }

    public function boot(): void
    {
        Livewire::addNamespace('reactions', classNamespace: 'App\\Features\\Reactions\\Livewire', classPath: __DIR__.'/Livewire');

        Event::listen(AwardRemoved::class, AwardRemovedListener::class);
        Pirep::forceDeleting(PirepForceDeletingListener::class);
        User::forceDeleting(UserForceDeletingListener::class);
    }
}
