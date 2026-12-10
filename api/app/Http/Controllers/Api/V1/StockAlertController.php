<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ItemUnits;
use App\Support\Purchasing;
use App\Support\Settings;
use App\Support\Stock;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockAlertController extends Controller
{
    /**
     * Stock that is expired or expires soon
     *
     * Lots still on hand whose expiry date is within `days` (default the `expiry_alert_days` setting) of today, soonest first.
     * `days_left` is negative once expired. Filter with `outlet_id`.
     */
    public function expiring(Request $request): JsonResponse
    {
        $input = $request->validate(['days' => ['sometimes', 'integer', 'between:0,3650'], 'outlet_id' => ['sometimes', 'integer']]);
        $days = (int) ($input['days'] ?? Settings::get('expiry_alert_days'));
        $today = Purchasing::today();

        $query = DB::table('stock_entries as e')
            ->join('lots as l', 'l.id', '=', 'e.lot_id')
            ->join('items as i', 'i.id', '=', 'e.item_id')
            ->join('storage_areas as a', 'a.id', '=', 'e.storage_area_id')
            ->join('outlets as o', 'o.id', '=', 'e.outlet_id')
            ->leftJoin('item_unit_settings as s', 's.item_id', '=', 'i.id')
            ->leftJoin('units as u', 'u.id', '=', 's.stock_unit_id')
            ->whereNotNull('l.expiry_on')->where('l.expiry_on', '<=', Carbon::parse($today)->addDays($days)->toDateString())
            ->groupBy('e.lot_id', 'e.storage_area_id', 'e.outlet_id', 'l.code', 'l.expiry_on', 'l.unit_cost', 'e.item_id', 'i.name', 'a.name', 'o.name', 'u.symbol')
            ->havingRaw('sum(e.quantity) > 0')
            ->orderBy('l.expiry_on')->orderBy('e.lot_id')->limit(500)
            ->selectRaw('e.lot_id, l.code as lot, l.expiry_on, l.unit_cost, e.item_id, i.name as item, a.name as storage_area, o.name as outlet, e.outlet_id, u.symbol as unit, sum(e.quantity) as quantity');

        Stock::reachable($query, $request->user(), 'e.outlet_id');

        if (isset($input['outlet_id'])) {
            $query->where('e.outlet_id', $input['outlet_id']);
        }

        $rows = $query->get()->map(fn ($row) => [
            'id' => $row->lot_id.'-'.$row->storage_area, 'lot_id' => $row->lot_id, 'lot' => $row->lot, 'item_id' => $row->item_id, 'item' => $row->item, 'unit' => $row->unit,
            'outlet' => $row->outlet, 'storage_area' => $row->storage_area, 'expiry_on' => $row->expiry_on,
            'days_left' => (int) Carbon::parse($today)->diffInDays(Carbon::parse($row->expiry_on), false),
            'expired' => $row->expiry_on < $today,
            'quantity' => ItemUnits::plain((string) BigDecimal::of((string) $row->quantity)->toScale(4)),
            'value_paisa' => Stock::paisa((string) $row->quantity, (string) $row->unit_cost),
        ]);

        return response()->json(['data' => $rows->values(), 'days' => $days]);
    }

    /**
     * Low stock and suggested orders
     *
     * Items at or under their reorder point (`min_quantity`) at an outlet, with what is already on order (approved purchase orders not yet
     * received) and the quantity that brings stock up to par, in the stock unit and rounded up in the purchase unit.
     * Filter with `outlet_id`.
     */
    public function reorder(Request $request): JsonResponse
    {
        $input = $request->validate(['outlet_id' => ['sometimes', 'integer']]);

        $levels = DB::table('par_levels as p')
            ->join('items as i', 'i.id', '=', 'p.item_id')
            ->join('outlets as o', 'o.id', '=', 'p.outlet_id')
            ->leftJoin('item_unit_settings as s', 's.item_id', '=', 'i.id')
            ->leftJoin('units as su', 'su.id', '=', 's.stock_unit_id')
            ->leftJoin('units as pu', 'pu.id', '=', 's.purchase_unit_id')
            ->where('i.active', true)
            ->orderBy('o.name')->orderBy('i.name')
            ->selectRaw('p.outlet_id, p.item_id, p.min_quantity, p.par_quantity, i.name as item, o.name as outlet, su.symbol as stock_unit, pu.symbol as purchase_unit, s.stock_per_purchase,
                coalesce((select sum(e.quantity) from stock_entries e where e.item_id = p.item_id and e.outlet_id = p.outlet_id), 0) as on_hand');

        Stock::reachable($levels, $request->user(), 'p.outlet_id');

        if (isset($input['outlet_id'])) {
            $levels->where('p.outlet_id', $input['outlet_id']);
        }

        $ordered = DB::table('po_lines as l')
            ->join('purchase_orders as po', 'po.id', '=', 'l.purchase_order_id')
            ->leftJoin(DB::raw('(select po_line_id, sum(quantity_accepted) as accepted from delivery_lines group by po_line_id) as d'), 'd.po_line_id', '=', 'l.id')
            ->whereIn('po.status', ['approved', 'partly_received'])
            ->groupBy('po.outlet_id', 'l.item_id')
            ->selectRaw('po.outlet_id, l.item_id, sum(greatest(l.quantity - coalesce(d.accepted, 0), 0)) as open')
            ->get()->keyBy(fn ($row) => $row->outlet_id.':'.$row->item_id);

        $rows = [];

        foreach ($levels->get() as $level) {
            $onHand = BigDecimal::of((string) $level->on_hand);

            if ($onHand->isGreaterThan((string) $level->min_quantity)) {
                continue;
            }

            $factor = BigDecimal::of((string) ($level->stock_per_purchase ?? 1));
            $open = BigDecimal::of((string) ($ordered[$level->outlet_id.':'.$level->item_id]->open ?? 0))->multipliedBy($factor);
            $short = BigDecimal::max(BigDecimal::of((string) $level->par_quantity)->minus($onHand)->minus($open), BigDecimal::zero())->toScale(4, RoundingMode::HalfUp);

            $rows[] = [
                'id' => $level->outlet_id.'-'.$level->item_id, 'outlet_id' => $level->outlet_id, 'outlet' => $level->outlet, 'item_id' => $level->item_id, 'item' => $level->item,
                'stock_unit' => $level->stock_unit, 'purchase_unit' => $level->purchase_unit,
                'on_hand' => ItemUnits::plain((string) $onHand->toScale(4)), 'min_quantity' => ItemUnits::plain((string) $level->min_quantity),
                'par_quantity' => ItemUnits::plain((string) $level->par_quantity), 'on_order' => ItemUnits::plain((string) $open->toScale(4, RoundingMode::HalfUp)),
                'suggested_quantity' => ItemUnits::plain((string) $short),
                'suggested_purchase_quantity' => ItemUnits::plain((string) $short->dividedBy($factor, 0, RoundingMode::Up)),
            ];
        }

        return response()->json(['data' => $rows]);
    }
}
