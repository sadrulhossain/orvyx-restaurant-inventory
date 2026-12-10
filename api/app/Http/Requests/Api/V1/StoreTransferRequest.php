<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('transfers.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from_area_id' => [...StockRules::area(), 'different:to_area_id'],
            'to_area_id' => [...StockRules::area()],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            ...StockRules::lines(lot: true),
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => StockRules::lotsMatch($validator, (array) $this->input('lines', []))];
    }
}
