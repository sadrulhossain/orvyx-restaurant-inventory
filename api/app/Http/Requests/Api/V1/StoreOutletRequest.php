<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Outlet;
use Illuminate\Foundation\Http\FormRequest;

class StoreOutletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Outlet::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'unique:outlets,code'],
            'name' => ['required', 'string', 'max:160', 'unique:outlets,name'],
            'is_central_kitchen' => ['sometimes', 'boolean'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
