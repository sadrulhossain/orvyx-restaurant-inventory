<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateParLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('par_levels.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'min_quantity' => ['sometimes', 'required', 'decimal:0,4', 'gte:0', 'max:999999999'],
            'par_quantity' => ['sometimes', 'required', 'decimal:0,4', 'gt:0', 'max:999999999'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $level = $this->route('par_level');
            $min = (float) $this->input('min_quantity', $level->min_quantity);
            $par = (float) $this->input('par_quantity', $level->par_quantity);

            if (! $validator->errors()->isNotEmpty() && $min > $par) {
                $validator->errors()->add('par_quantity', 'The par level cannot be below the reorder point.');
            }
        }];
    }
}
