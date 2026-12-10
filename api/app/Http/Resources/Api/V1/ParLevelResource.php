<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ParLevel;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ParLevel */
class ParLevelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'outlet_id' => $this->outlet_id,
            'outlet' => $this->outlet?->name,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'unit' => $this->item?->units?->stockUnit?->symbol,
            'min_quantity' => ItemUnits::plain((string) $this->min_quantity),
            'par_quantity' => ItemUnits::plain((string) $this->par_quantity),
        ];
    }
}
