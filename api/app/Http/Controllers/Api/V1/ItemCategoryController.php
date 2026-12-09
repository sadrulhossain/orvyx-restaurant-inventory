<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreItemCategoryRequest;
use App\Http\Requests\Api\V1\UpdateItemCategoryRequest;
use App\Http\Resources\Api\V1\ItemCategoryResource;
use App\Models\ItemCategory;
use App\Support\ItemCategoryList;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ItemCategoryController extends Controller
{
    /** List item categories */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ItemCategory::class);

        return ItemCategoryResource::collection(
            ItemCategoryList::query($request)->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show an item category */
    public function show(ItemCategory $itemCategory): ItemCategoryResource
    {
        Gate::authorize('view', $itemCategory);

        return new ItemCategoryResource($itemCategory);
    }

    /** Create an item category */
    public function store(StoreItemCategoryRequest $request): ItemCategoryResource
    {
        return new ItemCategoryResource(ItemCategory::query()->create($request->validated()));
    }

    /** Update an item category */
    public function update(UpdateItemCategoryRequest $request, ItemCategory $itemCategory): ItemCategoryResource
    {
        $itemCategory->update($request->validated());

        return new ItemCategoryResource($itemCategory);
    }

    /** Delete an item category */
    public function destroy(ItemCategory $itemCategory): Response
    {
        Gate::authorize('delete', $itemCategory);
        abort_if($itemCategory->items()->exists(), 409, 'The category has items.');
        $itemCategory->delete();

        return response()->noContent();
    }
}
