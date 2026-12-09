<?php

namespace App\Http\Requests\Api\V1;

use App\Models\CatalogEntry;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCatalogEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', CatalogEntry::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label' => ['sometimes', 'required', 'string', 'max:120'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
