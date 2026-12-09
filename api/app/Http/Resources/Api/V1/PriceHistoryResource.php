<?php

namespace App\Http\Resources\Api\V1;

use App\Models\PriceHistory;
use App\Support\RecipeCosting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PriceHistory */
class PriceHistoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->supplier?->name,
            'price_paisa' => $this->price_paisa,
            'previous_paisa' => $this->previous_paisa,
            // Change from the previous price, two decimals; null for the first price.
            'change_percent' => $this->previous_paisa ? RecipeCosting::percent($this->price_paisa - $this->previous_paisa, $this->previous_paisa) : null,
            'recorded_on' => $this->recorded_on,
        ];
    }
}
