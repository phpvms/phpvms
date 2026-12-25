<?php

declare(strict_types=1);

namespace App\Features\Inbox;

use App\Events\AwardAwarded;
use App\Events\BidExpired;
use App\Events\BidFlightDeleted;
use App\Events\BidRemovedByAdmin;
use App\Events\PirepAccepted;
use App\Events\PirepCommentCreated;
use App\Events\PirepRejected;
use App\Events\UserStatsChanged;
use App\Features\Comments\Events\CommentPosted;
use App\Features\Comments\Events\CommentReported;
use App\Features\Inbox\Listeners\AwardAwardedListener;
use App\Features\Inbox\Listeners\BidExpiredListener;
use App\Features\Inbox\Listeners\BidFlightDeletedListener;
use App\Features\Inbox\Listeners\BidRemovedListener;
use App\Features\Inbox\Listeners\CommentPostedListener;
use App\Features\Inbox\Listeners\CommentReportedListener;
use App\Features\Inbox\Listeners\PirepAcceptedListener;
use App\Features\Inbox\Listeners\PirepCommentedListener;
use App\Features\Inbox\Listeners\PirepRejectedListener;
use App\Features\Inbox\Listeners\RankChangedListener;
use App\Features\Inbox\Listeners\ReactionAddedListener;
use App\Features\Inbox\Listeners\TourCompletedListener;
use App\Features\Inbox\Listeners\TourExpiredListener;
use App\Features\Reactions\Events\ReactionAdded;
use App\Features\Tour\Events\TourCompleted;
use App\Features\Tour\Events\TourExpired;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class InboxServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('inbox', classNamespace: 'App\\Features\\Inbox\\Livewire', classPath: __DIR__.'/Livewire');
        Event::listen(CommentPosted::class, CommentPostedListener::class);
        Event::listen(CommentReported::class, CommentReportedListener::class);
        Event::listen(PirepAccepted::class, PirepAcceptedListener::class);
        Event::listen(PirepRejected::class, PirepRejectedListener::class);
        Event::listen(PirepCommentCreated::class, PirepCommentedListener::class);
        Event::listen(BidRemovedByAdmin::class, BidRemovedListener::class);
        Event::listen(ReactionAdded::class, ReactionAddedListener::class);
        Event::listen(AwardAwarded::class, AwardAwardedListener::class);
        Event::listen(UserStatsChanged::class, RankChangedListener::class);
        Event::listen(TourCompleted::class, TourCompletedListener::class);
        Event::listen(TourExpired::class, TourExpiredListener::class);
        Event::listen(BidExpired::class, BidExpiredListener::class);
        Event::listen(BidFlightDeleted::class, BidFlightDeletedListener::class);
    }
}
