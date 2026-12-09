<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Outlet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Outlet */
class OutletResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'is_central_kitchen' => $this->is_central_kitchen,
            'address' => $this->address,
            'phone' => $this->phone,
            'active' => $this->active,
        ];
    }
}
