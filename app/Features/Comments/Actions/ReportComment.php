<?php

declare(strict_types=1);

namespace App\Features\Comments\Actions;

use App\Enums\Ability;
use App\Features\Comments\Models\PirepUserComment;
use App\Features\Comments\Models\PirepUserCommentReport;
use App\Features\Comments\Notifications\CommentReported;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/**
 * Reports a comment, once per pilot. A new report notifies every moderator
 * (`edit:pirep-user-comment`, or super-admin) except the reporter.
 */
final class ReportComment
{
    public function handle(User $reporter, PirepUserComment $comment, ?string $reason = null): PirepUserCommentReport
    {
        $report = PirepUserCommentReport::query()->createOrFirst(
            ['comment_id' => $comment->id, 'user_id' => $reporter->id],
            ['reason' => $reason === null ? null : mb_substr(trim($reason), 0, 500)],
        );

        if ($report->wasRecentlyCreated) {
            Notification::send($this->moderators()->whereKeyNot($reporter->id)->get(), new CommentReported($report));
        }

        return $report;
    }

    /**
     * Queried through the role and permission tables rather than spatie's
     * `permission()` scope, which throws while the permission is not synced yet.
     *
     * @return Builder<User>
     */
    private function moderators(): Builder
    {
        $permission = Ability::Edit->permission(PirepUserComment::SUBJECT);
        $named = fn (Builder $query): Builder => $query->where('name', $permission);

        return User::query()->where(fn (Builder $query): Builder => $query
            ->whereHas('roles', fn (Builder $role): Builder => $role->where('name', Role::superAdminName()))
            ->orWhereHas('roles.permissions', $named)
            ->orWhereHas('permissions', $named));
    }
}
