<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreParLevelRequest;
use App\Http\Requests\Api\V1\UpdateParLevelRequest;
use App\Http\Resources\Api\V1\ParLevelResource;
use App\Models\ParLevel;
use App\Support\ListQuery;
use App\Support\Stock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ParLevelController extends Controller
{
    private const WITH = ['outlet', 'item.units.stockUnit'];

    /** List par levels */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = ParLevel::query()->with(self::WITH);
        Stock::reachable($query, $request->user());

        return ParLevelResource::collection(ListQuery::apply(
            $query,
            $request,
            sortable: ['min_quantity', 'par_quantity'],
            filters: ['outlet_id' => fn (Builder $q, string $id) => $q->where('outlet_id', (int) $id)],
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Set the reorder point (`min_quantity`) and par level (`par_quantity`) of an item at an outlet, in the item's stock unit */
    public function store(StoreParLevelRequest $request): ParLevelResource
    {
        return new ParLevelResource(ParLevel::query()->create($request->validated())->load(self::WITH));
    }

    /** Update a par level */
    public function update(UpdateParLevelRequest $request, ParLevel $parLevel): ParLevelResource
    {
        abort_unless($request->user()->canAccessOutlet($parLevel->outlet_id), 403);
        $parLevel->update($request->validated());

        return new ParLevelResource($parLevel->load(self::WITH));
    }

    /** Delete a par level */
    public function destroy(Request $request, ParLevel $parLevel): Response
    {
        abort_unless($request->user()->canAccessOutlet($parLevel->outlet_id), 403);
        $parLevel->delete();

        return response()->noContent();
    }
}
