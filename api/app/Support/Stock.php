<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Lot;
use App\Models\StockEntry;
use App\Models\StorageArea;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The stock ledger in one place. Entries are only ever added; a balance is the sum of entries, quantities are in the item's
 * stock unit, and issues follow first expired, first out (a lot without an expiry date goes last).
 */
final class Stock
{
    /** Add one entry. `$quantity` is signed. */
    public static function post(string $type, int $itemId, int $areaId, string $quantity, ?int $lotId, string $cost, string $on, ?User $by, ?object $source = null, ?int $transferId = null, ?string $notes = null): StockEntry
    {
        $entry = new StockEntry([
            'type' => $type, 'item_id' => $itemId, 'lot_id' => $lotId, 'outlet_id' => StorageArea::query()->whereKey($areaId)->value('outlet_id'),
            'storage_area_id' => $areaId, 'quantity' => $quantity, 'unit_cost' => $cost, 'occurred_on' => $on,
            'source_type' => $source === null ? null : class_basename($source), 'source_id' => $source?->id, 'notes' => $notes,
        ]);
        $entry->forceFill(['transfer_id' => $transferId, 'created_by' => $by?->id])->save();

        return $entry;
    }

    /** Add stock as a new lot (or to the lot of the same item and code). */
    public static function receive(string $type, int $itemId, int $areaId, string $quantity, string $cost, string $on, ?User $by, string $code, ?string $expiry, ?object $source = null, ?int $supplierId = null, ?int $deliveryLineId = null): StockEntry
    {
        $lot = Lot::query()->firstOrNew(['item_id' => $itemId, 'code' => $code]);

        if (! $lot->exists) {
            $lot->fill(['expiry_on' => $expiry, 'unit_cost' => $cost, 'supplier_id' => $supplierId, 'received_on' => $on]);
            $lot->forceFill(['delivery_line_id' => $deliveryLineId])->save();
        }

        return self::post($type, $itemId, $areaId, $quantity, $lot->id, (string) $lot->unit_cost, $on, $by, $source);
    }

    /** What is in the area for the item (a lot, or all lots), as text. */
    public static function balance(int $itemId, int $areaId, ?int $lotId = null): string
    {
        $sum = StockEntry::query()->where('item_id', $itemId)->where('storage_area_id', $areaId)
            ->when($lotId !== null, fn (Builder $q) => $q->where('lot_id', $lotId))->sum('quantity');

        return (string) BigDecimal::of((string) $sum)->toScale(4, RoundingMode::HalfUp);
    }

    /**
     * Take stock out of an area: from the named lot, or lot by lot, soonest expiry first. Returns the entries written.
     * Refuses (422 on `$field`) when the area does not hold enough.
     *
     * @return list<StockEntry>
     */
    public static function take(string $type, int $itemId, int $areaId, string $quantity, string $on, ?User $by, ?int $lotId = null, ?object $source = null, ?int $transferId = null, string $field = 'quantity', ?string $notes = null): array
    {
        DB::select('select pg_advisory_xact_lock(?, ?)', [$itemId, $areaId]);

        $need = BigDecimal::of($quantity);
        $entries = [];

        foreach (self::lots($itemId, $areaId, $lotId) as $row) {
            if ($need->isZero()) {
                break;
            }

            $use = BigDecimal::min($need, BigDecimal::of((string) $row->qty));
            $entries[] = self::post($type, $itemId, $areaId, (string) $use->negated(), $row->lot_id, (string) $row->unit_cost, $on, $by, $source, $transferId, $notes);
            $need = $need->minus($use);
        }

        if (! $need->isZero()) {
            $item = Item::query()->find($itemId);
            $area = StorageArea::query()->find($areaId);
            $have = BigDecimal::of($quantity)->minus($need);

            throw ValidationException::withMessages([$field => ["Only {$have} of {$item?->name} is in {$area?->name}."]]);
        }

        return $entries;
    }

    /**
     * Lots with stock in the area, soonest expiry first.
     *
     * @return Collection<int, \stdClass>
     */
    public static function lots(int $itemId, int $areaId, ?int $lotId = null)
    {
        return DB::table('stock_entries as e')
            ->leftJoin('lots as l', 'l.id', '=', 'e.lot_id')
            ->where('e.item_id', $itemId)->where('e.storage_area_id', $areaId)
            ->when($lotId !== null, fn ($q) => $q->where('e.lot_id', $lotId))
            ->groupBy('e.lot_id', 'l.expiry_on', 'l.unit_cost')
            ->havingRaw('sum(e.quantity) > 0')
            ->orderByRaw('l.expiry_on asc nulls last')->orderBy('e.lot_id')
            ->selectRaw('e.lot_id, l.expiry_on, coalesce(l.unit_cost, 0) as unit_cost, sum(e.quantity) as qty')
            ->get();
    }

    /** Value of the entries as whole paisa: sum of quantity x cost, rounded half up. */
    public static function paisa(string $quantity, string $cost): int
    {
        return RecipeCosting::paisa(BigDecimal::of($quantity)->abs()->multipliedBy($cost));
    }

    /** Average cost per stock unit of what is on hand across all outlets, or null when nothing is. */
    public static function averageCost(int $itemId): ?BigDecimal
    {
        $row = DB::table('stock_entries')->where('item_id', $itemId)->selectRaw('sum(quantity) as qty, sum(quantity * unit_cost) as value')->first();

        if ($row === null || $row->qty === null || BigDecimal::of((string) $row->qty)->isLessThanOrEqualTo(0)) {
            return null;
        }

        return BigDecimal::of((string) $row->value)->dividedBy((string) $row->qty, (int) config('inventory.costing.scale'), RoundingMode::HalfUp);
    }

    /**
     * Limit a query on `outlet_id` to the outlets the user may reach.
     *
     * @param  \Illuminate\Database\Query\Builder|Builder<*>  $query
     */
    public static function reachable(\Illuminate\Database\Query\Builder|Builder $query, User $user, string $column = 'outlet_id'): void
    {
        if (! $user->hasAllOutlets()) {
            $query->whereIn($column, $user->outlets()->select('outlets.id'));
        }
    }
}
