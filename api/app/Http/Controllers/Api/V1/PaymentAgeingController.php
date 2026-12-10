<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Purchasing;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentAgeingController extends Controller
{
    /**
     * Supplier ageing
     *
     * What is still unpaid per supplier, by days since the invoice date (0-30, 31-60, 61-90, over 90), as of today (Asia/Dhaka),
     * with the supplier's advance (unallocated payments) alongside.
     */
    public function index(): JsonResponse
    {
        $today = Purchasing::today();
        $rows = DB::table('invoices as i')->join('suppliers as s', 's.id', '=', 'i.supplier_id')
            ->selectRaw('i.supplier_id, s.name as supplier, i.invoice_date, i.total_paisa - coalesce((select sum(amount_paisa) from payment_allocations where invoice_id = i.id), 0) as owed')
            ->get()->filter(fn ($r) => $r->owed > 0);

        $advances = DB::table('payments as p')->where('p.amount_paisa', '>', 0)
            ->selectRaw('p.supplier_id, sum(p.amount_paisa - coalesce((select sum(amount_paisa) from payment_allocations where payment_id = p.id), 0)) as advance')
            ->groupBy('p.supplier_id')->pluck('advance', 'supplier_id');

        $out = [];

        foreach ($rows as $row) {
            $days = (int) Carbon::parse($row->invoice_date)->diffInDays(Carbon::parse($today), false);
            $bucket = $days <= 30 ? 'days_0_30' : ($days <= 60 ? 'days_31_60' : ($days <= 90 ? 'days_61_90' : 'days_over_90'));
            $out[$row->supplier_id] ??= ['id' => $row->supplier_id, 'supplier' => $row->supplier, 'days_0_30' => 0, 'days_31_60' => 0, 'days_61_90' => 0, 'days_over_90' => 0, 'outstanding_paisa' => 0];
            $out[$row->supplier_id][$bucket] += (int) $row->owed;
            $out[$row->supplier_id]['outstanding_paisa'] += (int) $row->owed;
        }

        $data = collect($out)->map(fn (array $r) => [...$r, 'advance_paisa' => (int) ($advances[$r['id']] ?? 0)])->sortBy('supplier')->values();

        return response()->json(['data' => $data, 'as_of' => $today]);
    }
}
