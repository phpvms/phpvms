<?php

declare(strict_types=1);

namespace App\Features\Comments\Actions;

use App\Enums\Ability;
use App\Features\Comments\Models\PirepUserComment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Hides a comment from everyone but staff and its author, or shows it again.
 * Needs `edit:pirep-user-comment`.
 */
final class HideComment
{
    /**
     * @throws AuthorizationException
     */
    public function handle(User $staff, PirepUserComment $comment, bool $hidden = true): void
    {
        throw_unless($staff->can(Ability::Edit->permission(PirepUserComment::SUBJECT)), AuthorizationException::class);

        $comment->forceFill([
            'hidden_at' => $hidden ? now() : null,
            'hidden_by' => $hidden ? $staff->id : null,
        ])->save();
    }
}
