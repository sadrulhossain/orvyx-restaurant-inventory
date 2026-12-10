<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('issue_requests.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'storage_area_id' => StockRules::optional(StockRules::area()),
            'needed_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'lines' => ['sometimes', 'required', 'array', 'min:1', 'max:200'],
            'lines.*.item_id' => [...StockRules::item(), 'distinct'],
            'lines.*.quantity' => StockRules::quantity(),
        ];
    }
}
