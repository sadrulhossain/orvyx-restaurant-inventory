<?php

namespace App\Http\Resources\Api\V1;

use App\Models\CatalogEntry;
use App\Models\Item;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Item */
class ItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'item_category_id' => $this->item_category_id,
            'category' => $this->category?->name,
            'type' => $this->type,
            'type_label' => CatalogEntry::labelFor('item_type', $this->type),
            'active' => $this->active,
            'purchase_unit_id' => $this->units?->purchase_unit_id,
            'purchase_unit' => $this->units?->purchaseUnit?->symbol,
            'stock_unit_id' => $this->units?->stock_unit_id,
            'stock_unit' => $this->units?->stockUnit?->symbol,
            'recipe_unit_id' => $this->units?->recipe_unit_id,
            'recipe_unit' => $this->units?->recipeUnit?->symbol,
            'stock_per_purchase' => $this->units === null ? null : ItemUnits::plain((string) $this->units->stock_per_purchase),
            'recipe_per_stock' => $this->units === null ? null : ItemUnits::plain((string) $this->units->recipe_per_stock),
        ];
    }
}
