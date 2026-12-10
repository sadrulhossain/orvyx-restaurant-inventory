<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Who typed an entry at a shared station. A request from a station user may carry `X-Staff-Token` (from POST station/identify);
 * `created_by` and `decided_by` then name that person. The station user still signs in and holds the permissions.
 */
final class Attribution
{
    public static function staff(): ?User
    {
        $token = request()->header('X-Staff-Token');

        if (! is_string($token) || $token === '' || ! auth('api')->user()?->can('station_pins.identify')) {
            return null;
        }

        $id = Cache::get(self::key($token));

        $staff = $id === null ? null : User::query()->find($id);

        return $staff === null || $staff->isSuspended() ? null : $staff;
    }

    public static function issue(User $staff): string
    {
        $token = bin2hex(random_bytes(20));
        Cache::put(self::key($token), $staff->id, now()->addMinutes(10));

        return $token;
    }

    private static function key(string $token): string
    {
        return 'staff-token:'.hash('sha256', $token);
    }
}
