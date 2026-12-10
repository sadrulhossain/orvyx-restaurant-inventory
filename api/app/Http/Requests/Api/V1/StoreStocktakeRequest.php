<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Stocktake;
use App\Support\Purchasing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStocktakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stocktakes.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'storage_area_id' => StockRules::area(),
            'counted_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Purchasing::today()],
            'notes' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $area = $this->input('storage_area_id');

            if (is_numeric($area) && Stocktake::query()->where('storage_area_id', $area)->whereIn('status', ['counting', 'submitted'])->exists()) {
                $validator->errors()->add('storage_area_id', 'This area already has a stocktake that is not finished.');
            }
        }];
    }
}
