<?php

namespace App\Http\Requests\Api\V1;

use App\Models\StorageArea;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Validation shared by the stock documents. Quantities are in each item's stock unit. */
final class StockRules
{
    /**
     * An active storage area in an outlet the user can reach.
     *
     * @return list<mixed>
     */
    public static function area(): array
    {
        return ['required', 'integer', Rule::exists('storage_areas', 'id')->where('active', true), function (string $attribute, mixed $value, \Closure $fail): void {
            $outlet = StorageArea::query()->whereKey($value)->value('outlet_id');

            if ($outlet !== null && ! request()->user()?->canAccessOutlet((int) $outlet)) {
                $fail('You cannot use a storage area of another outlet.');
            }
        }];
    }

    /**
     * An active item that has units (stock needs a stock unit).
     *
     * @return list<mixed>
     */
    public static function item(): array
    {
        return ['required', 'integer', Rule::exists('items', 'id')->where('active', true), function (string $attribute, mixed $value, \Closure $fail): void {
            if (! DB::table('item_unit_settings')->where('item_id', $value)->exists()) {
                $fail('This item has no units yet.');
            }
        }];
    }

    /**
     * The same rules for a field that may be left out of an update.
     *
     * @param  list<mixed>  $rules
     * @return list<mixed>
     */
    public static function optional(array $rules): array
    {
        return ['sometimes', ...array_values(array_filter($rules, fn ($rule) => $rule !== 'required'))];
    }

    /** @return list<mixed> */
    public static function quantity(bool $signed = false): array
    {
        return $signed
            ? ['required', 'decimal:0,4', 'between:-999999999,999999999', fn (string $a, mixed $v, \Closure $fail) => (float) $v == 0.0 ? $fail('The quantity cannot be zero.') : null]
            : ['required', 'decimal:0,4', 'gt:0', 'max:999999999'];
    }

    /** @return array<string, mixed> */
    public static function lines(bool $lot = false): array
    {
        return [
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.item_id' => self::item(),
            'lines.*.quantity' => self::quantity(),
            ...($lot ? ['lines.*.lot_id' => ['sometimes', 'nullable', 'integer', Rule::exists('lots', 'id')]] : []),
        ];
    }

    /**
     * Each named lot must be a lot of the line's item (`$prefix` is the key holding the item and lot, empty for a single record).
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public static function lotsMatch(Validator $validator, array $rows, string $prefix = 'lines'): void
    {
        foreach ($rows as $index => $row) {
            if (! empty($row['lot_id']) && ! empty($row['item_id']) && ! DB::table('lots')->where('id', $row['lot_id'])->where('item_id', $row['item_id'])->exists()) {
                $validator->errors()->add($prefix === '' ? 'lot_id' : "{$prefix}.{$index}.lot_id", 'This lot is not a lot of the item.');
            }
        }
    }
}
