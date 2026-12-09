<?php

namespace App\Http\Resources\Api\V1;

use App\Models\PurchaseOrder;
use App\Support\ItemUnits;
use App\Support\Purchasing;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PurchaseOrder */
class PurchaseOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $received = $this->relationLoaded('lines') ? Purchasing::receivedByLine($this->resource) : [];
        $total = BigDecimal::zero();

        $lines = $this->relationLoaded('lines') ? $this->lines->map(function ($line) use ($received, &$total) {
            $total = $total->plus(BigDecimal::of((string) $line->quantity)->multipliedBy($line->unit_price_paisa));

            return [
                'id' => $line->id,
                'item_id' => $line->item_id,
                'item' => $line->item?->name,
                'item_code' => $line->item?->code,
                'quantity' => ItemUnits::plain((string) $line->quantity),
                'received' => ItemUnits::plain($received[$line->id] ?? '0'),
                'unit' => $line->item?->units?->purchaseUnit?->symbol,
                'unit_price_paisa' => $line->unit_price_paisa,
            ];
        })->all() : null;

        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->supplier?->name,
            'outlet_id' => $this->outlet_id,
            'outlet' => $this->outlet?->name,
            'requisition_id' => $this->requisition_id,
            'ordered_on' => $this->ordered_on,
            'expected_on' => $this->expected_on,
            'notes' => $this->notes,
            'created_by' => $this->creator?->name,
            'total_paisa' => $lines === null ? null : $total->toScale(0, RoundingMode::HalfUp)->toBigInteger()->toInt(),
            'lines' => $lines ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
