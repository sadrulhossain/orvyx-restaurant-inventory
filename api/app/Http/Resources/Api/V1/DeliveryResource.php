<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Delivery;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Delivery */
class DeliveryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'purchase_order_id' => $this->purchase_order_id,
            'purchase_order' => $this->purchaseOrder?->number,
            'supplier' => $this->purchaseOrder?->supplier?->name,
            'received_on' => $this->received_on,
            'storage_area_id' => $this->storage_area_id,
            'received_by' => $this->receiver?->name,
            'notes' => $this->notes,
            'invoice_number' => $this->invoice?->number,
            'invoice_total_paisa' => $this->invoice?->total_paisa,
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line) => [
                'id' => $line->id,
                'po_line_id' => $line->po_line_id,
                'item' => $line->poLine->item?->name,
                'quantity_accepted' => ItemUnits::plain((string) $line->quantity_accepted),
                'quantity_rejected' => ItemUnits::plain((string) $line->quantity_rejected),
                'reject_reason' => $line->reject_reason,
                'unit_price_paisa' => $line->unit_price_paisa,
                'lot_code' => $line->lot_code,
                'expiry_on' => $line->expiry_on,
            ])->all()),
        ];
    }
}
