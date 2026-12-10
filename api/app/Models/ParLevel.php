<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['outlet_id', 'item_id', 'min_quantity', 'par_quantity'])]
class ParLevel extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['outlet_id' => 'integer', 'item_id' => 'integer', 'min_quantity' => 'decimal:4', 'par_quantity' => 'decimal:4'];
    }

    /** @return BelongsTo<Outlet, $this> */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
