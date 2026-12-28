<?php

declare(strict_types=1);

namespace App\Features\Pireps\Actions;

use App\Models\Pirep;

/**
 * An admin has decided on a flagged PIREP. The reason stays on record.
 */
final class ClearPirepReviewFlag
{
    public function handle(Pirep $pirep): void
    {
        // Not save(): a copy loaded before the flag already reads false, so Eloquent would skip the column
        Pirep::withTrashed()->whereKey($pirep->getKey())->update(['needs_review' => false]);
        $pirep->forceFill(['needs_review' => false])->syncOriginalAttribute('needs_review');
    }
}
