<?php

namespace App\Http\Requests\Api\V1;

use App\Models\PurchaseOrder;
use App\Support\Purchasing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MovePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var PurchaseOrder $order */
        $order = $this->route('purchase_order');

        return $this->user()?->can('move', [$order, (string) $this->input('status')]) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::in(Purchasing::MANUAL['purchase_order'])]];
    }
}
