<?php

declare(strict_types=1);

namespace App\Features\Comments\Notifications;

use App\Features\Comments\Models\PirepUserCommentReport;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Tells a moderator a comment was reported. Database only, for the inbox.
 */
class CommentReported extends Notification
{
    public function __construct(private readonly PirepUserCommentReport $report) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $comment = $this->report->comment;

        return [
            'report_id'   => $this->report->id,
            'comment_id'  => $this->report->comment_id,
            'pirep_id'    => $comment?->pirep_id,
            'reporter_id' => $this->report->user_id,
            'reason'      => $this->report->reason,
            // The comment may be deleted later; the excerpt keeps the inbox item readable.
            'excerpt' => Str::limit((string) $comment?->body, 120),
        ];
    }
}
