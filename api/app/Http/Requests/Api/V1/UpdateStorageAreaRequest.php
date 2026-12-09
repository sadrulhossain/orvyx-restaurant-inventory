<?php

namespace App\Http\Requests\Api\V1;

use App\Models\StorageArea;
use App\Support\CatalogRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStorageAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('storage_area')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var StorageArea $area */
        $area = $this->route('storage_area');

        // An area belongs to one outlet for good.
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120', Rule::unique('storage_areas', 'name')->where('outlet_id', $area->outlet_id)->ignore($area)],
            'type' => ['sometimes', 'required', 'string', CatalogRule::in('storage_area_type', $area->type)],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
