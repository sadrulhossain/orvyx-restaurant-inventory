<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ItemUnits;
use App\Support\RecipeCosting;
use App\Support\Stock;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class StockBalanceController extends Controller
{
    /**
     * Stock on hand
     *
     * One row per item and storage area: the sum of ledger entries in the item's stock unit, and its value in whole paisa
     * (sum of quantity x lot cost). Filter with `outlet_id`, `storage_area_id`, `item_id`, `search` (item name or code).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $input = $request->validate([
            'outlet_id' => ['sometimes', 'integer'], 'storage_area_id' => ['sometimes', 'integer'], 'item_id' => ['sometimes', 'integer'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'], 'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $query = DB::table('stock_entries as e')
            ->join('items as i', 'i.id', '=', 'e.item_id')
            ->join('storage_areas as a', 'a.id', '=', 'e.storage_area_id')
            ->join('outlets as o', 'o.id', '=', 'e.outlet_id')
            ->leftJoin('item_unit_settings as s', 's.item_id', '=', 'i.id')
            ->leftJoin('units as u', 'u.id', '=', 's.stock_unit_id')
            ->groupBy('e.item_id', 'e.storage_area_id', 'e.outlet_id', 'i.name', 'i.code', 'a.name', 'o.name', 'u.symbol')
            ->havingRaw('sum(e.quantity) <> 0')
            ->orderBy('i.name')->orderBy('a.name')
            ->selectRaw('e.item_id, e.storage_area_id, e.outlet_id, i.name as item, i.code as item_code, a.name as storage_area, o.name as outlet, u.symbol as unit, sum(e.quantity) as quantity, sum(e.quantity * e.unit_cost) as value');

        Stock::reachable($query, $request->user(), 'e.outlet_id');

        foreach (['outlet_id' => 'e.outlet_id', 'storage_area_id' => 'e.storage_area_id', 'item_id' => 'e.item_id'] as $key => $column) {
            if (isset($input[$key])) {
                $query->where($column, $input[$key]);
            }
        }

        if (! empty($input['search'])) {
            $like = '%'.addcslashes($input['search'], '%_\\').'%';
            $query->where(fn ($q) => $q->where('i.name', 'ilike', $like)->orWhere('i.code', 'ilike', $like));
        }

        $page = $query->paginate((int) ($input['per_page'] ?? 15))->withQueryString();
        $page->getCollection()->transform(fn ($row) => [
            'id' => $row->item_id.'-'.$row->storage_area_id, 'item_id' => $row->item_id, 'item' => $row->item, 'item_code' => $row->item_code,
            'storage_area_id' => $row->storage_area_id, 'storage_area' => $row->storage_area,
            'outlet_id' => $row->outlet_id, 'outlet' => $row->outlet, 'unit' => $row->unit,
            'quantity' => ItemUnits::plain((string) BigDecimal::of((string) $row->quantity)->toScale(4)),
            'value_paisa' => RecipeCosting::paisa(BigDecimal::of((string) $row->value)),
        ]);

        return JsonResource::collection($page);
    }
}
