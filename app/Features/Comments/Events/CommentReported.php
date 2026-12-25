<?php

declare(strict_types=1);

namespace App\Features\Comments\Events;

use App\Contracts\Event;
use App\Features\Comments\Models\PirepUserCommentReport;

/** A new report only: the same pilot reporting again fires nothing. */
class CommentReported extends Event
{
    public function __construct(public PirepUserCommentReport $report) {}
}
