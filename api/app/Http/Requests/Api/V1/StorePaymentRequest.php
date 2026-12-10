<?php

namespace App\Http\Requests\Api\V1;

use App\Support\CatalogRule;
use App\Support\Purchasing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** A payment to a supplier, with optional allocations to its invoices (what is left over is an advance). */
class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payments.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'method' => ['required', 'string', CatalogRule::in('payment_method')],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Purchasing::today()],
            'reference' => ['sometimes', 'nullable', 'string', 'max:80'],
            'amount_paisa' => ['required', 'integer', 'min:1', 'max:9000000000000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            ...AllocatePaymentRequest::allocationRules(required: false),
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $total = array_sum(array_column((array) $this->input('allocations', []), 'amount_paisa'));

            if (! $validator->errors()->isNotEmpty() && $total > (int) $this->input('amount_paisa')) {
                $validator->errors()->add('allocations', 'The allocations are more than the payment.');
            }
        }];
    }
}
