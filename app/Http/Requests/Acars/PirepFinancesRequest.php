<?php

declare(strict_types=1);

namespace App\Http\Requests\Acars;

use App\Enums\Ability;
use App\Models\PirepArchive;
use Override;

/** PIREP staff may recalculate; the owner once the PIREP has its own prices */
class PirepFinancesRequest extends OwnPirepRequest
{
    #[Override]
    public function authorize(): bool
    {
        return (parent::authorize() && PirepArchive::whereKey($this->route('pirep_id'))->whereNotNull('finances')->exists())
            || $this->user()->can(Ability::Edit->permission('pirep'));
    }
}
