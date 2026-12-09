<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDeliveryRequest;
use App\Http\Resources\Api\V1\DeliveryResource;
use App\Models\Delivery;
use App\Models\PurchaseOrder;
use App\Support\ListQuery;
use App\Support\Purchasing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DeliveryController extends Controller
{
    private const WITH = ['purchaseOrder.supplier', 'receiver', 'invoice', 'lines.poLine.item'];

    /** List deliveries */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Delivery::class);

        return DeliveryResource::collection(ListQuery::apply(
            Delivery::query()->with(['purchaseOrder.supplier', 'receiver', 'invoice']),
            $request,
            search: ['number'],
            sortable: ['number', 'received_on'],
            default: '-received_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a delivery with its lines */
    public function show(Delivery $delivery): DeliveryResource
    {
        Gate::authorize('view', $delivery);

        return new DeliveryResource($delivery->load(self::WITH));
    }

    /**
     * Receive goods against an approved purchase order
     *
     * Per line: `quantity_accepted` counts against the order, `quantity_rejected` (with a reason) does not. Accepted lines record the price paid
     * (`unit_price_paisa`, default the order price) as the supplier's last price and in price history, and an optional `invoice` is checked in.
     * A price change beyond the `price_alert_percent` setting notifies purchasing.
     */
    public function store(StoreDeliveryRequest $request, PurchaseOrder $purchaseOrder): DeliveryResource
    {
        $delivery = Purchasing::receive($purchaseOrder, $request->validated(), $request->user());

        return new DeliveryResource($delivery->load(self::WITH));
    }
}
