<?php

declare(strict_types=1);

namespace App\Features\Comments\Events;

use App\Contracts\Event;
use App\Features\Comments\Models\PirepUserComment;

class CommentPosted extends Event
{
    public function __construct(public PirepUserComment $comment) {}
}
