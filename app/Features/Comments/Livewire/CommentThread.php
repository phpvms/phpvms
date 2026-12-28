<?php

declare(strict_types=1);

namespace App\Features\Comments\Livewire;

use App\Enums\Ability;
use App\Features\Comments\Actions\DeleteComment;
use App\Features\Comments\Actions\EditComment;
use App\Features\Comments\Actions\HideComment;
use App\Features\Comments\Actions\PostComment;
use App\Features\Comments\Actions\ReportComment;
use App\Features\Comments\Models\PirepUserComment;
use App\Models\Pirep;
use App\Models\User;
use App\Settings\ActivityFeedSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use TallStackUi\Traits\Interactions;

/**
 * The comment thread on a PIREP: pilots post, reply, edit and report; authors
 * and staff delete; staff hide. Guests read only, and only while the setting is on.
 */
class CommentThread extends Component
{
    use Interactions;

    #[Locked]
    public string $pirepId;

    /** Who flew the PIREP, for the "Author" badge. */
    #[Locked]
    public int $pilotId;

    /** Drawn under a tab, which names it */
    #[Locked]
    public bool $tabbed = false;

    public string $body = '';

    public string $reply = '';

    public string $editBody = '';

    /** @var array<int, string> Unsent replies, by the comment they answer */
    public array $drafts = [];

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $replyingTo = null;

    public function mount(Pirep $pirep): void
    {
        $this->pirepId = $pirep->id;
        $this->pilotId = (int) $pirep->user_id;
    }

    public function post(PostComment $post): void
    {
        $this->resetValidation();

        $post->handle($this->pilot(), Pirep::query()->findOrFail($this->pirepId), $this->body);

        $this->reset('body');
    }

    public function replyTo(int $id): void
    {
        $this->keepDraft();
        $this->replyingTo = $id;
        $this->reply = $this->drafts[$id] ?? '';
        $this->resetValidation();
    }

    public function cancelReply(): void
    {
        $this->keepDraft();
        $this->reset('reply', 'replyingTo');
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $comment = $this->find($id);
        abort_unless(EditComment::editable($this->pilot(), $comment), 403);

        $this->editingId = $id;
        $this->editBody = $comment->body;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset('editBody', 'editingId');
        $this->resetValidation();
    }

    public function saveEdit(EditComment $edit): void
    {
        $this->resetValidation();

        try {
            $edit->handle($this->pilot(), $this->find((int) $this->editingId), $this->editBody);
        } catch (ValidationException $validationException) {
            throw ValidationException::withMessages(['editBody' => $validationException->errors()['body']]);
        }

        $this->reset('editBody', 'editingId');
    }

    public function linkCopied(): void
    {
        $this->toast()->success(__('comments.link_copied'))->send();
    }

    public function postReply(PostComment $post): void
    {
        $this->resetValidation();

        $pilot = $this->pilot();
        // A thread outlives its top comment, so a deleted or hidden one still takes replies
        $thread = $this->threadHeads($this->comments()->withTrashed())->findOrFail((int) $this->replyingTo);

        try {
            $post->handle($pilot, Pirep::query()->findOrFail($this->pirepId), $this->reply, $thread);
        } catch (ValidationException $validationException) {
            // The action names its field `body`, which is the main composer here
            throw ValidationException::withMessages(['reply' => $validationException->errors()['body']]);
        }

        unset($this->drafts[$thread->id]);
        $this->reset('reply', 'replyingTo');
    }

    /** Asks first; the dialog calls the method named by `$action`. */
    public function ask(string $action, int $id): void
    {
        abort_unless(in_array($action, ['report', 'delete', 'hide', 'unhide'], true), 404);

        $this->dialog()
            ->question(__('comments.confirm.'.$action))
            ->confirm(__('comments.'.$action), $action, $id)
            ->cancel()
            ->send();
    }

    public function report(int $id, ReportComment $report): void
    {
        $pilot = $this->pilot();
        $comment = $this->find($id);
        abort_if($comment->user_id === $pilot->id, 403);

        $report->handle($pilot, $comment);

        $this->toast()->success(__('comments.reported'))->send();
    }

    public function delete(int $id, DeleteComment $delete): void
    {
        $delete->handle($this->pilot(), $this->find($id));
    }

    public function hide(int $id, HideComment $hide): void
    {
        $hide->handle($this->pilot(), $this->find($id));
    }

    public function unhide(int $id, HideComment $hide): void
    {
        $hide->handle($this->pilot(), $this->find($id), false);
    }

    public function render(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        $guestsCanRead = app(ActivityFeedSettings::class)->guests_can_read_comments;
        $canRead = $user !== null || $guestsCanRead;

        return view('livewire.comments.comment-thread', [
            'guestsCanRead' => $guestsCanRead,
            'user'          => $user,
            'canRead'       => $canRead,
            'threads'       => $canRead
                // A gone top comment stays only while it heads replies; the view draws its placeholder
                ? $this->comments()->withTrashed()->with(['user' => fn (Relation $query) => $query->withTrashed()->with('airline')])
                    ->where(fn (Builder $query) => $query->where(fn (Builder $query): Builder => $this->threadHeads($query))
                        ->orWhere(fn (Builder $query): Builder => $this->onlyVisible($query->whereNotNull('parent_id')->whereNull('deleted_at'))))
                    ->oldest()->orderBy('id')->get()->groupBy(fn (PirepUserComment $comment): int => $comment->parent_id ?? 0)
                : collect(),
            'isStaff'     => $this->isStaff(),
            'canModerate' => (bool) $user?->can(Ability::Edit->permission(PirepUserComment::SUBJECT)),
            'canDelete'   => (bool) $user?->can(Ability::Delete->permission(PirepUserComment::SUBJECT)),
        ]);
    }

    private function keepDraft(): void
    {
        if ($this->replyingTo !== null) {
            $this->drafts[$this->replyingTo] = $this->reply;
        }
    }

    private function pilot(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if($user === null, 403);

        return $user;
    }

    private function find(int $id): PirepUserComment
    {
        return $this->visible()->findOrFail($id);
    }

    /** @return Builder<PirepUserComment> */
    private function comments(): Builder
    {
        return PirepUserComment::query()->where('pirep_id', $this->pirepId);
    }

    /**
     * This PIREP's comments the viewer may see and act on.
     *
     * @return Builder<PirepUserComment>
     */
    private function visible(): Builder
    {
        return $this->onlyVisible($this->comments());
    }

    /**
     * Top comments worth showing: ones the viewer may see, and gone ones with replies the viewer may see.
     *
     * @param  Builder<PirepUserComment> $query
     * @return Builder<PirepUserComment>
     */
    private function threadHeads(Builder $query): Builder
    {
        return $query->whereNull('parent_id')->where(fn (Builder $query) => $query
            ->where(fn (Builder $query): Builder => $this->onlyVisible($query->whereNull('deleted_at')))
            ->orWhereHas('replies', fn (Builder $query): Builder => $this->onlyVisible($query)));
    }

    /**
     * A hidden comment is only for its author and staff.
     *
     * @param  Builder<PirepUserComment> $query
     * @return Builder<PirepUserComment>
     */
    private function onlyVisible(Builder $query): Builder
    {
        return $query->when(!$this->isStaff(), fn (Builder $query) => $query->where(
            fn (Builder $query) => $query->whereNull('hidden_at')->orWhere('user_id', Auth::id())
        ));
    }

    private function isStaff(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->can(Ability::View->permission(PirepUserComment::SUBJECT))
            || $user?->can(Ability::Edit->permission(PirepUserComment::SUBJECT));
    }
}
