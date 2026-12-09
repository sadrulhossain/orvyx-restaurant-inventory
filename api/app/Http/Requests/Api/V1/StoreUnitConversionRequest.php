<?php

namespace App\Http\Requests\Api\V1;

use App\Models\UnitConversion;
use Illuminate\Foundation\Http\FormRequest;

class StoreUnitConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', UnitConversion::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from_unit_id' => ['required', 'integer', 'exists:units,id'],
            'to_unit_id' => ['required', 'integer', 'exists:units,id', 'different:from_unit_id'],
            'factor' => UnitConversionRules::FACTOR,
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [UnitConversionRules::onePerPair($this->integer('from_unit_id'), $this->integer('to_unit_id'))];
    }
}
