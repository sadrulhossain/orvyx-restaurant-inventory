<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreItemRequest;
use App\Http\Requests\Api\V1\UpdateItemRequest;
use App\Http\Resources\Api\V1\ItemResource;
use App\Models\Item;
use App\Support\ItemList;
use App\Support\ItemUnits;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ItemController extends Controller
{
    /** List items */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Item::class);

        return ItemResource::collection(ItemList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show an item */
    public function show(Item $item): ItemResource
    {
        Gate::authorize('view', $item);

        return new ItemResource($item->load(ItemList::WITH));
    }

    /**
     * Create an item
     *
     * A factor may be left out when a unit conversion between the two units exists.
     */
    public function store(StoreItemRequest $request): ItemResource
    {
        $item = DB::transaction(function () use ($request): Item {
            $item = Item::query()->create($request->safe()->except(ItemUnits::FIELDS));
            ItemUnits::save($item, $request->safe()->only(ItemUnits::FIELDS));

            return $item;
        });

        return new ItemResource($item->load(ItemList::WITH));
    }

    /**
     * Update an item
     *
     * Units and factors are refused once other records use the item.
     */
    public function update(UpdateItemRequest $request, Item $item): ItemResource
    {
        DB::transaction(function () use ($request, $item): void {
            $item->update($request->safe()->except(ItemUnits::FIELDS));
            ItemUnits::save($item, $request->safe()->only(ItemUnits::FIELDS));
        });

        return new ItemResource($item->load(ItemList::WITH));
    }

    /** Delete an item */
    public function destroy(Item $item): Response
    {
        Gate::authorize('delete', $item);
        abort_if($item->supplierItems()->exists(), 409, 'Suppliers list this item. Deactivate it instead.');
        $item->delete();

        return response()->noContent();
    }
}
