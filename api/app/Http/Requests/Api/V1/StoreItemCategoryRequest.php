<?php

namespace App\Http\Requests\Api\V1;

use App\Models\ItemCategory;
use Illuminate\Foundation\Http\FormRequest;

class StoreItemCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ItemCategory::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'unique:item_categories,name'],
        ];
    }
}
