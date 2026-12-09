<?php

namespace App\Support;

use App\Models\CatalogEntry;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

/** The keys a record may take from a catalog: the active ones, plus the one it already has. */
final class CatalogRule
{
    public static function in(string $catalog, ?string $current = null): In
    {
        $keys = CatalogEntry::query()->where('catalog', $catalog)->where('active', true)->pluck('key');

        return Rule::in($keys->push($current)->filter()->all());
    }
}
