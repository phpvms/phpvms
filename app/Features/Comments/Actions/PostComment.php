<?php

declare(strict_types=1);

namespace App\Features\Comments\Actions;

use App\Enums\UserState;
use App\Features\Comments\Events\CommentPosted;
use App\Features\Comments\Models\PirepUserComment;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Any active pilot can comment on any PIREP, 5 comments a minute at most. A reply to
 * a reply joins the top-level thread, GitHub style.
 */
final class PostComment
{
    public const int PER_MINUTE = 5;

    /**
     * @throws ValidationException
     */
    public function handle(User $author, Pirep $pirep, string $body, ?PirepUserComment $replyTo = null): PirepUserComment
    {
        if ($replyTo instanceof PirepUserComment && $replyTo->pirep_id !== $pirep->id) {
            throw ValidationException::withMessages(['body' => 'The comment you reply to is on another PIREP.']);
        }

        $body = $this->accept($author, $body);

        $comment = PirepUserComment::query()->create([
            'pirep_id'  => $pirep->id,
            'user_id'   => $author->id,
            'parent_id' => $replyTo instanceof PirepUserComment ? ($replyTo->parent_id ?? $replyTo->id) : null,
            'body'      => $body,
        ]);

        event(new CommentPosted($comment));

        return $comment;
    }

    /**
     * The rules for any comment a pilot writes: active, not empty, not too long,
     * not too fast. A call that passes counts towards the limit.
     *
     * @return string the trimmed body
     *
     * @throws ValidationException
     */
    public function accept(User $author, string $body): string
    {
        if ($author->state !== UserState::ACTIVE) {
            throw ValidationException::withMessages(['body' => __('comments.inactive')]);
        }

        $body = trim($body);

        Validator::make(['body' => $body], ['body' => ['required', 'string', 'max:'.PirepUserComment::MAX_LENGTH]])->validate();

        $key = 'pirep-comment:'.$author->id;

        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE)) {
            throw ValidationException::withMessages(['body' => __('comments.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        RateLimiter::hit($key);

        return $body;
    }
}
