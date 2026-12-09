<?php

namespace App\Http\Resources\Api\V1;

use App\Models\RecipeLine;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RecipeLine */
class RecipeLineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'recipe_id' => $this->recipe_id,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'item_code' => $this->item?->code,
            'quantity' => ItemUnits::plain((string) $this->quantity),
            'unit' => $this->item?->units?->recipeUnit?->symbol,
            'trim_loss_percent' => ItemUnits::plain((string) $this->trim_loss_percent),
        ];
    }
}
