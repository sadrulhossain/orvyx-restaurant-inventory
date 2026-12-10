<?php

namespace App\Http\Requests\Api\V1;

use App\Support\CatalogRule;
use App\Support\Purchasing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreWastageEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('wastage_entries.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'storage_area_id' => StockRules::area(),
            'item_id' => StockRules::item(),
            'lot_id' => ['sometimes', 'nullable', 'integer', Rule::exists('lots', 'id')],
            'quantity' => StockRules::quantity(),
            'reason' => ['required', 'string', CatalogRule::in('wastage_reason')],
            'wasted_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Purchasing::today()],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => StockRules::lotsMatch($validator, [$this->all()], '')];
    }
}
