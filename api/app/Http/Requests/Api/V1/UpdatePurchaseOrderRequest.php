<?php

namespace App\Http\Requests\Api\V1;

use App\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Only a draft can be edited; `lines`, when sent, replace the old ones. */
class UpdatePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var PurchaseOrder $order */
        $order = $this->route('purchase_order');

        return $this->user()?->can('update', $order) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['sometimes', 'required', 'integer', Rule::exists('suppliers', 'id')->where('active', true)],
            ...PurchasingRules::outlet(some: true),
            'ordered_on' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'expected_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            ...PurchasingRules::lines(price: true, required: false),
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var PurchaseOrder $order */
            $order = $this->route('purchase_order');

            if ($this->has('lines')) {
                PurchaseOrderPrices::check($validator, $this->input('supplier_id', $order->supplier_id), $this->input('lines'));
            }
        }];
    }
}
