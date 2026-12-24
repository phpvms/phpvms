<?php

declare(strict_types=1);

namespace App\Features\Comments\Actions;

use App\Enums\UserState;
use App\Features\Comments\Models\PirepUserComment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Changes the text of a comment: only its author, only while they may still
 * post, and never one that is deleted or hidden.
 */
final class EditComment
{
    public static function editable(User $user, PirepUserComment $comment): bool
    {
        return $comment->user_id === $user->id && !$comment->trashed() && $comment->hidden_at === null;
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $user, PirepUserComment $comment, string $body): void
    {
        throw_unless(self::editable($user, $comment), AuthorizationException::class);

        if ($user->state !== UserState::ACTIVE) {
            throw ValidationException::withMessages(['body' => __('comments.inactive')]);
        }

        $body = trim($body);

        Validator::make(['body' => $body], ['body' => ['required', 'string', 'max:'.PirepUserComment::MAX_LENGTH]])->validate();

        // Saving the same text is not an edit
        if ($body !== $comment->body) {
            $comment->forceFill(['body' => $body, 'edited_at' => now()])->save();
        }
    }
}
