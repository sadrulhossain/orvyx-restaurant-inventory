<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\SupplierList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierCsvController extends Controller
{
    private const COLUMNS = ['name', 'contact_person', 'phone', 'email', 'address'];

    /** Export suppliers as CSV (same search, sort and filters as the list) */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Supplier::class);

        return Csv::download('suppliers.csv', self::COLUMNS, SupplierList::query($request)->lazy()->map(
            fn (Supplier $s) => [$s->name, $s->contact_person, $s->phone, $s->email, $s->address],
        ));
    }

    /**
     * Import suppliers from CSV
     *
     * Columns `name`, `contact_person`, `phone`, `email`, `address`. All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', Supplier::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];

        $report = CsvImport::run($file, [
            'name' => ['required', 'string', 'max:160', 'unique:suppliers,name'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ], fn (array $row) => Supplier::query()->create($row), unique: ['name']);

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
