<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSupplierItemRequest;
use App\Http\Requests\Api\V1\UpdateSupplierItemRequest;
use App\Http\Resources\Api\V1\SupplierItemResource;
use App\Models\SupplierItem;
use App\Support\ListQuery;
use App\Support\SupplierItemList;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SupplierItemController extends Controller
{
    /** List supplier items */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', SupplierItem::class);

        return SupplierItemResource::collection(
            SupplierItemList::query($request)->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a supplier item */
    public function show(SupplierItem $supplierItem): SupplierItemResource
    {
        Gate::authorize('view', $supplierItem);

        return new SupplierItemResource($supplierItem->load(SupplierItemList::WITH));
    }

    /** Create a supplier item */
    public function store(StoreSupplierItemRequest $request): SupplierItemResource
    {
        return new SupplierItemResource(SupplierItem::query()->create($request->validated())->load(SupplierItemList::WITH));
    }

    /** Update a supplier item */
    public function update(UpdateSupplierItemRequest $request, SupplierItem $supplierItem): SupplierItemResource
    {
        $supplierItem->update($request->validated());

        return new SupplierItemResource($supplierItem->load(SupplierItemList::WITH));
    }

    /** Delete a supplier item */
    public function destroy(SupplierItem $supplierItem): Response
    {
        Gate::authorize('delete', $supplierItem);
        $supplierItem->delete();

        return response()->noContent();
    }
}
