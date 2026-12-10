<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['item_id', 'code', 'expiry_on', 'unit_cost', 'supplier_id', 'received_on'])]
class Lot extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['item_id' => 'integer', 'unit_cost' => 'decimal:8', 'supplier_id' => 'integer'];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<StockEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(StockEntry::class);
    }
}
