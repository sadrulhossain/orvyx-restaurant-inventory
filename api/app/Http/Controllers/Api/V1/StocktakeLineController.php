<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreStocktakeLineRequest;
use App\Http\Resources\Api\V1\StocktakeLineResource;
use App\Models\Stocktake;
use App\Models\StocktakeLine;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StocktakeLineController extends Controller
{
    /** List the lines of a stocktake (system quantities are hidden while it is being counted) */
    public function index(Request $request, Stocktake $stocktake): AnonymousResourceCollection
    {
        $this->reach($request, $stocktake);

        return StocktakeLineResource::collection(ListQuery::apply(
            StocktakeLine::query()->where('stocktake_id', $stocktake->id)->with(['item.units.stockUnit', 'stocktake']),
            $request,
            search: [],
            sortable: ['id'],
            default: 'id',
        )->paginate(ListQuery::perPage($request, 100))->withQueryString());
    }

    /** Count an item the area did not list (changes its count when it is already a line) */
    public function store(StoreStocktakeLineRequest $request, Stocktake $stocktake): StocktakeLineResource
    {
        $this->open($request, $stocktake);
        $line = $stocktake->lines()->firstOrNew(['item_id' => $request->validated('item_id')]);
        $line->counted_quantity = $request->validated('counted_quantity');
        $line->save();

        return new StocktakeLineResource($line->load(['item.units.stockUnit', 'stocktake']));
    }

    /** Change the counted quantity of a line */
    public function update(StoreStocktakeLineRequest $request, Stocktake $stocktake, StocktakeLine $line): StocktakeLineResource
    {
        $this->open($request, $stocktake);
        abort_unless($line->stocktake_id === $stocktake->id, 404);
        $line->counted_quantity = $request->validated('counted_quantity');
        $line->save();

        return new StocktakeLineResource($line->load(['item.units.stockUnit', 'stocktake']));
    }

    private function reach(Request $request, Stocktake $stocktake): void
    {
        abort_unless($request->user()->canAccessOutlet($stocktake->outlet_id), 403, 'This stocktake belongs to another outlet.');
    }

    private function open(Request $request, Stocktake $stocktake): void
    {
        $this->reach($request, $stocktake);
        abort_unless($stocktake->status === 'counting', 409, 'Only a stocktake being counted can be changed.');
    }
}
