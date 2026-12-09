<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['recipe_id', 'item_id', 'quantity', 'trim_loss_percent'])]
class RecipeLine extends Model
{
    use Auditable;

    protected $attributes = ['trim_loss_percent' => 0];

    protected function casts(): array
    {
        return ['recipe_id' => 'integer', 'item_id' => 'integer', 'quantity' => 'decimal:4', 'trim_loss_percent' => 'decimal:2'];
    }

    /** @return BelongsTo<Recipe, $this> */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
