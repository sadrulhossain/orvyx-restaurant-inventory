<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Purchasing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('adjustments.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'storage_area_id' => StockRules::area(),
            'item_id' => StockRules::item(),
            'lot_id' => ['sometimes', 'nullable', 'integer', Rule::exists('lots', 'id')],
            'quantity' => StockRules::quantity(signed: true),
            'reason' => ['required', 'string', 'max:255'],
            'adjusted_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Purchasing::today()],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => StockRules::lotsMatch($validator, [$this->all()], '')];
    }
}
