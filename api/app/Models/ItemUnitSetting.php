<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An item's three units. 1 purchase unit = stock_per_purchase stock units; 1 stock unit = recipe_per_stock recipe units. */
#[Fillable(['item_id', 'purchase_unit_id', 'stock_unit_id', 'recipe_unit_id', 'stock_per_purchase', 'recipe_per_stock'])]
class ItemUnitSetting extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'purchase_unit_id' => 'integer',
            'stock_unit_id' => 'integer',
            'recipe_unit_id' => 'integer',
            'stock_per_purchase' => 'decimal:6',
            'recipe_per_stock' => 'decimal:6',
        ];
    }

    /** @return BelongsTo<Unit, $this> */
    public function purchaseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'purchase_unit_id');
    }

    /** @return BelongsTo<Unit, $this> */
    public function stockUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'stock_unit_id');
    }

    /** @return BelongsTo<Unit, $this> */
    public function recipeUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'recipe_unit_id');
    }
}
