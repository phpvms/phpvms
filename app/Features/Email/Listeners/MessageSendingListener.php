<?php

declare(strict_types=1);

namespace App\Features\Email\Listeners;

use App\Features\Email\Actions\SetAirlineSender;
use Illuminate\Mail\Events\MessageSending;

/**
 * A mail about to leave gets the airline as its sender.
 */
final readonly class MessageSendingListener
{
    public function __construct(private SetAirlineSender $setSender) {}

    public function handle(MessageSending $event): void
    {
        $this->setSender->handle($event->message);
    }
}
