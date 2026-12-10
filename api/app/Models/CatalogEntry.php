<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One entry of a client-editable list (item types, storage area types, wastage reasons). */
#[Fillable(['catalog', 'key', 'label', 'active'])]
class CatalogEntry extends Model
{
    use Auditable;

    /** catalog => config key under `inventory` holding its defaults */
    public const CATALOGS = [
        'item_type' => 'item_types',
        'storage_area_type' => 'storage_area_types',
        'wastage_reason' => 'wastage_reasons',
        'payment_method' => 'payments.methods',
    ];

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** The client's current label for a stored key; the key itself if the entry is unknown. Read once per request. */
    public static function labelFor(string $catalog, string $key): string
    {
        $labels = once(fn () => self::query()->get()->mapWithKeys(fn (self $entry) => ["{$entry->catalog}.{$entry->key}" => $entry->label]));

        return $labels["{$catalog}.{$key}"] ?? $key;
    }
}
