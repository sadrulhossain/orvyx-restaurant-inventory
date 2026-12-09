<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Recipe;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Rules shared by creating and updating a recipe. */
final class RecipeRules
{
    /** @return array<string, mixed> */
    public static function rules(?Recipe $recipe = null): array
    {
        $some = $recipe === null ? [] : ['sometimes'];

        return [
            'name' => [...$some, 'required', 'string', 'max:160', Rule::unique('recipes', 'name')->ignore($recipe)],
            // Only a prepared item can be made by a sub-recipe, and by one recipe only.
            'output_item_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('items', 'id')->where('type', 'prepared'),
                Rule::unique('recipes', 'output_item_id')->ignore($recipe),
            ],
            'yield_quantity' => [...$some, 'required', 'decimal:0,4', 'gt:0', 'max:999999999'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /** What a change of output item must not break: loops, menu items (dishes) and recipes that use the made item. */
    public static function consistent(Recipe $recipe, ?int $output): \Closure
    {
        return function (Validator $validator) use ($recipe, $output): void {
            if ($output === $recipe->output_item_id) {
                return;
            }

            if ($output !== null && $recipe->reaches($output)) {
                $validator->errors()->add('output_item_id', 'A recipe cannot use the item it makes.');
            } elseif ($output !== null && $recipe->menuItems()->exists()) {
                $validator->errors()->add('output_item_id', 'Menu items sell this recipe, so it stays a dish.');
            } elseif ($recipe->output_item_id !== null && $recipe->outputItem->recipeLines()->exists()) {
                $validator->errors()->add('output_item_id', 'Other recipes use the item this recipe makes.');
            }
        };
    }
}
