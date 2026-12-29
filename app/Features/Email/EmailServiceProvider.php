<?php

declare(strict_types=1);

namespace App\Features\Email;

use App\Features\Email\Composers\MailBrandingComposer;
use App\Features\Email\Listeners\MessageSendingListener;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class EmailServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer(['mail::*', 'notifications.mail.*', 'notifications::email'], MailBrandingComposer::class);
        Event::listen(MessageSending::class, MessageSendingListener::class);
    }
}
