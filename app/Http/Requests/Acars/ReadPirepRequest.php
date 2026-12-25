<?php

declare(strict_types=1);

namespace App\Http\Requests\Acars;

use App\Contracts\FormRequest;
use App\Models\Pirep;
use Override;

class ReadPirepRequest extends FormRequest
{
    #[Override]
    public function authorize(): bool
    {
        $id = $this->route('pirep_id') ?? $this->route('id');

        return Pirep::findOrFail($id, ['id', 'user_id'])->readableBy($this->user());
    }
}
