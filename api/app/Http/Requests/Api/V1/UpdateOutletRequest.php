<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOutletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('outlet')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('outlets', 'code')->ignore($this->route('outlet'))],
            'name' => ['sometimes', 'required', 'string', 'max:160', Rule::unique('outlets', 'name')->ignore($this->route('outlet'))],
            'is_central_kitchen' => ['sometimes', 'boolean'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
