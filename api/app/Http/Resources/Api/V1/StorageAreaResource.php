<?php

namespace App\Http\Resources\Api\V1;

use App\Models\CatalogEntry;
use App\Models\StorageArea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StorageArea */
class StorageAreaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'outlet_id' => $this->outlet_id,
            'outlet' => $this->outlet?->name,
            'name' => $this->name,
            'type' => $this->type,
            'type_label' => CatalogEntry::labelFor('storage_area_type', $this->type),
            'active' => $this->active,
        ];
    }
}
