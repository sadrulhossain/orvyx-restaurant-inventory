<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Stocktake;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Stocktake */
class StocktakeResource extends JsonResource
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
            'counted_on' => $this->counted_on,
            'notes' => $this->notes,
            'lines_count' => $this->lines_count ?? $this->lines()->count(),
            'variance_value_paisa' => $this->status === 'approved' ? (int) $this->lines()->sum('variance_value_paisa') : null,
            'created_by' => $this->creator?->name,
            'decided_by' => $this->decider?->name,
        ];
    }
}
