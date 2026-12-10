<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Recipe;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Actual usage (opening + receipts - closing) against expected usage (what was sold, through its recipes) for one outlet.
 * Transfers out and returns to suppliers leave the outlet without being used, so they are not usage. Wastage is part of actual
 * usage; it is shown beside the gap so a reviewer can see how much of it wastage explains.
 */
final class UsageVariance
{
    /**
     * @return array{outlet_id: int, from: string, to: string, threshold_percent: int, rows: list<array<string, mixed>>}
     */
    public static function report(int $outletId, string $from, string $to): array
    {
        $threshold = (int) Settings::get('usage_variance_percent');
        $expected = self::expected($outletId, $from, $to);
        $rows = [];

        $moves = DB::table('stock_entries')->where('outlet_id', $outletId)->where('occurred_on', '<=', $to)
            ->groupBy('item_id')
            ->selectRaw(<<<'SQL'
                item_id,
                coalesce(sum(quantity) filter (where occurred_on < ?), 0) as opening,
                coalesce(sum(quantity) filter (where occurred_on >= ? and (type in ('receipt', 'prep_output', 'return') or (type = 'transfer' and quantity > 0))), 0) as receipts,
                coalesce(-sum(quantity) filter (where occurred_on >= ? and (type = 'supplier_return' or (type = 'transfer' and quantity < 0))), 0) as sent_away,
                coalesce(-sum(quantity) filter (where occurred_on >= ? and type = 'wastage'), 0) as wastage,
                sum(quantity) as closing
                SQL, [$from, $from, $from, $from])
            ->get()->keyBy('item_id');

        $items = Item::query()->with('units.stockUnit')->whereIn('id', $moves->keys()->merge(array_keys($expected))->unique()->all())->orderBy('name')->get();

        foreach ($items as $item) {
            $m = $moves->get($item->id);
            $opening = BigDecimal::of((string) ($m->opening ?? 0));
            $receipts = BigDecimal::of((string) ($m->receipts ?? 0));
            $closing = BigDecimal::of((string) ($m->closing ?? 0));
            $sentAway = BigDecimal::of((string) ($m->sent_away ?? 0));
            $wastage = BigDecimal::of((string) ($m->wastage ?? 0));
            $actual = $opening->plus($receipts)->minus($closing)->minus($sentAway);
            $want = $expected[$item->id] ?? BigDecimal::zero();
            $gap = $actual->minus($want);
            $unexplained = $gap->minus($wastage);

            if ($actual->isZero() && $want->isZero()) {
                continue;
            }

            $percent = $want->isZero() ? null : $unexplained->abs()->multipliedBy(100)->dividedBy($want, 2, RoundingMode::HalfUp);
            $flagged = $want->isZero() ? ! $unexplained->isZero() : $percent->isGreaterThan($threshold);
            $cost = Stock::averageCost($item->id);

            $rows[] = [
                'item_id' => $item->id,
                'item' => $item->name,
                'unit' => $item->units?->stockUnit?->symbol,
                'opening' => self::q($opening),
                'receipts' => self::q($receipts),
                'closing' => self::q($closing),
                'actual' => self::q($actual),
                'expected' => self::q($want),
                'gap' => self::q($gap),
                'wastage' => self::q($wastage),
                'unexplained' => self::q($unexplained),
                'unexplained_percent' => $percent === null ? null : ItemUnits::plain((string) $percent),
                'unexplained_value_paisa' => $cost === null ? null : Stock::paisa((string) $unexplained, (string) $cost) * ($unexplained->isNegative() ? -1 : 1),
                'flagged' => $flagged,
            ];
        }

        return ['outlet_id' => $outletId, 'from' => $from, 'to' => $to, 'threshold_percent' => $threshold, 'rows' => $rows];
    }

    /**
     * What the sales of the period should have used, per item, in stock units. A sub-recipe item is counted itself and through
     * its own ingredients, because actual usage of both appears in the ledger (the ingredients leave in prep).
     *
     * @return array<int, BigDecimal>
     */
    public static function expected(int $outletId, string $from, string $to): array
    {
        $sold = DB::table('sales_lines as l')->join('sales_imports as i', 'i.id', '=', 'l.sales_import_id')
            ->join('menu_items as m', 'm.id', '=', 'l.menu_item_id')
            ->where('i.outlet_id', $outletId)->whereBetween('i.sales_on', [$from, $to])->whereNotNull('m.recipe_id')
            ->groupBy('m.recipe_id')->selectRaw('m.recipe_id, sum(l.quantity) as sold')->get();

        $use = [];

        foreach ($sold as $row) {
            $recipe = Recipe::query()->find($row->recipe_id);

            if ($recipe !== null && BigDecimal::of((string) $recipe->yield_quantity)->isPositive()) {
                self::expand($recipe, BigDecimal::of((string) $row->sold)->dividedBy((string) $recipe->yield_quantity, 8, RoundingMode::HalfUp), $use, []);
            }
        }

        return $use;
    }

    /**
     * @param  array<int, BigDecimal>  $use
     * @param  list<int>  $seen
     */
    private static function expand(Recipe $recipe, BigDecimal $batches, array &$use, array $seen): void
    {
        if (in_array($recipe->id, $seen, true)) {
            return;
        }

        foreach ($recipe->lines()->with('item.units', 'item.producedBy')->get() as $line) {
            $units = $line->item->units;

            if ($units === null) {
                continue;
            }

            $kept = BigDecimal::one()->minus(BigDecimal::of((string) $line->trim_loss_percent)->dividedBy(100, 8, RoundingMode::HalfUp));
            $recipeUnits = $batches->multipliedBy((string) $line->quantity)->dividedBy($kept, 8, RoundingMode::HalfUp);
            $use[$line->item_id] = ($use[$line->item_id] ?? BigDecimal::zero())->plus($recipeUnits->dividedBy((string) $units->recipe_per_stock, 8, RoundingMode::HalfUp));
            $made = $line->item->producedBy;

            if ($made !== null && BigDecimal::of((string) $made->yield_quantity)->isPositive()) {
                self::expand($made, $recipeUnits->dividedBy((string) $made->yield_quantity, 8, RoundingMode::HalfUp), $use, [...$seen, $recipe->id]);
            }
        }
    }

    /**
     * The default period: after the outlet's latest approved stocktake, back to the one before it (or the start of the ledger).
     *
     * @return array{from: string, to: string}|null
     */
    public static function period(int $outletId): ?array
    {
        $dates = DB::table('stocktakes')->where('outlet_id', $outletId)->where('status', 'approved')->distinct()->orderByDesc('counted_on')->limit(2)->pluck('counted_on');

        if ($dates->isEmpty()) {
            return null;
        }

        $from = $dates->count() > 1
            ? Carbon::parse((string) $dates[1])->addDay()->toDateString()
            : (string) (DB::table('stock_entries')->where('outlet_id', $outletId)->min('occurred_on') ?? $dates[0]);

        return ['from' => $from, 'to' => (string) $dates[0]];
    }

    private static function q(BigDecimal $value): string
    {
        return ItemUnits::plain((string) $value->toScale(4, RoundingMode::HalfUp));
    }
}
