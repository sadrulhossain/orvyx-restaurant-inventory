<?php

namespace App\Support;

use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class ItemCategoryList
{
    /** @return Builder<ItemCategory> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(ItemCategory::query(), $request, search: ['name'], sortable: ['name'], default: 'name');
    }
}
