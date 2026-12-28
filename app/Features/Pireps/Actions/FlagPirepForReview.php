<?php

declare(strict_types=1);

namespace App\Features\Pireps\Actions;

use App\Enums\PirepState;
use App\Models\Pirep;
use App\Services\PirepService;
use Illuminate\Support\Facades\DB;

/**
 * Flag a PIREP so that an admin decides on it. For addons: call it from a synchronous
 * PirepFiled listener to stop the automatic acceptance.
 */
final readonly class FlagPirepForReview
{
    public function __construct(
        private PirepService $pireps,
    ) {}

    /**
     * False, and nothing changes, when the PIREP already is accepted or rejected, so a
     * redelivered event cannot undo that decision.
     */
    public function handle(Pirep $pirep, string $reason): bool
    {
        return DB::transaction(function () use ($pirep, $reason): bool {
            if (in_array($this->pireps->lockState($pirep), [PirepState::ACCEPTED, PirepState::REJECTED], true)) {
                return false;
            }

            $flag = ['needs_review' => true, 'review_reason' => $reason];

            // Not save(): it would also write whatever else the caller's copy changed
            Pirep::withTrashed()->whereKey($pirep->getKey())->update($flag);
            $pirep->forceFill($flag)->syncOriginalAttributes(array_keys($flag));

            return true;
        });
    }
}
