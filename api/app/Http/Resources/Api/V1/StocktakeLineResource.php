<?php

namespace App\Http\Resources\Api\V1;

use App\Models\StocktakeLine;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StocktakeLine */
class StocktakeLineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        // Counted blind: what the system holds is shown only once the count is handed in.
        $blind = $this->stocktake?->status === 'counting';

        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'item' => $this->item?->name,
            'code' => $this->item?->code,
            'unit' => $this->item?->units?->stockUnit?->symbol,
            'counted_quantity' => $this->counted_quantity === null ? null : ItemUnits::plain((string) $this->counted_quantity),
            'system_quantity' => $blind || $this->system_quantity === null ? null : ItemUnits::plain((string) $this->system_quantity),
            'variance_quantity' => $blind || $this->variance_quantity === null ? null : ItemUnits::plain((string) $this->variance_quantity),
            'variance_value_paisa' => $this->stocktake?->status === 'approved' ? $this->variance_value_paisa : null,
        ];
    }
}
