<?php

namespace App\Support;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class SupplierList
{
    /** @return Builder<Supplier> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            Supplier::query(),
            $request,
            search: ['name', 'contact_person', 'phone'],
            sortable: ['name'],
            filters: ['active' => fn (Builder $q, string $active) => $q->where('active', $active === '1')],
            default: 'name',
        );
    }
}
