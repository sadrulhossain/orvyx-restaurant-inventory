<?php

namespace App\Http\Requests\Api\V1;

use App\Models\SupplierItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SupplierItem::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'item_id' => ['required', 'integer', 'exists:items,id', Rule::unique('supplier_items', 'item_id')->where('supplier_id', $this->integer('supplier_id'))],
            'supplier_code' => ['nullable', 'string', 'max:60'],
            'last_price_paisa' => ['nullable', 'integer', 'min:0', 'max:99999999999'],
        ];
    }
}
