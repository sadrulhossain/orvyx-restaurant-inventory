<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SupplierItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SupplierItem */
class SupplierItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->supplier?->name,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'item_code' => $this->item?->code,
            'purchase_unit' => $this->item?->units?->purchaseUnit?->symbol,
            'supplier_code' => $this->supplier_code,
            'last_price_paisa' => $this->last_price_paisa,
        ];
    }
}
