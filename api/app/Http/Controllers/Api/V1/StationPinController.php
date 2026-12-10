<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StationPinResource;
use App\Models\StationPin;
use App\Models\User;
use App\Support\ListQuery;
use App\Support\StationPins;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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

    /** List staff PINs (the PIN itself is never shown) */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = StationPin::query()->with('user')->join('users', 'users.id', '=', 'station_pins.user_id')->select('station_pins.*');

        return StationPinResource::collection(ListQuery::apply(
            $query,
            $request,
            search: ['users.name', 'users.email'],
            sortable: ['last_used_at'],
            default: 'id',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Give a person a PIN (4 to 6 digits) */
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('suspended_at'), Rule::unique('station_pins', 'user_id')],
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/'],
        ]);
        StationPins::set(User::query()->findOrFail($input['user_id']), $input['pin']);

        return (new StationPinResource(StationPin::query()->where('user_id', $input['user_id'])->with('user')->firstOrFail()))->response()->setStatusCode(201);
    }

    /** Change a PIN; this also unlocks it */
    public function update(Request $request, StationPin $stationPin): StationPinResource
    {
        $input = $request->validate(['pin' => ['required', 'string', 'regex:/^\d{4,6}$/']]);
        StationPins::set($stationPin->user, $input['pin']);

        return new StationPinResource($stationPin->refresh()->load('user'));
    }

    /** Remove a PIN */
    public function destroy(StationPin $stationPin): JsonResponse
    {
        $stationPin->delete();

        return response()->json(null, 204);
    }
}
