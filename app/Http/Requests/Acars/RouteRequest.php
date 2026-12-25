<?php

declare(strict_types=1);

namespace App\Http\Requests\Acars;

use App\Contracts\FormRequest;
use App\Models\Pirep;
use Illuminate\Support\Facades\Auth;
use Override;

class RouteRequest extends FormRequest
{
    #[Override]
    public function authorize(): bool
    {
        $pirep = Pirep::findOrFail($this->route('pirep_id'), ['user_id']);

        return $pirep->user_id === Auth::id();
    }

    #[Override]
    protected function prepareForValidation(): void
    {
        $this->limitBatch('route', 5000);
    }

    #[Override]
    public function rules(): array
    {
        return [
            'route'            => 'required|array',
            'route.*.name'     => 'required',
            'route.*.order'    => 'required|int',
            'route.*.nav_type' => 'sometimes|int',
            'route.*.lat'      => 'required|numeric',
            'route.*.lon'      => 'required|numeric',
        ];
    }
}
