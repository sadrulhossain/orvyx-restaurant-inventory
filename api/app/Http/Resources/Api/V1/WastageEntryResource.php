<?php

namespace App\Http\Resources\Api\V1;

use App\Models\WastageEntry;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WastageEntry */
class WastageEntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'outlet' => $this->outlet?->name,
            'storage_area' => $this->storageArea?->name,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'unit' => $this->item?->units?->stockUnit?->symbol,
            'lot' => $this->lot?->code,
            'quantity' => ItemUnits::plain((string) $this->quantity),
            'reason' => $this->reason,
            'value_paisa' => $this->value_paisa,
            'wasted_on' => $this->wasted_on,
            'notes' => $this->notes,
            'created_by' => $this->creator?->name,
        ];
    }
}
