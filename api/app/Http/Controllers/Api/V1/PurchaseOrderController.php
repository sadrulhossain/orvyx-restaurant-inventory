<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\MovePurchaseOrderRequest;
use App\Http\Requests\Api\V1\PurchaseOrderPrices;
use App\Http\Requests\Api\V1\StorePurchaseOrderRequest;
use App\Http\Requests\Api\V1\UpdatePurchaseOrderRequest;
use App\Http\Resources\Api\V1\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Support\ListQuery;
use App\Support\Purchasing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PurchaseOrderController extends Controller
{
    public const WITH = ['supplier', 'outlet', 'creator', 'lines.item.units.purchaseUnit'];

    /** List purchase orders */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PurchaseOrder::class);

        return PurchaseOrderResource::collection(ListQuery::apply(
            PurchaseOrder::query()->with(['supplier', 'outlet', 'creator']),
            $request,
            search: ['number'],
            sortable: ['number', 'status', 'ordered_on', 'created_at'],
            filters: [
                'status' => fn (Builder $q, string $status) => $q->where('status', $status),
                'supplier_id' => fn (Builder $q, string $id) => $q->where('supplier_id', (int) $id),
            ],
            default: '-created_at',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a purchase order with its lines and what was received */
    public function show(PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        Gate::authorize('view', $purchaseOrder);

        return new PurchaseOrderResource($purchaseOrder->load(self::WITH));
    }

    /**
     * Create a draft purchase order
     *
     * Quantities are in each item's purchase unit and prices are paisa per purchase unit. A line without `unit_price_paisa` takes the supplier's last price.
     */
    public function store(StorePurchaseOrderRequest $request): PurchaseOrderResource
    {
        $order = DB::transaction(function () use ($request): PurchaseOrder {
            $order = new PurchaseOrder($request->safe()->except('lines'));
            $order->ordered_on = $request->validated('ordered_on') ?? Purchasing::today();
            $order->created_by = $request->user()?->id;
            $order->save();
            Purchasing::number($order, 'PO');
            $order->lines()->createMany(PurchaseOrderPrices::fill($order->supplier_id, $request->validated('lines')));

            return $order;
        });

        return new PurchaseOrderResource($order->load(self::WITH));
    }

    /** Update a draft purchase order; `lines`, when sent, replace the old ones */
    public function update(UpdatePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        abort_unless($purchaseOrder->status === 'draft', 409, 'Only a draft can be edited.');

        DB::transaction(function () use ($request, $purchaseOrder): void {
            $purchaseOrder->update($request->safe()->except('lines'));

            if ($request->has('lines')) {
                $purchaseOrder->lines->each->delete();
                $purchaseOrder->lines()->createMany(PurchaseOrderPrices::fill($purchaseOrder->supplier_id, $request->validated('lines')));
            }
        });

        return new PurchaseOrderResource($purchaseOrder->refresh()->load(self::WITH));
    }

    /** Delete a draft purchase order */
    public function destroy(PurchaseOrder $purchaseOrder): Response
    {
        Gate::authorize('delete', $purchaseOrder);
        abort_unless($purchaseOrder->status === 'draft', 409, 'Only a draft can be deleted. Cancel it instead.');

        DB::transaction(function () use ($purchaseOrder): void {
            $purchaseOrder->lines->each->delete();
            $purchaseOrder->delete();
        });

        return response()->noContent();
    }

    /**
     * Move a purchase order along its flow
     *
     * `status` is submitted, approved, draft (send back), cancelled or closed. Approving and sending back need `purchase_orders.approve`.
     * Received statuses are set by receiving, never by hand.
     */
    public function move(MovePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        $to = $request->validated('status');
        abort_unless(Purchasing::canMove('purchase_order', $purchaseOrder->status, $to), 409, "A {$purchaseOrder->status} purchase order cannot become {$to}.");
        abort_if($to === 'cancelled' && $purchaseOrder->deliveries()->exists(), 409, 'Goods were already delivered. Close the order instead.');
        $purchaseOrder->update(['status' => $to]);

        return new PurchaseOrderResource($purchaseOrder->load(self::WITH));
    }
}
