<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Requisition;
use Illuminate\Foundation\Http\FormRequest;

/** Only a draft can be edited; `lines`, when sent, replace the old ones. */
class UpdateRequisitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Requisition $requisition */
        $requisition = $this->route('requisition');

        return $this->user()?->can('update', $requisition) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...PurchasingRules::outlet(some: true),
            'needed_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            ...PurchasingRules::lines(price: false, required: false),
        ];
    }
}
