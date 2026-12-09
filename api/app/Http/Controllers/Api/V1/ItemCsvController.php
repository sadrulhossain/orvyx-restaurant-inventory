<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Unit;
use App\Rules\ItemFactor;
use App\Support\CatalogRule;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\ItemList;
use App\Support\ItemUnits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemCsvController extends Controller
{
    private const COLUMNS = ['code', 'name', 'category', 'type', 'purchase_unit', 'stock_unit', 'recipe_unit', 'stock_per_purchase', 'recipe_per_stock'];

    /** Export items as CSV (same search, sort and filters as the list; the columns of the import) */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Item::class);

        return Csv::download('items.csv', self::COLUMNS, ItemList::query($request)->lazy()->map(fn (Item $item) => [
            $item->code,
            $item->name,
            $item->category?->name,
            $item->type,
            $item->units?->purchaseUnit?->symbol,
            $item->units?->stockUnit?->symbol,
            $item->units?->recipeUnit?->symbol,
            $item->units === null ? null : ItemUnits::plain((string) $item->units->stock_per_purchase),
            $item->units === null ? null : ItemUnits::plain((string) $item->units->recipe_per_stock),
        ]));
    }

    /**
     * Import items from CSV
     *
     * Units are named by symbol, the category by name, the type by key. A blank factor uses the unit conversion.
     * All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', Item::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];

        /** @var array<string, int> $units */
        $units = Unit::query()->pluck('id', 'symbol')->all();
        $categories = ItemCategory::query()->pluck('id', 'name');
        $unit = ['required', 'string', Rule::in(array_keys($units))];
        $factor = ['nullable', 'decimal:0,6', 'gt:0', 'max:999999999'];

        $report = CsvImport::run($file, [
            'code' => ['required', 'string', 'max:40', 'unique:items,code'],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', Rule::in($categories->keys()->all())],
            'type' => ['required', 'string', CatalogRule::in('item_type')],
            'purchase_unit' => $unit,
            'stock_unit' => $unit,
            'recipe_unit' => $unit,
            'stock_per_purchase' => [...$factor, new ItemFactor('purchase_unit', 'stock_unit', $units)],
            'recipe_per_stock' => [...$factor, new ItemFactor('stock_unit', 'recipe_unit', $units)],
        ], function (array $row) use ($units, $categories): void {
            $item = Item::query()->create([
                'code' => $row['code'],
                'name' => $row['name'],
                'item_category_id' => $row['category'] === null ? null : $categories[$row['category']],
                'type' => $row['type'],
            ]);
            ItemUnits::save($item, [
                'purchase_unit_id' => $units[$row['purchase_unit']],
                'stock_unit_id' => $units[$row['stock_unit']],
                'recipe_unit_id' => $units[$row['recipe_unit']],
                'stock_per_purchase' => $row['stock_per_purchase'],
                'recipe_per_stock' => $row['recipe_per_stock'],
            ]);
        }, unique: ['code']);

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
