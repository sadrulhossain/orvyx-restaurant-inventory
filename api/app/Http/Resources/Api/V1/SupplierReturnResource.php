<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SupplierReturn;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SupplierReturn */
class SupplierReturnResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'supplier' => $this->supplier?->name,
            'outlet' => $this->outlet?->name,
            'storage_area' => $this->storageArea?->name,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'unit' => $this->item?->units?->stockUnit?->symbol,
            'lot' => $this->lot?->code,
            'quantity' => ItemUnits::plain((string) $this->quantity),
            'reason' => $this->reason,
            'value_paisa' => $this->value_paisa,
            'returned_on' => $this->returned_on,
            'created_by' => $this->creator?->name,
        ];
    }
}
