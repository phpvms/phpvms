<?php

declare(strict_types=1);

namespace App\Features\Inbox\Listeners;

use App\Enums\Ability;
use App\Features\Comments\Events\CommentReported;
use App\Features\Comments\Models\PirepUserComment;
use App\Features\Comments\Notifications\CommentReported as Notice;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Notifies every moderator (`edit:pirep-user-comment`, or super-admin) except
 * the reporter.
 */
final class CommentReportedListener
{
    public function handle(CommentReported $event): void
    {
        $report = $event->report;

        // After commit: a failed insert must not poison the caller's transaction
        DB::afterCommit(fn () => rescue(fn () => Notification::send(
            $this->moderators()->whereKeyNot($report->user_id)->get(),
            new Notice($report),
        )));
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
