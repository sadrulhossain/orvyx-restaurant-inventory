<?php

namespace App\Support;

use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class ItemList
{
    public const WITH = ['category', 'units.purchaseUnit', 'units.stockUnit', 'units.recipeUnit'];

    /** @return Builder<Item> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            Item::query()->with(self::WITH),
            $request,
            search: ['code', 'name'],
            sortable: ['code', 'name'],
            filters: [
                'type' => fn (Builder $q, string $type) => $q->where('type', $type),
                'item_category_id' => fn (Builder $q, string $id) => $q->where('item_category_id', (int) $id),
                'active' => fn (Builder $q, string $active) => $q->where('active', $active === '1'),
            ],
            default: 'name',
        );
    }
}
