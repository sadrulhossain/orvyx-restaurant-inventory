<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Transfer;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Transfer */
class TransferResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status,
            'from_area_id' => $this->from_area_id,
            'from' => $this->fromArea?->name,
            'from_outlet' => $this->fromArea?->outlet?->name,
            'to_area_id' => $this->to_area_id,
            'to' => $this->toArea?->name,
            'to_outlet' => $this->toArea?->outlet?->name,
            'sent_on' => $this->sent_on,
            'received_on' => $this->received_on,
            'notes' => $this->notes,
            'created_by' => $this->creator?->name,
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line) => [
                'id' => $line->id,
                'item_id' => $line->item_id,
                'item' => $line->item?->name,
                'unit' => $line->item?->units?->stockUnit?->symbol,
                'lot_id' => $line->lot_id ?? null,
                'quantity' => ItemUnits::plain((string) $line->quantity),
            ])->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
