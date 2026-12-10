<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StockEntryResource;
use App\Models\StockEntry;
use App\Support\ListQuery;
use App\Support\Stock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockEntryController extends Controller
{
    /** The stock ledger, newest first. Quantities are signed, in the item's stock unit. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = StockEntry::query()->with(['item.units.stockUnit', 'lot', 'outlet', 'storageArea']);
        Stock::reachable($query, $request->user());

        return StockEntryResource::collection(ListQuery::apply(
            $query,
            $request,
            search: ['notes'],
            sortable: ['occurred_on', 'id'],
            filters: [
                'type' => fn (Builder $q, string $type) => $q->where('type', $type),
                'item_id' => fn (Builder $q, string $id) => $q->where('item_id', (int) $id),
                'lot_id' => fn (Builder $q, string $id) => $q->where('lot_id', (int) $id),
                'outlet_id' => fn (Builder $q, string $id) => $q->where('outlet_id', (int) $id),
                'storage_area_id' => fn (Builder $q, string $id) => $q->where('storage_area_id', (int) $id),
                'from' => fn (Builder $q, string $date) => $q->where('occurred_on', '>=', $date),
                'to' => fn (Builder $q, string $date) => $q->where('occurred_on', '<=', $date),
            ],
            default: '-id',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }
}
