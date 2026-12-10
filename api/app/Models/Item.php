<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['code', 'name', 'item_category_id', 'type', 'active'])]
class Item extends Model
{
    use Auditable;

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'item_category_id' => 'integer'];
    }

    /** @return BelongsTo<ItemCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    /** @return HasOne<ItemUnitSetting, $this> */
    public function units(): HasOne
    {
        return $this->hasOne(ItemUnitSetting::class);
    }

    /** @return HasMany<SupplierItem, $this> */
    public function supplierItems(): HasMany
    {
        return $this->hasMany(SupplierItem::class);
    }

    /**
     * The sub-recipe that makes this item, if any.
     *
     * @return HasOne<Recipe, $this>
     */
    public function producedBy(): HasOne
    {
        return $this->hasOne(Recipe::class, 'output_item_id');
    }

    /** @return HasMany<RecipeLine, $this> */
    public function recipeLines(): HasMany
    {
        return $this->hasMany(RecipeLine::class);
    }

    /**
     * Units and factors are fixed once a record is expressed in them. A phase that adds such a record
     * (recipe lines, ledger entries) adds its check here.
     */
    public function unitsLocked(): bool
    {
        return $this->supplierItems()->exists() || $this->recipeLines()->exists() || $this->producedBy()->exists()
            || RequisitionLine::query()->where('item_id', $this->id)->exists() || PoLine::query()->where('item_id', $this->id)->exists()
            || Lot::query()->where('item_id', $this->id)->exists() || ParLevel::query()->where('item_id', $this->id)->exists();
    }
}
