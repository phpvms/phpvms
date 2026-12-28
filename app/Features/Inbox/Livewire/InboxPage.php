<?php

declare(strict_types=1);

namespace App\Features\Inbox\Livewire;

use App\Enums\Ability;
use App\Features\Comments\Models\PirepUserComment;
use App\Features\Comments\Notifications\CommentReported;
use App\Features\Inbox\Actions\ClearInbox;
use App\Features\Inbox\Actions\MarkAllRead;
use App\Features\Inbox\Actions\MarkRead;
use App\Features\Inbox\Inbox;
use App\Features\Inbox\Notifications\AwardEarned;
use App\Features\Inbox\Notifications\BidExpired;
use App\Features\Inbox\Notifications\BidFlightDeleted;
use App\Features\Inbox\Notifications\BidRemoved;
use App\Features\Inbox\Notifications\PirepAccepted;
use App\Features\Inbox\Notifications\PirepCommented;
use App\Features\Inbox\Notifications\PirepRejected;
use App\Features\Inbox\Notifications\RankChanged;
use App\Features\Inbox\Notifications\ReactionAdded;
use App\Features\Inbox\Notifications\TourCompleted;
use App\Features\Inbox\Notifications\TourExpired;
use App\Models\PirepComment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;
use TallStackUi\Traits\Interactions;

/**
 * The pilot's inbox. Comment text is read on every render, under the same rules
 * as the thread: deleted is gone for everyone, hidden only for staff and author.
 */
class InboxPage extends Component
{
    use Interactions;
    use WithPagination;

    public const int PER_PAGE = 20;

    public function markRead(string $id, MarkRead $markRead): void
    {
        $markRead->handle($this->pilot(), $id);

        $this->saved('inbox.marked_read');
    }

    public function markAllRead(MarkAllRead $markAllRead): void
    {
        $markAllRead->handle($this->pilot());

        $this->saved('inbox.all_marked_read');
    }

    public function askClear(): void
    {
        $this->dialog()
            ->question(__('inbox.confirm_clear'))
            ->confirm(__('inbox.clear'), 'clear')
            ->cancel()
            ->send();
    }

    public function clear(ClearInbox $clear): void
    {
        $clear->handle($this->pilot());
        $this->resetPage();

        $this->saved('inbox.cleared');
    }

    public function render(): View
    {
        $user = $this->pilot();
        $items = Inbox::query($user)->latest()->orderBy('id')->paginate(self::PER_PAGE);

        $ids = fn (string $key) => $items->getCollection()->map(fn (DatabaseNotification $item) => $item->data[$key] ?? null)->filter();

        // What the avatar and the ident need
        $actor = ['user' => fn (Relation $query) => $query->withTrashed()->with('airline')];

        $comments = PirepUserComment::query()->withTrashed()
            ->with([...$actor, 'pirep.airline'])
            ->findMany($ids('comment_id'))
            ->keyBy('id');

        $isStaff = $user->can(Ability::View->permission(PirepUserComment::SUBJECT))
            || $user->can(Ability::Edit->permission(PirepUserComment::SUBJECT));

        $comments = $comments->filter(fn (PirepUserComment $comment): bool => !$comment->trashed()
            && $comment->pirep !== null && !$comment->pirep->trashed()
            && ($comment->hidden_at === null || $isStaff || $comment->user_id === $user->id));

        $pirepComments = PirepComment::query()
            ->with([...$actor, 'pirep.airline'])
            ->findMany($ids('pirep_comment_id'))
            // Staff comments are private: an old message must not outlive the permission
            ->filter(fn (PirepComment $comment): bool => $comment->pirep !== null && !$comment->pirep->trashed()
                && $comment->pirep->commentsReadableBy($user))
            ->keyBy('id');

        $reactors = User::query()->withTrashed()->with('airline')->findMany($ids('actor_id'))->keyBy('id');

        return view('livewire.inbox.inbox-page', [
            'items' => $items,
            'lines' => $items->getCollection()->mapWithKeys(
                fn (DatabaseNotification $item): array => [$item->id => $this->line($item, $comments, $pirepComments, $reactors, $isStaff)],
            ),
        ]);
    }

