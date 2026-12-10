<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreWastageEntryRequest;
use App\Http\Resources\Api\V1\WastageEntryResource;
use App\Models\StorageArea;
use App\Models\WastageEntry;
use App\Support\ListQuery;
use App\Support\Stock;
use App\Support\StockActions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class WastageEntryController extends Controller
{
    private const WITH = ['outlet', 'storageArea', 'item.units.stockUnit', 'lot', 'creator'];

    /** List wastage */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = WastageEntry::query()->with(self::WITH);
        Stock::reachable($query, $request->user());

        return WastageEntryResource::collection(ListQuery::apply(
            $query,
            $request,
            sortable: ['wasted_on', 'value_paisa'],
            filters: [
                'reason' => fn (Builder $q, string $reason) => $q->where('reason', $reason),
                'item_id' => fn (Builder $q, string $id) => $q->where('item_id', (int) $id),
                'outlet_id' => fn (Builder $q, string $id) => $q->where('outlet_id', (int) $id),
            ],
            default: '-wasted_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /**
     * Record wastage
     *
     * The stock leaves the storage area (from `lot_id`, or oldest expiry first) and its cost is kept as `value_paisa`. Refused when stock is short.
     */
    public function store(StoreWastageEntryRequest $request): WastageEntryResource
    {
        $entry = DB::transaction(function () use ($request): WastageEntry {
            $entry = new WastageEntry($request->safe()->all());
            $entry->outlet_id = StorageArea::query()->whereKey($request->validated('storage_area_id'))->value('outlet_id');
            $entry->created_by = $request->user()?->id;
            $entry->save();

            $taken = Stock::take('wastage', $entry->item_id, $entry->storage_area_id, (string) $entry->quantity, $entry->wasted_on, $request->user(), $entry->lot_id, $entry, null, 'quantity', $entry->reason);
            $entry->forceFill(['value_paisa' => StockActions::value($taken)])->save();

            return $entry;
        });

        return new WastageEntryResource($entry->load(self::WITH));
    }
}
