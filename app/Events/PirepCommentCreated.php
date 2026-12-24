<?php

declare(strict_types=1);

namespace App\Events;

use App\Contracts\Event;
use App\Models\PirepComment;

class PirepCommentCreated extends Event
{
    public function __construct(public PirepComment $comment) {}
}
