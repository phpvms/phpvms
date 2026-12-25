<?php

declare(strict_types=1);

namespace App\Http\Requests\Acars;

use App\Enums\Ability;
use Override;

/** The owner or PIREP staff may recalculate */
class PirepFinancesRequest extends OwnPirepRequest
{
    #[Override]
    public function authorize(): bool
    {
        return parent::authorize() || $this->user()->can(Ability::Edit->permission('pirep'));
    }
}
