<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\MoveRequisitionRequest;
use App\Http\Requests\Api\V1\OrderRequisitionRequest;
use App\Http\Requests\Api\V1\PurchaseOrderPrices;
use App\Http\Requests\Api\V1\StoreRequisitionRequest;
use App\Http\Requests\Api\V1\UpdateRequisitionRequest;
use App\Http\Resources\Api\V1\PurchaseOrderResource;
use App\Http\Resources\Api\V1\RequisitionResource;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Support\ListQuery;
use App\Support\Purchasing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RequisitionController extends Controller
{
    private const WITH = ['outlet', 'creator', 'lines.item.units.purchaseUnit', 'purchaseOrder'];

    /** List requisitions */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Requisition::class);

        return RequisitionResource::collection(ListQuery::apply(
            Requisition::query()->with(['outlet', 'creator']),
            $request,
            search: ['number'],
            sortable: ['number', 'status', 'needed_on', 'created_at'],
            filters: [
                'status' => fn (Builder $q, string $status) => $q->where('status', $status),
                'outlet_id' => fn (Builder $q, string $id) => $q->where('outlet_id', (int) $id),
            ],
            default: '-created_at',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a requisition with its lines */
    public function show(Requisition $requisition): RequisitionResource
    {
        Gate::authorize('view', $requisition);

        return new RequisitionResource($requisition->load(self::WITH));
    }

    /** Create a draft requisition. Quantities are in each item's purchase unit. */
    public function store(StoreRequisitionRequest $request): RequisitionResource
    {
        $requisition = DB::transaction(function () use ($request): Requisition {
            $requisition = new Requisition($request->safe()->except('lines'));
            $requisition->created_by = $request->user()?->id;
            $requisition->save();
            Purchasing::number($requisition, 'PR');
            $requisition->lines()->createMany($request->validated('lines'));

            return $requisition;
        });

        return new RequisitionResource($requisition->load(self::WITH));
    }

    /** Update a draft requisition; `lines`, when sent, replace the old ones */
    public function update(UpdateRequisitionRequest $request, Requisition $requisition): RequisitionResource
    {
        abort_unless($requisition->status === 'draft', 409, 'Only a draft can be edited.');

        DB::transaction(function () use ($request, $requisition): void {
            $requisition->update($request->safe()->except('lines'));

            if ($request->has('lines')) {
                $requisition->lines->each->delete();
                $requisition->lines()->createMany($request->validated('lines'));
            }
        });

        return new RequisitionResource($requisition->refresh()->load(self::WITH));
    }

    /** Delete a draft requisition */
    public function destroy(Requisition $requisition): Response
    {
        Gate::authorize('delete', $requisition);
        abort_unless($requisition->status === 'draft', 409, 'Only a draft can be deleted. Cancel it instead.');

        DB::transaction(function () use ($requisition): void {
            $requisition->lines->each->delete();
            $requisition->delete();
        });

        return response()->noContent();
    }

    /**
     * Move a requisition along its flow
     *
     * `status` is submitted, approved, rejected or cancelled. Approving and rejecting need `requisitions.approve`.
     */
    public function move(MoveRequisitionRequest $request, Requisition $requisition): RequisitionResource
    {
        $to = $request->validated('status');
        abort_unless(Purchasing::canMove('requisition', $requisition->status, $to), 409, "A {$requisition->status} requisition cannot become {$to}.");
        $requisition->update(['status' => $to]);

        return new RequisitionResource($requisition->load(self::WITH));
    }

    /**
     * Turn an approved requisition into a draft purchase order
     *
     * Lines without a price take the supplier's last price; an item the supplier has no price for is refused.
     */
    public function order(OrderRequisitionRequest $request, Requisition $requisition): PurchaseOrderResource
    {
        abort_unless($requisition->status === 'approved', 409, 'Only an approved requisition can be ordered.');

        $lines = array_map(fn ($line) => ['item_id' => $line->item_id, 'quantity' => (string) $line->quantity], $requisition->lines->all());
        $supplierId = (int) $request->validated('supplier_id');

        $missing = collect($lines)->filter(fn ($line) => ! DB::table('supplier_items')->where('supplier_id', $supplierId)->where('item_id', $line['item_id'])->whereNotNull('last_price_paisa')->exists());
        abort_if($missing->isNotEmpty(), 422, 'The supplier has no price for every item. Create the order by hand and enter prices.');

        $order = DB::transaction(function () use ($request, $requisition, $lines, $supplierId): PurchaseOrder {
            $order = new PurchaseOrder([
                'supplier_id' => $supplierId, 'outlet_id' => $requisition->outlet_id, 'ordered_on' => Purchasing::today(),
                'expected_on' => $request->validated('expected_on') ?? $requisition->needed_on,
            ]);
            $order->requisition_id = $requisition->id;
            $order->created_by = $request->user()?->id;
            $order->save();
            Purchasing::number($order, 'PO');
            $order->lines()->createMany(PurchaseOrderPrices::fill($supplierId, $lines));
            $requisition->update(['status' => 'ordered']);

            return $order;
        });

        return new PurchaseOrderResource($order->load(PurchaseOrderController::WITH));
    }
}
