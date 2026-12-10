<?php

namespace App\Http\Resources\Api\V1;

use App\Models\StationPin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin StationPin */
class StationPinResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => $this->user?->name,
            'email' => $this->user?->email,
            'locked' => $this->locked_until !== null && now()->lt($this->locked_until),
            'last_used_at' => $this->last_used_at === null ? null : Carbon::parse($this->last_used_at)->toIso8601String(),
        ];
    }
}
