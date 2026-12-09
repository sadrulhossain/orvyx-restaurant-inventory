<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Unit::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Unit $unit */
        $unit = $this->route('unit');
        // Name and symbol are fixed once an item is measured in the unit.
        $used = $unit->usedByItems();

        return [
            'name' => ['sometimes', 'required', 'string', 'max:60', Rule::unique('units', 'name')->ignore($unit), ...($used ? [Rule::in([$unit->name])] : [])],
            'symbol' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('units', 'symbol')->ignore($unit), ...($used ? [Rule::in([$unit->symbol])] : [])],
        ];
    }
}
