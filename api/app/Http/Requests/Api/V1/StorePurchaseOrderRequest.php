<?php

namespace App\Http\Requests\Api\V1;

use App\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PurchaseOrder::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->where('active', true)],
            ...PurchasingRules::outlet(),
            'ordered_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'expected_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:ordered_on'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            ...PurchasingRules::lines(price: true),
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => PurchaseOrderPrices::check($validator, $this->input('supplier_id'), $this->input('lines'))];
    }
}
