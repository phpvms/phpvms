<?php

declare(strict_types=1);

namespace App\Features\Comments\Livewire;

use App\Features\Comments\Actions\PostComment;
use App\Models\Pirep;
use App\Models\PirepComment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The private conversation on a PIREP between its pilot and staff: every
 * `pirep_comments` row, flat and oldest first.
 */
class StaffThread extends Component
{
    #[Locked]
    public string $pirepId;

    public string $body = '';

    public function mount(Pirep $pirep): void
    {
        $this->pirepId = $pirep->id;
    }

    public function post(PostComment $rules): void
    {
        $this->resetValidation();
        $pirep = $this->pirep();

        /** @var User $author */
        $author = Auth::user();

        PirepComment::create([
            'pirep_id' => $pirep->id,
            'user_id'  => $author->id,
            'comment'  => $rules->accept($author, $this->body),
        ]);

        $this->reset('body');
    }

    public function render(): View
    {
        $pirep = $this->pirep();

        return view('livewire.comments.staff-thread', [
            'pilotId'  => (int) $pirep->user_id,
            'comments' => PirepComment::query()
                ->where('pirep_id', $pirep->id)
                // No foreign key: an author without PIREPs is deleted outright and leaves the row behind
                ->with(['user' => fn (BelongsTo $query) => $query->withTrashed()->withDefault(['name' => 'Deleted User', 'email' => ''])->with('airline')])
                ->oldest()
                ->orderBy('id')
                ->get(),
        ]);
    }

    /** Checked on every call, not only when the page renders */
    private function pirep(): Pirep
    {
        $pirep = Pirep::query()->findOrFail($this->pirepId);
        abort_unless($pirep->commentsReadableBy(Auth::user()), 403);

        return $pirep;
    }
}
