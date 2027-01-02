<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Contracts\FormRequest;
use Closure;
use Override;

/**
 * Validates query string for the Flight list/search endpoints:
 *   - /api/flights, /api/flights/search   (Api/FlightController::index/search)
 *   - /flights                            (Frontend/FlightController::index/search)
 *
 * Backward compatible with the legacy Prettus searchCriteria filters and
 * RequestCriteria's ?orderBy=&sortedBy= pair. Field/value/relation filtering
 * lives in FlightSearchQuery; this request only validates and shapes input.
 *
 * Filter fields:
 *   flight_id        Exact match on flights.id
 *   airline_id       Filter by airline
 *   flight_number    Exact match on the integer column (was 'like' under
 *                    Prettus, but every caller used exact matching against the
 *                    searchCriteria branch). Postgres rejects a non-numeric
 *                    value outright, so it is validated as an integer.
 *   callsign         Exact match
 *   flight_type      PIREP flight_type code; '0' is treated as no filter
 *   route_code       Exact match
 *   dpt_airport_id   Airport id or ICAO
 *   dep_icao         Departure ICAO, uppercased before match. Resolved the
 *                    same way as dpt_airport_id; used when dpt_airport_id is
 *                    absent
 *   arr_airport_id   Airport id or ICAO
 *   arr_icao         Arrival ICAO, uppercased before match
 *   dgt              distance >= dgt (kilometres / miles per setting)
 *   dlt              distance <= dlt
 *   tgt              flight_time >= tgt (minutes)
 *   tlt              flight_time <= tlt
 *   subfleet_id      Accepts the subfleet or some of its aircraft. This and
 *                    the next two follow the list that applies, the flight's
 *                    or else its bundle's; flights without one never match
 *   type_rating_id   Accepts a subfleet of the type rating, as above
 *   icao_type        Accepts an aircraft of the ICAO type
 *
 * Pagination + sort:
 *   search    Free-text or `field:value[;field:value...]` (max 255 chars)
 *   orderBy   One of ORDERABLE_FIELDS
 *   sortedBy  asc | desc
 *   page      Pagination page number (min 1)
 *   limit     Page size (min 1)
 */
class SearchFlightsRequest extends FormRequest
{
    public const array ORDERABLE_FIELDS = [
        'id',
        'airline_id',
        'flight_number',
        'callsign',
        'route_code',
        'route_leg',
        'dpt_airport_id',
        'dpt_time',
        'arr_airport_id',
        'arr_time',
        'distance',
        'flight_time',
        'flight_type',
        'created_at',
        'updated_at',
    ];

    public const array SORT_DIRECTIONS = ['asc', 'desc'];

    /**
     * Alias kyslik/column-sortable's ?sort=&direction= params (emitted by
     *
     * @sortablelink in blade) onto our canonical ?orderBy=&sortedBy= params
     * before validation runs. Either pair works; explicit orderBy wins.
     */
    #[Override]
    protected function prepareForValidation(): void
    {
        $merge = [];
        if (!$this->filled('orderBy') && $this->filled('sort')) {
            $merge['orderBy'] = $this->input('sort');
        }

        if (!$this->filled('sortedBy') && $this->filled('direction')) {
            $merge['sortedBy'] = $this->input('direction');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    #[Override]
    public function rules(): array
    {
        return [
            'search'         => ['sometimes', 'string', 'max:255'],
            'flight_id'      => ['sometimes', 'string'],
            'airline_id'     => ['sometimes', 'integer'],
            'flight_number'  => ['sometimes', 'integer'],
            'callsign'       => ['sometimes', 'string', 'max:32'],
            'flight_type'    => ['sometimes', 'string', 'max:8'],
            'route_code'     => ['sometimes', 'string', 'max:8'],
            'dpt_airport_id' => ['sometimes', 'string', 'max:16'],
            'dep_icao'       => ['sometimes', 'string', 'max:8'],
            'arr_airport_id' => ['sometimes', 'string', 'max:16'],
            'arr_icao'       => ['sometimes', 'string', 'max:8'],
            'dgt'            => ['sometimes', 'integer', 'min:0'],
            'dlt'            => ['sometimes', 'integer', 'min:0'],
            'tgt'            => ['sometimes', 'integer', 'min:0'],
            'tlt'            => ['sometimes', 'integer', 'min:0'],
            'subfleet_id'    => ['sometimes', 'integer'],
            'type_rating_id' => ['sometimes', 'integer'],
            'icao_type'      => ['sometimes', 'string', 'max:8'],
            'orderBy'        => [
                'sometimes',
                'string',
                'max:255',
                fn (string $attribute, mixed $value, Closure $fail) => $this->validateDelimitedValues($attribute, $value, $fail, self::ORDERABLE_FIELDS),
            ],
            'sortedBy' => [
                'sometimes',
                'string',
                'max:255',
                fn (string $attribute, mixed $value, Closure $fail) => $this->validateDelimitedValues($attribute, $value, $fail, self::SORT_DIRECTIONS, lowercase: true),
            ],
            'page'  => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'search.max'            => __('flights.search_errors.search_max'),
            'flight_number.integer' => __('flights.search_errors.flight_number_integer'),
            'callsign.max'          => __('flights.search_errors.callsign_max'),
            'flight_type.max'       => __('flights.search_errors.flight_type_max'),
            'route_code.max'        => __('flights.search_errors.route_code_max'),
            'dpt_airport_id.max'    => __('flights.search_errors.dpt_airport_id_max'),
            'dep_icao.max'          => __('flights.search_errors.dep_icao_max'),
            'arr_airport_id.max'    => __('flights.search_errors.arr_airport_id_max'),
            'arr_icao.max'          => __('flights.search_errors.arr_icao_max'),
            'icao_type.max'         => __('flights.search_errors.icao_type_max'),
            'dgt.min'               => __('flights.search_errors.dgt_min'),
            'dlt.min'               => __('flights.search_errors.dlt_min'),
            'tgt.min'               => __('flights.search_errors.tgt_min'),
            'tlt.min'               => __('flights.search_errors.tlt_min'),
            'orderBy.max'           => __('flights.search_errors.order_by_max'),
            'sortedBy.max'          => __('flights.search_errors.sorted_by_max'),
            'page.min'              => __('flights.search_errors.page_min'),
            'limit.min'             => __('flights.search_errors.limit_min'),
        ];
    }

    private function validateDelimitedValues(
        string $attribute,
        mixed $value,
        Closure $fail,
        array $allowed,
        bool $lowercase = false,
    ): void {
        foreach ($this->splitDelimitedValues((string) $value) as $part) {
            $candidate = $lowercase ? strtolower($part) : $part;

            if (!in_array($candidate, $allowed, true)) {
                $fail(__('flights.search_errors.invalid_field', ['field' => $attribute]));

                return;
            }
        }
    }

    /**
     * @return list<string>
     */
    private function splitDelimitedValues(string $value): array
    {
        return array_map(
            trim(...),
            explode(';', $value)
        );
    }
}
