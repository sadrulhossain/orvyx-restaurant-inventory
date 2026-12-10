<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LotResource;
use App\Models\Lot;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class LotController extends Controller
{
    /** List lots with what is still on hand of each (`in_stock=1` hides used-up lots) */
    public function index(Request $request): AnonymousResourceCollection
    {
        return LotResource::collection(ListQuery::apply(
            Lot::query()->with(['item.units.stockUnit', 'supplier'])->withSum('entries', 'quantity'),
            $request,
            search: ['code'],
            sortable: ['code', 'expiry_on', 'received_on'],
            filters: [
                'item_id' => fn (Builder $q, string $id) => $q->where('item_id', (int) $id),
                'in_stock' => fn (Builder $q, string $on) => $on === '1' ? $q->whereIn('id', DB::table('stock_entries')->whereNotNull('lot_id')->groupBy('lot_id')->havingRaw('sum(quantity) > 0')->select('lot_id')) : null,
            ],
            default: 'expiry_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }
}
