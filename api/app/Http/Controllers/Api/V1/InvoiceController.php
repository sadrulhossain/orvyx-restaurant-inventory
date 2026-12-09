<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Models\Invoice;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class InvoiceController extends Controller
{
    /** List supplier invoices (checked in with deliveries) */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Invoice::class);

        return InvoiceResource::collection(ListQuery::apply(
            Invoice::query()->with(['supplier', 'delivery']),
            $request,
            search: ['number'],
            sortable: ['number', 'invoice_date', 'total_paisa'],
            filters: ['supplier_id' => fn (Builder $q, string $id) => $q->where('supplier_id', (int) $id)],
            default: '-invoice_date',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show an invoice */
    public function show(Invoice $invoice): InvoiceResource
    {
        Gate::authorize('view', $invoice);

        return new InvoiceResource($invoice->load(['supplier', 'delivery']));
    }
}
