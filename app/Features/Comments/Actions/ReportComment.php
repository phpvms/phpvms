<?php

declare(strict_types=1);

namespace App\Features\Comments\Actions;

use App\Features\Comments\Events\CommentReported;
use App\Features\Comments\Models\PirepUserComment;
use App\Features\Comments\Models\PirepUserCommentReport;
use App\Models\User;

/** Reports a comment, once per pilot. */
final class ReportComment
{
    public function handle(User $reporter, PirepUserComment $comment, ?string $reason = null): PirepUserCommentReport
    {
        $report = PirepUserCommentReport::query()->createOrFirst(
            ['comment_id' => $comment->id, 'user_id' => $reporter->id],
            ['reason' => $reason === null ? null : mb_substr(trim($reason), 0, 500)],
        );

        if ($report->wasRecentlyCreated) {
            event(new CommentReported($report));
        }

        return $report;
    }
}
