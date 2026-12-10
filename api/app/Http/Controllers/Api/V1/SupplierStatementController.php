<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Support\Purchasing;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SupplierStatementController extends Controller
{
    /**
     * Supplier statement
     *
     * Invoices and payments in date order with a running balance in paisa: positive is what we owe the supplier, negative is an
     * advance. `outstanding_paisa` is the unpaid part of the invoices, `advance_paisa` the unallocated part of the payments.
     */
    public function show(Supplier $supplier): JsonResponse
    {
        $invoices = DB::table('invoices')->where('supplier_id', $supplier->id)
            ->selectRaw("invoice_date as date, 'invoice' as type, number, id, total_paisa as amount, 1 as sort")->get();
        $payments = DB::table('payments')->where('supplier_id', $supplier->id)
            ->selectRaw("paid_on as date, case when reverses_id is null then 'payment' else 'reversal' end as type, number, id, -amount_paisa as amount, 2 as sort")->get();

        $balance = 0;
        $rows = $invoices->concat($payments)->sortBy([['date', 'asc'], ['sort', 'asc'], ['id', 'asc']])->values()->map(function ($row) use (&$balance): array {
            $balance += (int) $row->amount;

            return ['date' => $row->date, 'type' => $row->type, 'number' => $row->number, 'amount_paisa' => (int) $row->amount, 'balance_paisa' => $balance];
        });

        $billed = (int) $invoices->sum('amount');
        $allocated = (int) DB::table('payment_allocations as a')->join('invoices as i', 'i.id', '=', 'a.invoice_id')->where('i.supplier_id', $supplier->id)->sum('a.amount_paisa');
        $paid = -(int) $payments->sum('amount');

        return response()->json(['data' => [
            'supplier' => $supplier->name,
            'as_of' => Purchasing::today(),
            'rows' => $rows,
            'billed_paisa' => $billed,
            'paid_paisa' => $paid,
            'balance_paisa' => $balance,
            'outstanding_paisa' => $billed - $allocated,
            'advance_paisa' => $paid - $allocated,
        ]]);
    }
}
