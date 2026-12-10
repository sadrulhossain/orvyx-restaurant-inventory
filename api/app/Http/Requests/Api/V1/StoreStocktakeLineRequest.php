<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/** Count an item that the area did not list (a new line) or change a count. */
class StoreStocktakeLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stocktakes.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $count = ['required', 'decimal:0,4', 'between:0,999999999'];

        return $this->route('line') === null
            ? ['item_id' => StockRules::item(), 'counted_quantity' => $count]
            : ['counted_quantity' => $count];
    }
}
