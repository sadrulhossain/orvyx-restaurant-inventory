<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AllocatePaymentRequest;
use App\Http\Requests\Api\V1\ReversePaymentRequest;
use App\Http\Requests\Api\V1\StorePaymentRequest;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Payment;
use App\Support\ListQuery;
use App\Support\Payments;
use App\Support\Purchasing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    private const WITH = ['supplier', 'creator', 'allocations.invoice'];

    /** List payments */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Payment::class);

        return PaymentResource::collection(ListQuery::apply(
            Payment::query()->with(['supplier', 'creator']),
            $request,
            search: ['number', 'reference'],
            sortable: ['number', 'paid_on', 'amount_paisa'],
            filters: [
                'supplier_id' => fn (Builder $q, string $id) => $q->where('supplier_id', (int) $id),
                'method' => fn (Builder $q, string $method) => $q->where('method', $method),
            ],
            default: '-paid_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a payment with its allocations */
    public function show(Payment $payment): PaymentResource
    {
        Gate::authorize('view', $payment);

        return new PaymentResource($payment->load(self::WITH));
    }

    /**
     * Record a payment to a supplier
     *
     * `allocations` (invoice and amount) settle that supplier's invoices, each up to what it still owes; the part not allocated is an
     * advance and can be allocated later. Proof of payment is attached through the attachments endpoints (type `payment`).
     */
    public function store(StorePaymentRequest $request): PaymentResource
    {
        $payment = DB::transaction(function () use ($request): Payment {
            $payment = new Payment($request->safe()->except('allocations'));
            $payment->created_by = $request->user()?->id;
            $payment->save();
            Purchasing::number($payment, 'PAY');

            if ($request->has('allocations')) {
                Payments::allocate($payment, $request->validated('allocations'));
            }

            return $payment;
        });

        return new PaymentResource($payment->load(self::WITH));
    }

    /** Allocate what is left of a payment (its advance) to the supplier's invoices */
    public function allocate(AllocatePaymentRequest $request, Payment $payment): PaymentResource
    {
        Payments::allocate($payment, $request->validated('allocations'));

        return new PaymentResource($payment->refresh()->load(self::WITH));
    }

    /** Reverse a payment: a negative payment is recorded that takes back its allocations. A payment is reversed once. */
    public function reverse(ReversePaymentRequest $request, Payment $payment): PaymentResource
    {
        $reversal = Payments::reverse($payment, $request->validated('reason'), $request->user());

        return new PaymentResource($reversal->load(self::WITH));
    }
}
