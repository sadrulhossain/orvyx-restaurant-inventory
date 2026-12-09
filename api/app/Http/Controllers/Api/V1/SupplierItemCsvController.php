<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\SupplierItem;
use App\Rules\NewSupplierItem;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\SupplierItemList;
use Brick\Math\BigDecimal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierItemCsvController extends Controller
{
    private const COLUMNS = ['supplier', 'item_code', 'supplier_code', 'last_price'];

    /** Export supplier items as CSV (`last_price` in taka per purchase unit) */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', SupplierItem::class);

        return Csv::download('supplier_items.csv', self::COLUMNS, SupplierItemList::query($request)->lazy()->map(fn (SupplierItem $row) => [
            $row->supplier?->name,
            $row->item?->code,
            $row->supplier_code,
            $row->last_price_paisa === null ? null : sprintf('%d.%02d', intdiv($row->last_price_paisa, 100), $row->last_price_paisa % 100),
        ]));
    }

    /**
     * Import supplier items from CSV
     *
     * Columns `supplier` (name), `item_code`, `supplier_code`, `last_price` (taka per purchase unit).
     * All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', SupplierItem::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];

        $report = CsvImport::run($file, [
            'supplier' => ['required', 'string', 'exists:suppliers,name'],
            'item_code' => ['required', 'string', 'exists:items,code', new NewSupplierItem],
            'supplier_code' => ['nullable', 'string', 'max:60'],
            'last_price' => ['nullable', 'decimal:0,2', 'min:0', 'max:999999999'],
        ], fn (array $row) => SupplierItem::query()->create([
            'supplier_id' => Supplier::query()->where('name', $row['supplier'])->value('id'),
            'item_id' => Item::query()->where('code', $row['item_code'])->value('id'),
            'supplier_code' => $row['supplier_code'],
            'last_price_paisa' => $row['last_price'] === null ? null : BigDecimal::of((string) $row['last_price'])->multipliedBy(100)->toBigInteger()->toInt(),
        ]));

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
