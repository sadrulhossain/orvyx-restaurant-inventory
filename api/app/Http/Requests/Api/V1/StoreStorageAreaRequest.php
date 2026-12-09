<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Outlet;
use App\Models\StorageArea;
use App\Support\CatalogRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStorageAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', StorageArea::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'outlet_id' => ['required', 'integer', Rule::in(Outlet::query()->visibleTo($this->user())->pluck('id')->all())],
            'name' => ['required', 'string', 'max:120', Rule::unique('storage_areas', 'name')->where('outlet_id', $this->integer('outlet_id'))],
            'type' => ['required', 'string', CatalogRule::in('storage_area_type')],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
