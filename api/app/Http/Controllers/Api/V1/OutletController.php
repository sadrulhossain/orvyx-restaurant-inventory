<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOutletRequest;
use App\Http\Requests\Api\V1\UpdateOutletRequest;
use App\Http\Resources\Api\V1\OutletResource;
use App\Models\Outlet;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class OutletController extends Controller
{
    /** List outlets */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Outlet::class);

        return OutletResource::collection(
            ListQuery::apply(Outlet::query()->visibleTo($request->user()), $request, search: ['code', 'name'], sortable: ['code', 'name'], default: 'name')->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show an outlet */
    public function show(Outlet $outlet): OutletResource
    {
        Gate::authorize('view', $outlet);

        return new OutletResource($outlet);
    }

    /** Create an outlet */
    public function store(StoreOutletRequest $request): OutletResource
    {
        return new OutletResource(Outlet::query()->create($request->validated()));
    }

    /** Update an outlet */
    public function update(UpdateOutletRequest $request, Outlet $outlet): OutletResource
    {
        $outlet->update($request->validated());

        return new OutletResource($outlet);
    }

    /** Delete an outlet */
    public function destroy(Outlet $outlet): Response
    {
        Gate::authorize('delete', $outlet);
        abort_if($outlet->storageAreas()->exists() || $outlet->users()->exists(), 409, 'The outlet has storage areas or staff. Deactivate it instead.');
        $outlet->delete();

        return response()->noContent();
    }
}
