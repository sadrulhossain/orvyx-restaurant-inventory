<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Outlet;
use App\Models\User;
use Illuminate\Validation\Rule;

/** A user limited to some outlets can give others only those, never all. */
final class AssignableOutlets
{
    /** @return array<string, mixed> */
    public static function rules(?User $actor): array
    {
        $ids = $actor === null ? [] : Outlet::query()->visibleTo($actor)->pluck('id')->all();

        return [
            'all_outlets' => ['sometimes', 'boolean', ...($actor?->hasAllOutlets() ? [] : ['declined'])],
            'outlets' => ['sometimes', 'array'],
            'outlets.*' => ['integer', Rule::in($ids)],
        ];
    }
}
