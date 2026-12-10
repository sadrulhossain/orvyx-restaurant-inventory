<?php

namespace App\Support;

use App\Models\StationPin;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Set and check station PINs: hashed, five wrong tries lock the PIN for fifteen minutes, every try is audited. */
final class StationPins
{
    public const MAX_ATTEMPTS = 5;

    public const LOCK_MINUTES = 15;

    public static function set(User $user, string $pin): void
    {
        StationPin::query()->updateOrCreate(['user_id' => $user->id], ['pin_hash' => Hash::make($pin), 'failed_attempts' => 0, 'locked_until' => null]);
    }

    /** @return string a staff token valid for ten minutes */
    public static function identify(User $user, string $pin): string
    {
        $record = StationPin::query()->where('user_id', $user->id)->first();

        if ($record === null || $user->isSuspended()) {
            throw ValidationException::withMessages(['pin' => ['That PIN is not right.']]);
        }

        if ($record->locked_until !== null && now()->lt($record->locked_until)) {
            Audit::record('pin_refused', $record);
            abort(423, 'This PIN is locked. Try again later or ask a manager.');
        }

        if (! Hash::check($pin, $record->pin_hash)) {
            $failed = $record->failed_attempts + 1;
            $locked = $failed >= self::MAX_ATTEMPTS;
            $record->forceFill(['failed_attempts' => $locked ? 0 : $failed, 'locked_until' => $locked ? now()->addMinutes(self::LOCK_MINUTES) : null])->saveQuietly();
            Audit::record($locked ? 'pin_locked' : 'pin_failed', $record);

            throw ValidationException::withMessages(['pin' => ['That PIN is not right.']]);
        }

        $record->forceFill(['failed_attempts' => 0, 'locked_until' => null, 'last_used_at' => now()])->saveQuietly();
        Audit::record('pin_identified', $record);

        return Attribution::issue($user);
    }
}
