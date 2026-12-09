<?php

namespace App\Http\Requests\Api\V1;

use App\Models\UnitConversion;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUnitConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', UnitConversion::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from_unit_id' => ['sometimes', 'required', 'integer', 'exists:units,id'],
            'to_unit_id' => ['sometimes', 'required', 'integer', 'exists:units,id', 'different:from_unit_id'],
            'factor' => ['sometimes', ...UnitConversionRules::FACTOR],
        ];
    }

    protected function prepareForValidation(): void
    {
        $current = $this->conversion();
        $this->merge([
            'from_unit_id' => $this->input('from_unit_id', $current->from_unit_id),
            'to_unit_id' => $this->input('to_unit_id', $current->to_unit_id),
        ]);
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [UnitConversionRules::onePerPair($this->integer('from_unit_id'), $this->integer('to_unit_id'), $this->conversion())];
    }

    private function conversion(): UnitConversion
    {
        /** @var UnitConversion */
        return $this->route('unit_conversion');
    }
}
