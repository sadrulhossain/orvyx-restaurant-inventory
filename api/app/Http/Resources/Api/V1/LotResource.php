<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Lot;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lot */
class LotResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'item_code' => $this->item?->code,
            'unit' => $this->item?->units?->stockUnit?->symbol,
            'code' => $this->code,
            'expiry_on' => $this->expiry_on,
            'unit_cost' => ItemUnits::plain((string) $this->unit_cost),
            'supplier' => $this->supplier?->name,
            'received_on' => $this->received_on,
            'on_hand' => $this->when($this->resource->getAttribute('entries_sum_quantity') !== null, fn () => ItemUnits::plain((string) $this->resource->getAttribute('entries_sum_quantity'))),
        ];
    }
}
