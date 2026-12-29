<?php

declare(strict_types=1);

namespace App\Features\Email\Actions;

use App\Support\Branding;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Sends mail under the airline's name when the sender name is only the app name
 * (MAIL_FROM_NAME="${APP_NAME}"). A name set on purpose stays.
 */
final readonly class SetAirlineSender
{
    public function __construct(private Branding $branding) {}

    public function handle(Email $message): void
    {
        $message->from(...array_map(
            fn (Address $from): Address => $from->getName() === config('app.name')
                ? new Address($from->getAddress(), $this->branding->name())
                : $from,
            $message->getFrom()
        ));
    }
}
