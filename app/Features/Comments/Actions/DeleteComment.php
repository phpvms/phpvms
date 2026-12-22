<?php

declare(strict_types=1);

namespace App\Features\Comments\Actions;

use App\Enums\Ability;
use App\Features\Comments\Models\PirepUserComment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Soft-deletes a comment: the author's own, or any with `delete:pirep-user-comment`.
 */
final class DeleteComment
{
    /**
     * @throws AuthorizationException
     */
    public function handle(User $user, PirepUserComment $comment): void
    {
        throw_unless(
            $comment->user_id === $user->id || $user->can(Ability::Delete->permission(PirepUserComment::SUBJECT)),
            AuthorizationException::class,
        );

        $comment->delete();
    }
}
