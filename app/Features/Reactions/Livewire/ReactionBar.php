<?php

declare(strict_types=1);

namespace App\Features\Reactions\Livewire;

use App\Enums\UserState;
use App\Features\Reactions\Actions\ToggleReaction;
use App\Features\Reactions\Queries\ReactionSummaries;
use App\Features\Reactions\Reaction;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The reaction chips under one thing, and the button that adds one.
 */
class ReactionBar extends Component
{
    /** Keys one poll may preload; a page holds far fewer bars. */
    private const int MAX_POLLED = 200;

    #[Locked]
    public string $type;

    #[Locked]
    public string $target;

    public function mount(string $type, int|string $target): void
    {
        $this->type = $type;
        $this->target = (string) $target;
    }

    public function toggle(string $reaction, ToggleReaction $toggle, ReactionSummaries $summaries): void
    {
        $user = $this->viewer();
        abort_if(!$user instanceof User, 403);

        $toggle->handle($user, $this->type, $this->target, $reaction);

        $summaries->forget($this->type, $this->target, $user);
    }

    /**
     * One event for every bar on the page, so they share one request. The first
     * bar to get it loads the counts for all of them.
     *
     * @param array<mixed> $keys "type:id" of each bar
     */
    #[On('reactions-poll')]
    public function poll(array $keys, ReactionSummaries $summaries): void
    {
        $byType = [];

        foreach (array_slice(array_filter($keys, is_string(...)), 0, self::MAX_POLLED) as $key) {
            [$type, $id] = explode(':', $key, 2) + [1 => ''];
            $byType[$type][] = $id;
        }

        foreach ($byType as $type => $ids) {
            $summaries->preload($type, $ids, $this->viewer());
        }
    }

    public function render(ReactionSummaries $summaries): View
    {
        $user = $this->viewer();
        $summary = $summaries->get($this->type, $this->target, $user);
        $canReact = $summary !== null && $user?->state === UserState::ACTIVE;

        $chips = [];
        // Another airline's logo is read-only, unless the pilot already used it
        $addable = $canReact ? Reaction::keysFor($user) : [];

        foreach ($summary ?? [] as $chip) {
            if ($face = $summaries->face($chip['key'])) {
                $chips[] = $chip + $face + ['open' => $canReact && ($chip['mine'] || in_array($chip['key'], $addable, true))];
            }
        }

        return view('livewire.reactions.reaction-bar', [
            'chips'    => $chips,
            'canReact' => $canReact,
        ]);
    }

    private function viewer(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
