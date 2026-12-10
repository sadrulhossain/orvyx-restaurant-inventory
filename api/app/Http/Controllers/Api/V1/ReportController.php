<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ItemUnits;
use App\Support\Purchasing;
use App\Support\Stock;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /**
     * Stock movement
     *
     * Per item for a period (default the last 30 days; filter with `outlet_id`, `item_id`): opening, quantity in, quantity out and
     * closing, in the stock unit, and the value of the closing stock at lot cost. `in` and `out` count every ledger entry, a
     * transfer between areas of one outlet included.
     */
    public function movement(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);
        $input = $request->validate(['outlet_id' => ['sometimes', 'integer', Rule::exists('outlets', 'id')], 'item_id' => ['sometimes', 'integer']]);

        $query = DB::table('stock_entries as e')->join('items as i', 'i.id', '=', 'e.item_id')
            ->leftJoin('item_unit_settings as s', 's.item_id', '=', 'i.id')->leftJoin('units as u', 'u.id', '=', 's.stock_unit_id')
            ->where('e.occurred_on', '<=', $to)->groupBy('e.item_id', 'i.name', 'i.code', 'u.symbol')->orderBy('i.name')
            ->when(isset($input['outlet_id']), fn ($q) => $q->where('e.outlet_id', $input['outlet_id']))
            ->when(isset($input['item_id']), fn ($q) => $q->where('e.item_id', $input['item_id']))
            ->selectRaw('e.item_id, i.name as item, i.code, u.symbol as unit,
                coalesce(sum(e.quantity) filter (where e.occurred_on < ?), 0) as opening,
                coalesce(sum(e.quantity) filter (where e.occurred_on >= ? and e.quantity > 0), 0) as qty_in,
                coalesce(-sum(e.quantity) filter (where e.occurred_on >= ? and e.quantity < 0), 0) as qty_out,
                sum(e.quantity) as closing,
                sum(e.quantity * e.unit_cost) as value', [$from, $from, $from]);
        Stock::reachable($query, $request->user(), 'e.outlet_id');

        $rows = $query->get()->map(fn ($r) => [
            'id' => $r->item_id, 'item' => $r->item, 'item_code' => $r->code, 'unit' => $r->unit,
            'opening' => $this->q($r->opening), 'in' => $this->q($r->qty_in), 'out' => $this->q($r->qty_out), 'closing' => $this->q($r->closing),
            'value_paisa' => Stock::paisa((string) $r->value, '1') * (BigDecimal::of((string) $r->value)->isNegative() ? -1 : 1),
        ])->filter(fn ($r) => $r['opening'] !== '0' || $r['in'] !== '0' || $r['out'] !== '0')->values();

        return response()->json(['data' => $rows, 'from' => $from, 'to' => $to]);
    }

    /**
     * Stock valuation
     *
     * What is on hand today per item, valued at lot cost (what each lot cost when it arrived), with the average cost per stock unit.
     * Filter with `outlet_id`. `total_paisa` is the sum of the rows.
     */
    public function valuation(Request $request): JsonResponse
    {
        $input = $request->validate(['outlet_id' => ['sometimes', 'integer', Rule::exists('outlets', 'id')]]);

        $query = DB::table('stock_entries as e')->join('items as i', 'i.id', '=', 'e.item_id')
            ->leftJoin('item_categories as c', 'c.id', '=', 'i.item_category_id')
            ->leftJoin('item_unit_settings as s', 's.item_id', '=', 'i.id')->leftJoin('units as u', 'u.id', '=', 's.stock_unit_id')
            ->groupBy('e.item_id', 'i.name', 'i.code', 'c.name', 'u.symbol')->havingRaw('sum(e.quantity) > 0')->orderBy('i.name')
            ->when(isset($input['outlet_id']), fn ($q) => $q->where('e.outlet_id', $input['outlet_id']))
            ->selectRaw('e.item_id, i.name as item, i.code, c.name as category, u.symbol as unit, sum(e.quantity) as quantity, sum(e.quantity * e.unit_cost) as value');
        Stock::reachable($query, $request->user(), 'e.outlet_id');

        $total = 0;
        $rows = $query->get()->map(function ($r) use (&$total): array {
            $value = Stock::paisa((string) $r->value, '1');
            $total += $value;

            return [
                'id' => $r->item_id, 'item' => $r->item, 'item_code' => $r->code, 'category' => $r->category, 'unit' => $r->unit,
                'quantity' => $this->q($r->quantity),
                'average_cost' => ItemUnits::plain((string) BigDecimal::of((string) $r->value)->dividedBy((string) $r->quantity, 4, RoundingMode::HalfUp)),
                'value_paisa' => $value,
            ];
        })->values();

        return response()->json(['data' => $rows, 'total_paisa' => $total]);
    }

    /**
     * Wastage
     *
     * Wastage for a period (default the last 30 days; filter with `outlet_id`), one row per item and reason with quantity and cost.
     * `total_paisa` is the sum of the rows.
     */
    public function wastage(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);
        $input = $request->validate(['outlet_id' => ['sometimes', 'integer', Rule::exists('outlets', 'id')]]);

        $query = DB::table('wastage_entries as w')->join('items as i', 'i.id', '=', 'w.item_id')
            ->leftJoin('item_unit_settings as s', 's.item_id', '=', 'i.id')->leftJoin('units as u', 'u.id', '=', 's.stock_unit_id')
            ->whereBetween('w.wasted_on', [$from, $to])->groupBy('w.item_id', 'w.reason', 'i.name', 'u.symbol')->orderByRaw('sum(w.value_paisa) desc')
            ->when(isset($input['outlet_id']), fn ($q) => $q->where('w.outlet_id', $input['outlet_id']))
            ->selectRaw('w.item_id, w.reason, i.name as item, u.symbol as unit, sum(w.quantity) as quantity, sum(w.value_paisa) as value_paisa');
        Stock::reachable($query, $request->user(), 'w.outlet_id');

        $rows = $query->get()->map(fn ($r) => [
            'id' => $r->item_id.'-'.$r->reason, 'item' => $r->item, 'reason' => $r->reason, 'unit' => $r->unit,
            'quantity' => $this->q($r->quantity), 'value_paisa' => (int) $r->value_paisa,
        ])->values();

        return response()->json(['data' => $rows, 'from' => $from, 'to' => $to, 'total_paisa' => (int) $rows->sum('value_paisa')]);
    }

    /** @return array{0: string, 1: string} */
    private function period(Request $request): array
    {
        $input = $request->validate(['from' => ['sometimes', 'date_format:Y-m-d'], 'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $to = $input['to'] ?? Purchasing::today();

        return [$input['from'] ?? Carbon::parse($to)->subDays(30)->toDateString(), $to];
    }

    private function q(mixed $value): string
    {
        return ItemUnits::plain((string) BigDecimal::of((string) $value)->toScale(4, RoundingMode::HalfUp));
    }
}
