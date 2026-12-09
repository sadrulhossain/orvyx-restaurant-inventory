<?php

namespace App\Http\Requests\Api\V1;

use App\Models\SupplierItem;
use Illuminate\Validation\Validator;

/** A PO line without a price takes the supplier's last price for the item; with neither it is refused. */
final class PurchaseOrderPrices
{
    /** @param  array<int, array<string, mixed>>  $lines */
    public static function check(Validator $validator, mixed $supplierId, mixed $lines): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $known = SupplierItem::query()->where('supplier_id', $supplierId)->whereNotNull('last_price_paisa')->pluck('last_price_paisa', 'item_id');

        foreach ($lines as $index => $line) {
            if (($line['unit_price_paisa'] ?? null) === null && ! $known->has($line['item_id'])) {
                $validator->errors()->add("lines.{$index}.unit_price_paisa", 'Give a price: this supplier has no price for the item yet.');
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array<string, mixed>> the lines with every price filled
     */
    public static function fill(int $supplierId, array $lines): array
    {
        $known = SupplierItem::query()->where('supplier_id', $supplierId)->pluck('last_price_paisa', 'item_id');

        return array_map(fn (array $line) => [...$line, 'unit_price_paisa' => $line['unit_price_paisa'] ?? $known[$line['item_id']]], $lines);
    }
}
