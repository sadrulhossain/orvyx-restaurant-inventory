<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Settle invoices from what is left of a payment (an advance). */
class AllocatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payments.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return self::allocationRules(required: true);
    }

    /** @return array<string, mixed> */
    public static function allocationRules(bool $required): array
    {
        return [
            'allocations' => [$required ? 'required' : 'sometimes', 'array', 'min:1', 'max:100'],
            'allocations.*.invoice_id' => ['required', 'integer', 'distinct', Rule::exists('invoices', 'id')],
            'allocations.*.amount_paisa' => ['required', 'integer', 'min:1', 'max:9000000000000'],
        ];
    }
}
