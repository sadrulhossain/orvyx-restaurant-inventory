<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'output_item_id', 'yield_quantity', 'notes', 'active'])]
class Recipe extends Model
{
    use Auditable;

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'output_item_id' => 'integer', 'yield_quantity' => 'decimal:4'];
    }

    /** @return BelongsTo<Item, $this> */
    public function outputItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'output_item_id');
    }

    /** @return HasMany<RecipeLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(RecipeLine::class);
    }

    /** @return HasMany<MenuItem, $this> */
    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    public function isSubRecipe(): bool
    {
        return $this->output_item_id !== null;
    }

    /**
     * Whether this recipe needs the item, directly or through the sub-recipes it uses.
     *
     * @param  list<int>  $seen  recipes already visited
     */
    public function reaches(int $itemId, array $seen = []): bool
    {
        if (in_array($this->id, $seen, true)) {
            return false;
        }

        foreach ($this->lines()->with('item.producedBy')->get() as $line) {
            if ($line->item_id === $itemId || $line->item->producedBy?->reaches($itemId, [...$seen, $this->id])) {
                return true;
            }
        }

        return false;
    }
}
