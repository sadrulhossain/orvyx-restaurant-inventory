<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Item;
use App\Rules\ItemFactor;
use App\Support\CatalogRule;
use App\Support\ItemUnits;
use Illuminate\Validation\Rule;

/** Rules shared by creating and updating an item. On update, missing unit inputs are filled before validation. */
final class ItemRules
{
    /** @return array<string, mixed> */
    public static function rules(?Item $item = null): array
    {
        $some = $item === null ? [] : ['sometimes'];
        $unit = ['required', 'integer', 'exists:units,id'];
        $factors = [];

        foreach (ItemUnits::PAIRS as $field => [$from, $to]) {
            $factors[$field] = ['nullable', 'decimal:0,6', 'gt:0', 'max:999999999', new ItemFactor($from, $to)];
        }

        return [
            'code' => [...$some, 'required', 'string', 'max:40', Rule::unique('items', 'code')->ignore($item)],
            'name' => [...$some, 'required', 'string', 'max:160'],
            'item_category_id' => ['nullable', 'integer', 'exists:item_categories,id'],
            'type' => [...$some, 'required', 'string', CatalogRule::in('item_type', $item?->type)],
            'active' => ['sometimes', 'boolean'],
            'purchase_unit_id' => $unit,
            'stock_unit_id' => $unit,
            'recipe_unit_id' => $unit,
            ...$factors,
        ];
    }
}
