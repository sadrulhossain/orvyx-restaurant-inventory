<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

final class PurchasingRules
{
    /**
     * Lines of a requisition or PO. Items and quantities are in the item's purchase unit.
     *
     * @return array<string, mixed>
     */
    public static function lines(bool $price, bool $required = true): array
    {
        return [
            'lines' => [$required ? 'required' : 'sometimes', 'array', 'min:1', 'max:200'],
            'lines.*.item_id' => ['required', 'integer', 'distinct', Rule::exists('items', 'id')->where('active', true)],
            'lines.*.quantity' => ['required', 'decimal:0,4', 'gt:0', 'max:999999999'],
            ...($price ? ['lines.*.unit_price_paisa' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:9000000000000']] : []),
        ];
    }

    /** @return array<string, mixed> */
    public static function outlet(bool $some = false): array
    {
        return ['outlet_id' => [...($some ? ['sometimes'] : []), 'required', 'integer', Rule::exists('outlets', 'id')->where('active', true)]];
    }
}
