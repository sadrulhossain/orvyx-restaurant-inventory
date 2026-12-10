<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\MoveStockRequest;
use App\Http\Requests\Api\V1\StoreAdjustmentRequest;
use App\Http\Resources\Api\V1\AdjustmentResource;
use App\Models\Adjustment;
use App\Models\StorageArea;
use App\Support\ListQuery;
use App\Support\Purchasing;
use App\Support\Stock;
use App\Support\StockActions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AdjustmentController extends Controller
{
    private const WITH = ['outlet', 'storageArea', 'item.units.stockUnit', 'lot', 'creator', 'decider'];

    /** List stock adjustments */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Adjustment::query()->with(self::WITH);
        Stock::reachable($query, $request->user());

        return AdjustmentResource::collection(ListQuery::apply(
            $query,
            $request,
            search: ['number'],
            sortable: ['number', 'status', 'adjusted_on'],
            filters: ['status' => fn (Builder $q, string $status) => $q->where('status', $status)],
            default: '-adjusted_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /**
     * Propose a stock adjustment
     *
     * `quantity` is signed (negative takes stock out). Nothing reaches the ledger until the adjustment is approved.
     */
    public function store(StoreAdjustmentRequest $request): AdjustmentResource
    {
        $adjustment = DB::transaction(function () use ($request): Adjustment {
            $adjustment = new Adjustment($request->safe()->all());
            $adjustment->outlet_id = StorageArea::query()->whereKey($request->validated('storage_area_id'))->value('outlet_id');
            $adjustment->created_by = $request->user()?->id;
            $adjustment->save();
            Purchasing::number($adjustment, 'ADJ');

            return $adjustment;
        });

        return new AdjustmentResource($adjustment->load(self::WITH));
    }

    /** Approve (writes the ledger entry; refused when a loss exceeds the stock) or reject a stock adjustment */
    public function move(MoveStockRequest $request, Adjustment $adjustment): AdjustmentResource
    {
        $to = $request->validated('status');
        abort_unless(Purchasing::canMove('adjustment', $adjustment->status, $to), 409, "A {$adjustment->status} adjustment cannot become {$to}.");
        abort_unless($request->user()->canAccessOutlet($adjustment->outlet_id), 403, 'This adjustment belongs to another outlet.');

        DB::transaction(function () use ($request, $adjustment, $to): void {
            $adjustment->forceFill(['status' => $to, 'decided_by' => $request->user()?->id])->save();

            if ($to === 'approved') {
                StockActions::adjust($adjustment, $request->user());
            }
        });

        return new AdjustmentResource($adjustment->refresh()->load(self::WITH));
    }
}
