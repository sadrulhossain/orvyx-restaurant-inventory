<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Purchasing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSupplierReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('supplier_returns.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'storage_area_id' => StockRules::area(),
            'item_id' => StockRules::item(),
            'lot_id' => ['required', 'integer', Rule::exists('lots', 'id')],
            'quantity' => StockRules::quantity(),
            'reason' => ['required', 'string', 'max:255'],
            'returned_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Purchasing::today()],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => StockRules::lotsMatch($validator, [$this->all()], '')];
    }
}
