<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUnitRequest;
use App\Http\Requests\Api\V1\UpdateUnitRequest;
use App\Http\Resources\Api\V1\UnitResource;
use App\Models\Unit;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UnitController extends Controller
{
    /** List units */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Unit::class);

        return UnitResource::collection(
            ListQuery::apply(Unit::query(), $request, search: ['name', 'symbol'], sortable: ['name', 'symbol'], default: 'name')->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a unit */
    public function show(Unit $unit): UnitResource
    {
        Gate::authorize('view', $unit);

        return new UnitResource($unit);
    }

    /** Create a unit */
    public function store(StoreUnitRequest $request): UnitResource
    {
        return new UnitResource(Unit::query()->create($request->validated()));
    }

    /** Update a unit */
    public function update(UpdateUnitRequest $request, Unit $unit): UnitResource
    {
        $unit->update($request->validated());

        return new UnitResource($unit);
    }

    /** Delete a unit */
    public function destroy(Unit $unit): Response
    {
        Gate::authorize('delete', $unit);
        abort_if($unit->usedByItems() || $unit->usedByConversions(), 409, 'The unit is in use.');
        $unit->delete();

        return response()->noContent();
    }
}
