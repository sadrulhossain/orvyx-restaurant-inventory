<?php

namespace App\Http\Resources\Api\V1;

use App\Models\CatalogEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CatalogEntry */
class CatalogEntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'catalog' => $this->catalog,
            'key' => $this->key,
            'label' => $this->label,
            'active' => $this->active,
        ];
    }
}
