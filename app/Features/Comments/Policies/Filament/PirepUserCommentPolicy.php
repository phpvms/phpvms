<?php

declare(strict_types=1);

namespace App\Features\Comments\Policies\Filament;

use App\Policies\BasePolicy;

class PirepUserCommentPolicy extends BasePolicy
{
    protected string $subject = 'pirep-user-comment';
}
