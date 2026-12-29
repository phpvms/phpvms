<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Support\Branding;
use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Address;

/**
 * Sends mail under the airline's name when the sender name is only the app name
 * (MAIL_FROM_NAME="${APP_NAME}"). A name set on purpose stays.
 */
class BrandMailSender
{
    public function __construct(private readonly Branding $branding) {}

    public function handle(MessageSending $event): void
    {
        $event->message->from(...array_map(
            fn (Address $from): Address => $from->getName() === config('app.name')
                ? new Address($from->getAddress(), $this->branding->name())
                : $from,
            $event->message->getFrom()
        ));
    }
}
