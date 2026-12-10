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
            Invoice::query()->with(['supplier', 'delivery'])->withSum('allocations', 'amount_paisa'),
            $request,
            search: ['number'],
            sortable: ['number', 'invoice_date', 'total_paisa'],
            filters: [
                'supplier_id' => fn (Builder $q, string $id) => $q->where('supplier_id', (int) $id),
                'payment_status' => fn (Builder $q, string $status) => match ($status) {
                    'unpaid' => $q->whereRaw('coalesce((select sum(amount_paisa) from payment_allocations where invoice_id = invoices.id), 0) <= 0'),
                    'partly_paid' => $q->whereRaw('coalesce((select sum(amount_paisa) from payment_allocations where invoice_id = invoices.id), 0) between 1 and invoices.total_paisa - 1'),
                    'paid' => $q->whereRaw('coalesce((select sum(amount_paisa) from payment_allocations where invoice_id = invoices.id), 0) >= invoices.total_paisa'),
                    default => $q,
                },
            ],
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
