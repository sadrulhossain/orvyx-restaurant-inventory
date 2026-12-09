<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Requisition;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Requisition */
class RequisitionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status,
            'outlet_id' => $this->outlet_id,
            'outlet' => $this->outlet?->name,
            'needed_on' => $this->needed_on,
            'notes' => $this->notes,
            'created_by' => $this->creator?->name,
            'purchase_order_id' => $this->whenLoaded('purchaseOrder', fn () => $this->purchaseOrder?->id),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line) => [
                'id' => $line->id,
                'item_id' => $line->item_id,
                'item' => $line->item?->name,
                'item_code' => $line->item?->code,
                'quantity' => ItemUnits::plain((string) $line->quantity),
                'unit' => $line->item?->units?->purchaseUnit?->symbol,
            ])->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
