<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSupplierReturnRequest;
use App\Http\Resources\Api\V1\SupplierReturnResource;
use App\Models\StorageArea;
use App\Models\SupplierReturn;
use App\Support\ListQuery;
use App\Support\Purchasing;
use App\Support\Stock;
use App\Support\StockActions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class SupplierReturnController extends Controller
{
    private const WITH = ['supplier', 'outlet', 'storageArea', 'item.units.stockUnit', 'lot', 'creator'];

    /** List returns to suppliers */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = SupplierReturn::query()->with(self::WITH);
        Stock::reachable($query, $request->user());

        return SupplierReturnResource::collection(ListQuery::apply(
            $query,
            $request,
            search: ['number'],
            sortable: ['number', 'returned_on'],
            filters: ['supplier_id' => fn (Builder $q, string $id) => $q->where('supplier_id', (int) $id)],
            default: '-returned_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Return stock of one lot to its supplier; the quantity leaves the storage area and its cost is kept as `value_paisa` */
    public function store(StoreSupplierReturnRequest $request): SupplierReturnResource
    {
        $return = DB::transaction(function () use ($request): SupplierReturn {
            $return = new SupplierReturn($request->safe()->all());
            $return->outlet_id = StorageArea::query()->whereKey($request->validated('storage_area_id'))->value('outlet_id');
            $return->created_by = $request->user()?->id;
            $return->save();
            Purchasing::number($return, 'RTS');

            $taken = Stock::take('supplier_return', $return->item_id, $return->storage_area_id, (string) $return->quantity, $return->returned_on, $request->user(), $return->lot_id, $return, null, 'quantity', $return->reason);
            $return->forceFill(['value_paisa' => StockActions::value($taken)])->save();

            return $return;
        });

        return new SupplierReturnResource($return->load(self::WITH));
    }
}
