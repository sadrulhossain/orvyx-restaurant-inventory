<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One row per price paid on a delivery. Append-only: written by receiving, never edited. */
#[Fillable(['item_id', 'supplier_id', 'delivery_line_id', 'price_paisa', 'previous_paisa', 'recorded_on'])]
class PriceHistory extends Model
{
    protected $table = 'price_history';

    protected function casts(): array
    {
        return ['item_id' => 'integer', 'supplier_id' => 'integer', 'price_paisa' => 'integer', 'previous_paisa' => 'integer'];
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
}
