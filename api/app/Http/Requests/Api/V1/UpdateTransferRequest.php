<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('transfers.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $lines = StockRules::lines(lot: true);
        $lines['lines'] = StockRules::optional($lines['lines']);

        return [
            'from_area_id' => [...StockRules::optional(StockRules::area()), 'different:to_area_id'],
            'to_area_id' => StockRules::optional(StockRules::area()),
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            ...$lines,
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => StockRules::lotsMatch($validator, (array) $this->input('lines', []))];
    }
}