    /**
     * What one row says. Comment text is read live; the rest was stored with it.
     * No actor for a decision or a removed bid, which would name the admin, nor
     * for a report, which would name the reporter.
     *
     * @param  Collection<int, PirepUserComment>                                                                             $comments      those the pilot may read
     * @param  Collection<int, PirepComment>                                                                                 $pirepComments
     * @param  Collection<int, User>                                                                                         $reactors
     * @return array{actor: ?User, type: string, ident: ?string, title: string, text: ?string, url: string, reason: ?string}
     */
    private function line(DatabaseNotification $item, Collection $comments, Collection $pirepComments, Collection $reactors, bool $isStaff): array
    {
        $data = $item->data;
        $line = [
            'actor' => null,
            'type'  => match ($item->type) {
                CommentReported::class  => 'report',
                PirepCommented::class   => 'pirep_comment',
                PirepAccepted::class    => 'pirep_accepted',
                PirepRejected::class    => 'pirep_rejected',
                BidRemoved::class       => 'bid_removed',
                AwardEarned::class      => 'award',
                RankChanged::class      => 'rank',
                TourCompleted::class    => 'tour_completed',
                TourExpired::class      => 'tour_expired',
                BidExpired::class       => 'bid_expired',
                BidFlightDeleted::class => 'bid_flight_deleted',
                ReactionAdded::class    => 'reaction',
                default                 => ($data['is_reply'] ?? false) ? 'reply' : 'comment',
            },
            'ident'  => $data['ident'] ?? null,
            'title'  => __('inbox.comment_gone'),
            'text'   => null,
            'url'    => route('frontend.inbox.open', $item->id),
            'reason' => null,
        ];

        switch ($item->type) {
            case ReactionAdded::class:
                $comment = $comments->get($data['comment_id']);

                // Comment text follows the thread's rules, like the rows below
                if ($data['reactable_type'] === 'comment' && $comment === null) {
                    return $line;
                }

                $actor = $reactors->get($data['actor_id']);
                $others = collect($data['seen'])->map(fn (string $seen): string => Str::before($seen, ':'))->unique()->count() - 1;

                return [
                    'actor' => $actor,
                    'title' => trans_choice('inbox.reacted.'.$data['reactable_type'], $others, ['name' => $actor?->name_private, 'label' => $data['ident'], 'count' => $others]),
                    'text'  => $data['reactable_type'] === 'comment' ? Str::limit($comment->body, 120) : null,
                ] + $line;

            case PirepAccepted::class:
                return ['title' => __('inbox.pirep_accepted', ['ident' => $data['ident']])] + $line;

            case PirepRejected::class:
                return ['title' => __('inbox.pirep_rejected', ['ident' => $data['ident']])] + $line;

            case BidRemoved::class:
                return ['title' => $data['tour'] !== null
                    ? __('inbox.tour_bid_removed', ['tour' => $data['tour']])
                    : __('inbox.bid_removed', ['ident' => $data['ident'], 'route' => $data['route']])] + $line;

            case AwardEarned::class:
                return ['title' => __('inbox.award_earned', ['award' => $data['award']])] + $line;

            case RankChanged::class:
                return ['title' => __('inbox.rank_changed', ['old' => $data['old'], 'new' => $data['new']])] + $line;

            case TourCompleted::class:
                return ['title' => __('inbox.tour_completed', ['tour' => $data['tour']])] + $line;

            case TourExpired::class:
                return ['title' => __('inbox.tour_expired', ['tour' => $data['tour']])] + $line;

            case BidExpired::class:
                return ['title' => __('inbox.bid_expired', ['ident' => $data['ident'], 'route' => $data['route']])] + $line;

            case BidFlightDeleted::class:
                return ['title' => __('inbox.bid_flight_deleted', ['ident' => $data['ident'], 'route' => $data['route']])] + $line;

            case PirepCommented::class:
                $comment = $pirepComments->get($data['pirep_comment_id']);

                if ($comment === null) {
                    return $line;
                }

                // The pilot is never told of their own comment, so one by the pilot is read by staff
                $key = (int) $comment->user_id === (int) $comment->pirep->user_id ? 'inbox.pilot_replied' : 'inbox.pirep_commented';

                // The whole text, not a preview
                return [
                    'actor' => $comment->user,
                    'ident' => $comment->pirep->ident,
                    'title' => __($key, ['name' => $comment->user?->name_private, 'ident' => $comment->pirep->ident]),
                    'text'  => $comment->comment,
                ] + $line;
        }

        $comment = $comments->get($data['comment_id'] ?? null);

        if ($comment === null) {
            return $line;
        }

        $reported = $line['type'] === 'report';
        $key = match ($line['type']) {
            'report' => 'inbox.reported',
            'reply'  => 'inbox.replied',
            default  => 'inbox.commented',
        };

        return [
            'actor'  => $reported ? null : $comment->user,
            'ident'  => $comment->pirep->ident,
            'title'  => __($key, ['name' => $comment->user?->name_private, 'ident' => $comment->pirep->ident]),
            'text'   => Str::limit($comment->body, 120),
            'reason' => $reported && $isStaff ? ($data['reason'] ?? null) : null,
        ] + $line;
    }

    private function saved(string $message): void
    {
        $this->dispatch('inbox-updated', unread: Inbox::unreadCount($this->pilot()));
        $this->toast()->success(__($message))->send();
    }

    private function pilot(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if($user === null, 403);

        return $user;
    }
}
