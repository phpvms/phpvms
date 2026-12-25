<?php

declare(strict_types=1);

namespace App\Features\Inbox;

use App\Events\BidRemovedByAdmin;
use App\Events\PirepAccepted;
use App\Events\PirepCommentCreated;
use App\Events\PirepRejected;
use App\Features\Comments\Events\CommentPosted;
use App\Features\Comments\Events\CommentReported;
use App\Features\Inbox\Listeners\BidRemovedListener;
use App\Features\Inbox\Listeners\CommentPostedListener;
use App\Features\Inbox\Listeners\CommentReportedListener;
use App\Features\Inbox\Listeners\PirepAcceptedListener;
use App\Features\Inbox\Listeners\PirepCommentedListener;
use App\Features\Inbox\Listeners\PirepRejectedListener;
use App\Features\Inbox\Listeners\ReactionAddedListener;
use App\Features\Reactions\Events\ReactionAdded;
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
    }
}
