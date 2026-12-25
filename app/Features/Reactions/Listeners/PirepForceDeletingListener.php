<?php

declare(strict_types=1);

namespace App\Features\Reactions\Listeners;

use App\Features\Comments\Models\PirepUserComment;
use App\Features\Reactions\Actions\ForgetReactions;
use App\Models\Pirep;

/**
 * Runs before the delete: the PIREP's comments go by a database cascade, which
 * fires no event. A soft-deleted PIREP keeps its reactions.
 */
final readonly class PirepForceDeletingListener
{
    public function __construct(private ForgetReactions $forget) {}

    public function handle(Pirep $pirep): void
    {
        $this->forget->handle('comment', PirepUserComment::query()->withTrashed()->where('pirep_id', $pirep->id)->pluck('id'));
        $this->forget->handle('pirep', [$pirep->id]);
    }
}
