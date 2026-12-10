<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\StationPin;
use App\Models\User;
use App\Support\StationPins;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StationPinController extends Controller
{
    /** Staff who have a PIN, for the "who is typing" picker at a station */
    public function staff(): JsonResponse
    {
        $staff = User::query()->whereNull('suspended_at')->whereIn('id', StationPin::query()->select('user_id'))->orderBy('name')->get(['id', 'name']);

        return response()->json(['data' => $staff]);
    }

    /**
     * Identify who is typing
     *
     * Returns a token, valid ten minutes, to send as `X-Staff-Token` on later requests so `created_by` names this person.
     * It does not sign anyone in and grants nothing. Five wrong PINs lock the PIN for fifteen minutes (423).
     */
    public function identify(Request $request): JsonResponse
    {
        $input = $request->validate(['user_id' => ['required', 'integer', Rule::exists('users', 'id')], 'pin' => ['required', 'string', 'max:20']]);
        $staff = User::query()->findOrFail($input['user_id']);

        return response()->json(['data' => ['token' => StationPins::identify($staff, $input['pin']), 'staff' => ['id' => $staff->id, 'name' => $staff->name], 'expires_in' => 600]]);
    }

    /** Set or change a person's PIN (4 to 6 digits) */
    public function update(Request $request, User $user): JsonResponse
    {
        $input = $request->validate(['pin' => ['required', 'string', 'regex:/^\d{4,6}$/']]);
        StationPins::set($user, $input['pin']);

        return response()->json(null, 204);
    }

    /** Remove a person's PIN */
    public function destroy(User $user): JsonResponse
    {
        StationPin::query()->where('user_id', $user->id)->get()->each->delete();

        return response()->json(null, 204);
    }
}
