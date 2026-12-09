<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Recipe;
use App\Support\ItemUnits;
use App\Support\RecipeCosting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Recipe */
class RecipeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $cost = RecipeCosting::for($request)->recipe($this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'output_item_id' => $this->output_item_id,
            'output_item' => $this->outputItem?->name,
            'is_sub_recipe' => $this->isSubRecipe(),
            'yield_quantity' => ItemUnits::plain((string) $this->yield_quantity),
            'yield_unit' => $this->outputItem?->units?->recipeUnit->symbol ?? 'portion',
            'notes' => $this->notes,
            'active' => $this->active,
            // The whole yield; per portion for a dish. Null per portion while an item has no price.
            'cost_paisa' => RecipeCosting::paisa($cost['total']),
            'cost_per_portion_paisa' => $this->isSubRecipe() || $cost['per_unit'] === null ? null : RecipeCosting::paisa($cost['per_unit']),
            'cost_complete' => $cost['missing'] === [],
            'missing_items' => $cost['missing'],
        ];
    }
}
