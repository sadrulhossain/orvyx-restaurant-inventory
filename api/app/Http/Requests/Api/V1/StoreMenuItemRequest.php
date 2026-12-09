<?php

namespace App\Http\Requests\Api\V1;

use App\Models\MenuItem;
use Illuminate\Foundation\Http\FormRequest;

class StoreMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', MenuItem::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return MenuItemRules::rules();
    }
}
