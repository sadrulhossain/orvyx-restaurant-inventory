<?php

namespace App\Http\Requests\Api\V1;

use App\Models\SupplierItem;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', SupplierItem::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_code' => ['sometimes', 'nullable', 'string', 'max:60'],
            'last_price_paisa' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:99999999999'],
        ];
    }
}
