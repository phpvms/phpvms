<?php

declare(strict_types=1);

namespace App\Features\Reactions\Listeners;

use App\Events\AwardRemoved;
use App\Features\Reactions\Actions\ForgetReactions;

final readonly class AwardRemovedListener
{
    public function __construct(private ForgetReactions $forget) {}

    public function handle(AwardRemoved $event): void
    {
        $this->forget->handle('user_award', [$event->userAward->id]);
    }
}
