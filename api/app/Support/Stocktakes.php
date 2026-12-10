<?php

namespace App\Support;

use App\Models\StockEntry;
use App\Models\Stocktake;
use App\Models\StocktakeLine;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Counting a storage area and turning the differences into ledger entries. Call inside a transaction. */
final class Stocktakes
{
    /** Start a count with one blank line for every item the area holds, so the counter sees what to count and nothing of the system quantity. */
    public static function start(Stocktake $stocktake): void
    {
        $items = StockEntry::query()->where('storage_area_id', $stocktake->storage_area_id)
            ->groupBy('item_id')->havingRaw('sum(quantity) > 0')->pluck('item_id');

        foreach ($items as $itemId) {
            $stocktake->lines()->create(['item_id' => $itemId]);
        }
    }

    /** Submit: every line must be counted (a zero is a count). The system quantity is noted for the reviewer. */
    public static function submit(Stocktake $stocktake): void
    {
        $open = $stocktake->lines()->whereNull('counted_quantity')->with('item')->get();

        if ($open->isNotEmpty()) {
            throw ValidationException::withMessages(['lines' => ['Count every line first: '.$open->pluck('item.name')->take(5)->implode(', ').($open->count() > 5 ? ' and more' : '').'.']]);
        }

        if (! $stocktake->lines()->exists()) {
            throw ValidationException::withMessages(['lines' => ['There is nothing to count.']]);
        }

        foreach ($stocktake->lines as $line) {
            self::compare($stocktake, $line);
        }
    }

    /**
     * Approve: the system quantity is read again, and the difference is posted as one adjustment per item. A gain makes a lot
     * costed at the item's average cost; a loss takes the lots that expire first.
     */
    public static function approve(Stocktake $stocktake, ?User $by): void
    {
        $on = (string) $stocktake->counted_on;

        foreach ($stocktake->lines()->orderBy('id')->get() as $line) {
            DB::select('select pg_advisory_xact_lock(?, ?)', [$line->item_id, $stocktake->storage_area_id]);
            self::compare($stocktake, $line);
            $variance = BigDecimal::of((string) $line->variance_quantity);

            if ($variance->isZero()) {
                continue;
            }

            if ($variance->isNegative()) {
                $entries = Stock::take('adjustment', $line->item_id, $stocktake->storage_area_id, (string) $variance->abs(), $on, $by, null, $stocktake, null, 'lines', 'Stocktake '.$stocktake->number);
                $line->forceFill(['variance_value_paisa' => -StockActions::value($entries)])->save();

                continue;
            }

            $cost = (string) (Stock::averageCost($line->item_id) ?? '0');
            Stock::receive('adjustment', $line->item_id, $stocktake->storage_area_id, (string) $variance, $cost, $on, $by, $stocktake->number, null, $stocktake);
            $line->forceFill(['variance_value_paisa' => Stock::paisa((string) $variance, $cost)])->save();
        }
    }

    /** Note what the system holds and how far the count is from it. */
    private static function compare(Stocktake $stocktake, StocktakeLine $line): void
    {
        $system = Stock::balance($line->item_id, $stocktake->storage_area_id);
        $variance = BigDecimal::of((string) $line->counted_quantity)->minus($system);
        $line->forceFill(['system_quantity' => $system, 'variance_quantity' => (string) $variance, 'variance_value_paisa' => 0])->save();
    }
}
