<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Adjustment;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Adjustment */
class AdjustmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status,
            'outlet' => $this->outlet?->name,
            'storage_area' => $this->storageArea?->name,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'unit' => $this->item?->units?->stockUnit?->symbol,
            'lot' => $this->lot?->code,
            'quantity' => ItemUnits::plain((string) $this->quantity),
            'reason' => $this->reason,
            'adjusted_on' => $this->adjusted_on,
            'created_by' => $this->creator?->name,
            'decided_by' => $this->decider?->name,
        ];
    }
}
