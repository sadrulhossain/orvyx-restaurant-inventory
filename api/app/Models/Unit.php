<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'symbol'])]
class Unit extends Model
{
    use Auditable;

    public function usedByItems(): bool
    {
        return ItemUnitSetting::query()
            ->where(fn ($q) => $q->where('purchase_unit_id', $this->id)->orWhere('stock_unit_id', $this->id)->orWhere('recipe_unit_id', $this->id))
            ->exists();
    }

    public function usedByConversions(): bool
    {
        return UnitConversion::query()->where(fn ($q) => $q->where('from_unit_id', $this->id)->orWhere('to_unit_id', $this->id))->exists();
    }
}
