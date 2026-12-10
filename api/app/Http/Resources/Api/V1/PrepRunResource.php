<?php

namespace App\Http\Resources\Api\V1;

use App\Models\PrepRun;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PrepRun */
class PrepRunResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'recipe_id' => $this->recipe_id,
            'recipe' => $this->recipe?->name,
            'item' => $this->recipe?->outputItem?->name,
            'outlet' => $this->outlet?->name,
            'storage_area' => $this->storageArea?->name,
            'batches' => ItemUnits::plain((string) $this->batches),
            'output_quantity' => ItemUnits::plain((string) $this->output_quantity),
            'lot_id' => $this->lot_id,
            'lot' => $this->lot?->code,
            'prepared_on' => $this->prepared_on,
            'expiry_on' => $this->expiry_on,
            'notes' => $this->notes,
            'created_by' => $this->creator?->name,
        ];
    }
}
