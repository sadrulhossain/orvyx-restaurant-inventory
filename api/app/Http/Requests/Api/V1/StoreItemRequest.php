<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;

class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Item::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ItemRules::rules();
    }
}
