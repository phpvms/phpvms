<?php

declare(strict_types=1);

namespace App\Http\Requests\RouteForge;

use App\Support\FareOverride;
use Closure;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Override;

/**
 * JSON body validation for /admin/route-forge/api/commit.
 *
 * Layers the commit-only fields onto the shared batch envelope:
 *
 *   - bundle.fare_multiplier: percent-string ("+10%", "-5%", "20%") stamped
 *     as a percentage into flight_fare for each inherited subfleet fare. Empty / null
 *     means pure subfleet inheritance (no flight_fare rows created). Regex
 *     matches Decision 9.
 *   - on_conflict: reserved for the v1 "skip vs abort" path; the current
 *     RouteForgeService implementation always inserts and lint (L5) handles
 *     DB collisions as warnings. Kept in the wire shape for forward
 *     compatibility — defaults to 'abort' downstream.
 */
final class CommitRequest extends BaseRouteForgeBatchRequest
{
    #[Override]
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'bundle.fare_multiplier' => [
                'nullable',
                'string',
                'bail',
                'regex:/^[+-]?\d+(\.\d+)?%$/',
                // "-150%" looks right but would make the price negative.
                function (string $attribute, mixed $value, Closure $fail): void {
                    try {
                        FareOverride::parse($value);
                    } catch (InvalidArgumentException) {
                        $fail('filament.routeforge.validation.fare_multiplier_format')->translate();
                    }
                },
            ],
            'on_conflict' => ['sometimes', 'string', Rule::in(['skip', 'abort'])],
        ]);
    }

    /**
     * Layer commit-only messages on top of the shared batch messages so
     * the SPA's lint and commit error renderers stay aligned.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'bundle.fare_multiplier.regex' => __('filament.routeforge.validation.fare_multiplier_format'),
            'on_conflict.in'               => __('filament.routeforge.validation.on_conflict_invalid'),
        ]);
    }
}
