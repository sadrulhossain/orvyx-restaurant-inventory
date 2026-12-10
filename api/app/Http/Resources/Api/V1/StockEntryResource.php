<?php

namespace App\Http\Resources\Api\V1;

use App\Models\StockEntry;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StockEntry */
class StockEntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'unit' => $this->item?->units?->stockUnit?->symbol,
            'lot_id' => $this->lot_id,
            'lot' => $this->lot?->code,
            'outlet' => $this->outlet?->name,
            'storage_area' => $this->storageArea?->name,
            'quantity' => ItemUnits::plain((string) $this->quantity),
            'unit_cost' => ItemUnits::plain((string) $this->unit_cost),
            'occurred_on' => $this->occurred_on,
            'source_type' => $this->source_type,
            'source_id' => $this->source_id,
            'transfer_id' => $this->transfer_id,
            'notes' => $this->notes,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
