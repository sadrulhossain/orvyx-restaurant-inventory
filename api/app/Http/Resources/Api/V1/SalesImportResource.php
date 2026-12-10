<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SalesImport;
use App\Support\ItemUnits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SalesImport */
class SalesImportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'outlet' => $this->outlet?->name,
            'sales_on' => $this->sales_on,
            'lines_count' => $this->lines_count ?? $this->lines()->count(),
            'created_by' => $this->creator?->name,
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($l) => [
                'menu_item' => $l->menuItem?->name,
                'code' => $l->menuItem?->code,
                'quantity' => ItemUnits::plain((string) $l->quantity),
            ])->all()),
        ];
    }
}
