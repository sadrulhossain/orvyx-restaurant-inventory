<?php

namespace App\Http\Requests\Api\V1;

use App\Models\MenuItem;
use Illuminate\Validation\Rule;

final class MenuItemRules
{
    /** @return array<string, mixed> */
    public static function rules(?MenuItem $menuItem = null): array
    {
        $some = $menuItem === null ? [] : ['sometimes'];

        return [
            'code' => [...$some, 'required', 'string', 'max:40', Rule::unique('menu_items', 'code')->ignore($menuItem)],
            'name' => [...$some, 'required', 'string', 'max:160'],
            // A menu item sells portions, so its recipe is a dish, not a sub-recipe.
            'recipe_id' => [...$some, 'required', 'integer', Rule::exists('recipes', 'id')->whereNull('output_item_id')],
            'selling_price_paisa' => [...$some, 'required', 'integer', 'min:0', 'max:99999999999'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
