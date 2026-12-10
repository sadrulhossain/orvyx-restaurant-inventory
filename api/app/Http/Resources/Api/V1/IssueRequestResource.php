<?php

namespace App\Http\Resources\Api\V1;

use App\Models\IssueRequest;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin IssueRequest */
class IssueRequestResource extends JsonResource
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
            'storage_area_id' => $this->storage_area_id,
            'storage_area' => $this->storageArea?->name,
            'needed_on' => $this->needed_on,
            'issued_on' => $this->issued_on,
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
