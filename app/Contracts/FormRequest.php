<?php

namespace App\Contracts;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Override;

class FormRequest extends \Illuminate\Foundation\Http\FormRequest
{
    /** The array whose `$rowKey.*.` rules run row by row, see withValidator() */
    protected ?string $rowKey = null;

    /**
     * Authorized by default
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    /**
     * Call from prepareForValidation(): Laravel expands every `key.*` rule before a
     * `max` on the array can fail, which takes minutes for a huge batch
     */
    protected function limitBatch(string $key, int $max): void
    {
        $value = $this->input($key);
        if (is_array($value) && count($value) > $max) {
            throw ValidationException::withMessages([$key => 'No more than '.$max.' '.$key.' per request']);
        }
    }

    /**
     * Released ACARS clients repeat a refused report for ever, so move an impossible
     * number to the nearest limit. Call from prepareForValidation().
     */
    protected function clampNumbers(): void
    {
        $limits = [
            'distance'            => 50000,
            'planned_distance'    => 50000,
            'flight_time'         => 10080,
            'planned_flight_time' => 10080,
            'block_time'          => 10080,
            'fuel_used'           => 999_999, // the columns are decimal(8,2)
            'block_fuel'          => 999_999,
        ];

        foreach ($limits as $key => $max) {
            $value = $this->input($key);
            // A negative fuel_used is fuel taken on after blocks off: keep it for staff to see
            $min = $key === 'fuel_used' ? -$max : 0;
            if (is_numeric($value) && ($value < $min || $value > $max)) {
                $limit = $value < $min ? $min : $max;
                Log::info('Changed '.$key.' from '.$value.' to '.$limit, ['pirep_id' => $this->route('pirep_id')]);
                $this->merge([$key => $limit]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    #[Override] // @pest-ignore-type
    protected function validationRules()
    {
        $rules = parent::validationRules();

        return $this->rowKey === null ? $rules : array_diff_key($rules, $this->rowRules($rules));
    }

    /**
     * `key.*` rules take minutes for a large batch: Laravel flattens the whole input for
     * each `sometimes`. Check each row with the rules of the fields it has, and run the
     * `key.*` form only on a row that fails, for the same error keys and messages.
     */
    public function withValidator(Validator $validator): void
    {
        if ($this->rowKey === null) {
            return;
        }

        $validator->after(function (Validator $validator): void {
            $key = $this->rowKey;
            $rows = $this->input($key);
            if (!is_array($rows)) {
                return;
            }

            $rules = $this->rowRules($this->container->call($this->rules(...)));
            $plain = [];
            foreach ($rules as $attribute => $rule) {
                $rule = is_string($rule) ? explode('|', $rule) : $rule;
                $plain[Str::after($attribute, $key.'.*.')] = array_values(array_filter($rule, fn (mixed $r): bool => $r !== 'sometimes'));
            }
            $required = array_filter($plain, fn (array $rule): bool => in_array('required', $rule, true));
            $check = ValidatorFactory::make([], []);

            foreach ($rows as $index => $row) {
                if (is_array($row) && $check->setData($row)->setRules($required + array_intersect_key($plain, $row))->passes()) {
                    continue;
                }

                $errors = ValidatorFactory::make([$key => [$index => $row]], $rules)->errors();
                foreach ($errors->messages() as $attribute => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($attribute, $message);
                    }
                }
            }
        });
    }

    /**
     * @param  array<string, mixed>              $rules
     * @return array<string, string|list<mixed>>
     */
    private function rowRules(array $rules): array
    {
        return array_filter($rules, fn (string $attribute): bool => str_starts_with($attribute, $this->rowKey.'.*.'), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Set a given column as being unique
     *
     * @param string $table
     */
    public function unique($table): array // @pest-ignore-type
    {
        return [
            Rule::unique($table)->ignore($this->id, 'id'),
        ];
    }
}
