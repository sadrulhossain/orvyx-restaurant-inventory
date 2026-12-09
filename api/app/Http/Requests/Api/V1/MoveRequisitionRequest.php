<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Requisition;
use App\Support\Purchasing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveRequisitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Requisition $requisition */
        $requisition = $this->route('requisition');

        return $this->user()?->can('move', [$requisition, (string) $this->input('status')]) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::in(Purchasing::MANUAL['requisition'])]];
    }
}
