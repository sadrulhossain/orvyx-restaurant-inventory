<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\SalesImportResource;
use App\Models\MenuItem;
use App\Models\SalesImport;
use App\Support\CsvImport;
use App\Support\ListQuery;
use App\Support\Purchasing;
use App\Support\Stock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalesImportController extends Controller
{
    /** List sales imports */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = SalesImport::query()->with(['outlet', 'creator'])->withCount('lines');
        Stock::reachable($query, $request->user());

        return SalesImportResource::collection(ListQuery::apply(
            $query,
            $request,
            search: ['number'],
            sortable: ['number', 'sales_on'],
            default: '-sales_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show one import with its lines */
    public function show(Request $request, SalesImport $salesImport): SalesImportResource
    {
        abort_unless($request->user()->canAccessOutlet($salesImport->outlet_id), 403, 'This import belongs to another outlet.');

        return new SalesImportResource($salesImport->load(['outlet', 'creator', 'lines.menuItem'])->loadCount('lines'));
    }

    /**
     * Import one day of sales for an outlet
     *
     * Send the CSV as a `file`, or its text as `csv`. Columns: `menu_item` (the menu item code) and `quantity` sold. An outlet
     * has one import per day; delete it to import again. All or nothing: `errors` lists each bad line.
     */
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'outlet_id' => ['required', 'integer', Rule::exists('outlets', 'id')],
            'sales_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Purchasing::today()],
            'file' => ['required_without:csv', 'file', 'extensions:csv', 'max:1024'],
            'csv' => ['required_without:file', 'string', 'max:200000'],
        ]);
        abort_unless($request->user()->canAccessOutlet((int) $input['outlet_id']), 403, 'You cannot import sales for another outlet.');
        abort_if(SalesImport::query()->where('outlet_id', $input['outlet_id'])->where('sales_on', $input['sales_on'])->exists(), 422, 'Sales for this outlet and day are already imported.');

        $file = $request->file('file') ?? $this->tempFile((string) $input['csv']);
        $menu = MenuItem::query()->pluck('id', 'code');
        $import = null;

        DB::beginTransaction();
        $import = new SalesImport(['outlet_id' => $input['outlet_id'], 'sales_on' => $input['sales_on']]);
        $import->forceFill(['created_by' => $request->user()?->id])->save();
        Purchasing::number($import, 'SAL');

        $report = CsvImport::run($file, [
            'menu_item' => ['required', 'string', Rule::in($menu->keys()->all())],
            'quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:9999999'],
        ], function (array $row) use ($import, $menu): void {
            $import->lines()->create(['menu_item_id' => $menu[$row['menu_item']], 'quantity' => $row['quantity']]);
        }, unique: ['menu_item']);

        $report['errors'] === [] ? DB::commit() : DB::rollBack();

        return response()->json(['data' => $report + ['id' => $report['errors'] === [] ? $import->id : null]], $report['errors'] === [] ? 201 : 422);
    }

    /** Delete a sales import (so the day can be imported again) */
    public function destroy(Request $request, SalesImport $salesImport): JsonResponse
    {
        abort_unless($request->user()->canAccessOutlet($salesImport->outlet_id), 403, 'This import belongs to another outlet.');
        $salesImport->delete();

        return response()->json(null, 204);
    }

    private function tempFile(string $csv): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'sales');
        file_put_contents($path, $csv);

        return new UploadedFile($path, 'sales.csv', 'text/csv', null, true);
    }
}
