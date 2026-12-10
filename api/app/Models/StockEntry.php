<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One line of the stock ledger. Append-only: a mistake is corrected by a new entry, never by changing this one. */
#[Fillable(['type', 'item_id', 'lot_id', 'outlet_id', 'storage_area_id', 'quantity', 'unit_cost', 'occurred_on', 'source_type', 'source_id', 'notes'])]
class StockEntry extends Model
{
    use Auditable;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Stock entries are append-only.'));
        static::deleting(fn () => throw new LogicException('Stock entries are append-only.'));
    }

    protected function casts(): array
    {
        return ['item_id' => 'integer', 'lot_id' => 'integer', 'outlet_id' => 'integer', 'storage_area_id' => 'integer', 'quantity' => 'decimal:4', 'unit_cost' => 'decimal:8'];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Lot, $this> */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    /** @return BelongsTo<Outlet, $this> */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /** @return BelongsTo<StorageArea, $this> */
    public function storageArea(): BelongsTo
    {
        return $this->belongsTo(StorageArea::class);
    }
}
