<?php

namespace App\Support;

use App\Models\Item;
use App\Models\UnitConversion;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\RoundingNecessaryException;

/** The three units of an item and the factors between them. Exact decimals only. */
final class ItemUnits
{
    public const FIELDS = ['purchase_unit_id', 'stock_unit_id', 'recipe_unit_id', 'stock_per_purchase', 'recipe_per_stock'];

    /** factor => [the unit it counts from, the unit it counts in] */
    public const PAIRS = [
        'stock_per_purchase' => ['purchase_unit_id', 'stock_unit_id'],
        'recipe_per_stock' => ['stock_unit_id', 'recipe_unit_id'],
    ];

    /** How many `to` units make one `from` unit: the given value, else a known conversion. Null when neither works. */
    public static function factor(int $from, int $to, ?string $given): ?string
    {
        if ($from === $to) {
            return $given === null || BigDecimal::of($given)->isEqualTo(1) ? '1' : null;
        }

        if ($given !== null) {
            return $given;
        }

        $direct = UnitConversion::query()->where('from_unit_id', $from)->where('to_unit_id', $to)->value('factor');

        if ($direct !== null) {
            return (string) $direct;
        }

        $reverse = UnitConversion::query()->where('from_unit_id', $to)->where('to_unit_id', $from)->value('factor');

        try {
            // Only an exact reciprocal is used; a rounded one would drift.
            return $reverse === null ? null : (string) BigDecimal::one()->dividedBy((string) $reverse, 6);
        } catch (RoundingNecessaryException) {
            return null;
        }
    }

    /** @param  array<string, mixed>  $data  validated; the three unit ids, factors optional */
    public static function save(Item $item, array $data): void
    {
        foreach (self::PAIRS as $field => [$from, $to]) {
            $given = isset($data[$field]) ? (string) $data[$field] : null;
            $data[$field] = self::factor((int) $data[$from], (int) $data[$to], $given);
        }

        $setting = $item->units()->first() ?? $item->units()->make();
        $setting->fill(array_intersect_key($data, array_flip(self::FIELDS)))->save();
        $item->setRelation('units', $setting);
    }

    /** A decimal without trailing zeros, as shown and exported: "25.000000" -> "25". */
    public static function plain(string $decimal): string
    {
        return str_contains($decimal, '.') ? rtrim(rtrim($decimal, '0'), '.') : $decimal;
    }
}
