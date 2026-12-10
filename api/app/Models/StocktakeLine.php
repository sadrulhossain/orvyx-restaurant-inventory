<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['item_id', 'counted_quantity'])]
class StocktakeLine extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['counted_quantity' => 'decimal:4', 'system_quantity' => 'decimal:4', 'variance_quantity' => 'decimal:4', 'variance_value_paisa' => 'integer'];
    }

    /** @return BelongsTo<Stocktake, $this> */
    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(Stocktake::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
