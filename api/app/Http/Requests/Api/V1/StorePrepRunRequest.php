<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Purchasing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePrepRunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('prep_runs.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'recipe_id' => ['required', 'integer', Rule::exists('recipes', 'id')->where('active', true)->whereNotNull('output_item_id')],
            'storage_area_id' => StockRules::area(),
            'batches' => StockRules::quantity(),
            'prepared_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Purchasing::today()],
            'expiry_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:prepared_on'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
