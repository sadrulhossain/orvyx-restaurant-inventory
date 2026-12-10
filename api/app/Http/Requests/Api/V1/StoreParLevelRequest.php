<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreParLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('par_levels.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'outlet_id' => ['required', 'integer', Rule::exists('outlets', 'id')->where('active', true), fn (string $a, mixed $v, \Closure $fail) => $this->user()?->canAccessOutlet((int) $v) ? null : $fail('You cannot use another outlet.')],
            'item_id' => [...StockRules::item(), Rule::unique('par_levels', 'item_id')->where('outlet_id', $this->input('outlet_id'))],
            'min_quantity' => ['required', 'decimal:0,4', 'gte:0', 'max:999999999'],
            'par_quantity' => ['required', 'decimal:0,4', 'gt:0', 'max:999999999'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $validator->errors()->isNotEmpty() && (float) $this->input('min_quantity') > (float) $this->input('par_quantity')) {
                $validator->errors()->add('par_quantity', 'The par level cannot be below the reorder point.');
            }
        }];
    }
}
