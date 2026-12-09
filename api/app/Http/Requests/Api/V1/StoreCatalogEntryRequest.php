<?php

namespace App\Http\Requests\Api\V1;

use App\Models\CatalogEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCatalogEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CatalogEntry::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'catalog' => ['required', 'string', Rule::in(array_keys(CatalogEntry::CATALOGS))],
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/', Rule::unique('catalog_entries', 'key')->where('catalog', $this->input('catalog'))],
            'label' => ['required', 'string', 'max:120'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
