<?php

declare(strict_types=1);

namespace App\Http\Requests\Acars;

use App\Contracts\FormRequest;
use App\Models\Pirep;
use Override;

class ReadCommentsRequest extends FormRequest
{
    #[Override]
    public function authorize(): bool
    {
        return Pirep::findOrFail($this->route('pirep_id'), ['id', 'user_id'])->commentsReadableBy($this->user());
    }
}
