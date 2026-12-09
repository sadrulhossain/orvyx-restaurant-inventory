<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMenuItemRequest;
use App\Http\Requests\Api\V1\UpdateMenuItemRequest;
use App\Http\Resources\Api\V1\MenuItemResource;
use App\Models\MenuItem;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MenuItemController extends Controller
{
    /**
     * List menu items
     *
     * With cost per portion, food cost percent and margin, all calculated from current supplier prices. They are null while an item of the recipe has no price (`missing_items` names them).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', MenuItem::class);

        return MenuItemResource::collection(ListQuery::apply(
            MenuItem::query()->with('recipe'),
            $request,
            search: ['code', 'name'],
            sortable: ['code', 'name', 'selling_price_paisa'],
            filters: ['active' => fn (Builder $q, string $active) => $q->where('active', $active === '1')],
            default: 'name',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a menu item */
    public function show(MenuItem $menuItem): MenuItemResource
    {
        Gate::authorize('view', $menuItem);

        return new MenuItemResource($menuItem->load('recipe'));
    }

    /** Create a menu item */
    public function store(StoreMenuItemRequest $request): MenuItemResource
    {
        return new MenuItemResource(MenuItem::query()->create($request->validated())->load('recipe'));
    }

    /** Update a menu item */
    public function update(UpdateMenuItemRequest $request, MenuItem $menuItem): MenuItemResource
    {
        $menuItem->update($request->validated());

        return new MenuItemResource($menuItem->load('recipe'));
    }

    /** Delete a menu item */
    public function destroy(MenuItem $menuItem): Response
    {
        Gate::authorize('delete', $menuItem);
        $menuItem->delete();

        return response()->noContent();
    }
}
