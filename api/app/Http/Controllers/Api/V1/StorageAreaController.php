<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreStorageAreaRequest;
use App\Http\Requests\Api\V1\UpdateStorageAreaRequest;
use App\Http\Resources\Api\V1\StorageAreaResource;
use App\Models\Outlet;
use App\Models\StorageArea;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StorageAreaController extends Controller
{
    /** List storage areas */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', StorageArea::class);

        return StorageAreaResource::collection(
            ListQuery::apply(
                StorageArea::query()->with('outlet')->whereIn('outlet_id', Outlet::query()->visibleTo($request->user())->select('id')),
                $request,
                search: ['name'],
                sortable: ['name'],
                filters: ['outlet_id' => fn (Builder $q, string $id) => $q->where('outlet_id', (int) $id)],
                default: 'name',
            )->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a storage area */
    public function show(StorageArea $storageArea): StorageAreaResource
    {
        Gate::authorize('view', $storageArea);

        return new StorageAreaResource($storageArea->load('outlet'));
    }

    /** Create a storage area */
    public function store(StoreStorageAreaRequest $request): StorageAreaResource
    {
        return new StorageAreaResource(StorageArea::query()->create($request->validated())->load('outlet'));
    }

    /** Update a storage area */
    public function update(UpdateStorageAreaRequest $request, StorageArea $storageArea): StorageAreaResource
    {
        $storageArea->update($request->validated());

        return new StorageAreaResource($storageArea->load('outlet'));
    }

    /** Delete a storage area */
    public function destroy(StorageArea $storageArea): Response
    {
        Gate::authorize('delete', $storageArea);
        $storageArea->delete();

        return response()->noContent();
    }
}
