<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ItemCategory;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\ItemCategoryList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemCategoryCsvController extends Controller
{
    /** Export item categories as CSV */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', ItemCategory::class);

        return Csv::download('item_categories.csv', ['name'], ItemCategoryList::query($request)->lazy()->map(fn (ItemCategory $c) => [$c->name]));
    }

    /**
     * Import item categories from CSV
     *
     * Column `name`. All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', ItemCategory::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];

        $report = CsvImport::run($file, [
            'name' => ['required', 'string', 'max:120', 'unique:item_categories,name'],
        ], fn (array $row) => ItemCategory::query()->create($row), unique: ['name']);

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
