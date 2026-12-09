<?php

namespace App\Http\Resources\Api\V1;

use App\Models\MenuItem;
use App\Support\RecipeCosting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MenuItem */
class MenuItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $cost = RecipeCosting::for($request)->recipe($this->recipe);
        $perPortion = $cost['per_unit'] === null ? null : RecipeCosting::paisa($cost['per_unit']);

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'recipe_id' => $this->recipe_id,
            'recipe' => $this->recipe->name,
            'selling_price_paisa' => $this->selling_price_paisa,
            'active' => $this->active,
            'cost_per_portion_paisa' => $perPortion,
            'food_cost_percent' => $perPortion === null ? null : RecipeCosting::percent($perPortion, $this->selling_price_paisa),
            'margin_paisa' => $perPortion === null ? null : $this->selling_price_paisa - $perPortion,
            'cost_complete' => $cost['missing'] === [],
            'missing_items' => $cost['missing'],
        ];
    }
}
