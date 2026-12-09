<?php

namespace App\Support;

use App\Models\SupplierItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class SupplierItemList
{
    public const WITH = ['supplier', 'item.units.purchaseUnit'];

    /** @return Builder<SupplierItem> */
    public static function query(Request $request): Builder
    {
        // Joined so one search box finds a listing by supplier or item.
        $query = SupplierItem::query()->with(self::WITH)->select('supplier_items.*')
            ->join('suppliers', 'suppliers.id', '=', 'supplier_items.supplier_id')
            ->join('items', 'items.id', '=', 'supplier_items.item_id');

        return ListQuery::apply(
            $query,
            $request,
            search: ['suppliers.name', 'items.name', 'items.code', 'supplier_items.supplier_code'],
            filters: [
                'supplier_id' => fn (Builder $q, string $id) => $q->where('supplier_items.supplier_id', (int) $id),
                'item_id' => fn (Builder $q, string $id) => $q->where('supplier_items.item_id', (int) $id),
            ],
        );
    }
}
