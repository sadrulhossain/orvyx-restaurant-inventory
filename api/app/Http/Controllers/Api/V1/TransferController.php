<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\MoveStockRequest;
use App\Http\Requests\Api\V1\StoreTransferRequest;
use App\Http\Requests\Api\V1\UpdateTransferRequest;
use App\Http\Resources\Api\V1\TransferResource;
use App\Models\StorageArea;
use App\Models\Transfer;
use App\Support\ListQuery;
use App\Support\Purchasing;
use App\Support\StockActions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class TransferController extends Controller
{
    private const WITH = ['fromArea.outlet', 'toArea.outlet', 'creator', 'lines.item.units.stockUnit'];

    /** List transfers */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Transfer::query()->with(['fromArea.outlet', 'toArea.outlet', 'creator']);

        if (! $request->user()->hasAllOutlets()) {
            $areas = StorageArea::query()->whereIn('outlet_id', $request->user()->outlets()->select('outlets.id'))->select('id');
            $query->where(fn (Builder $q) => $q->whereIn('from_area_id', $areas)->orWhereIn('to_area_id', $areas));
        }

        return TransferResource::collection(ListQuery::apply(
            $query,
            $request,
            search: ['number'],
            sortable: ['number', 'status', 'created_at'],
            filters: ['status' => fn (Builder $q, string $status) => $q->where('status', $status)],
            default: '-created_at',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a transfer with its lines */
    public function show(Request $request, Transfer $transfer): TransferResource
    {
        $this->reach($request, $transfer);

        return new TransferResource($transfer->load(self::WITH));
    }

    /**
     * Create a draft transfer
     *
     * Quantities are in each item's stock unit. A line without a lot takes the oldest expiry first when the transfer is sent.
     */
    public function store(StoreTransferRequest $request): TransferResource
    {
        $transfer = DB::transaction(function () use ($request): Transfer {
            $transfer = new Transfer($request->safe()->except('lines'));
            $transfer->created_by = $request->user()?->id;
            $transfer->save();
            Purchasing::number($transfer, 'TR');
            $transfer->lines()->createMany($request->validated('lines'));

            return $transfer;
        });

        return new TransferResource($transfer->load(self::WITH));
    }

    /** Update a draft transfer; `lines`, when sent, replace the old ones */
    public function update(UpdateTransferRequest $request, Transfer $transfer): TransferResource
    {
        abort_unless($transfer->status === 'draft', 409, 'Only a draft can be edited.');

        DB::transaction(function () use ($request, $transfer): void {
            $transfer->update($request->safe()->except('lines'));

            if ($request->has('lines')) {
                $transfer->lines->each->delete();
                $transfer->lines()->createMany($request->validated('lines'));
            }
        });

        return new TransferResource($transfer->refresh()->load(self::WITH));
    }

    /** Delete a draft transfer */
    public function destroy(Request $request, Transfer $transfer): Response
    {
        abort_unless($transfer->status === 'draft', 409, 'Only a draft can be deleted. Cancel it instead.');
        $this->reach($request, $transfer);

        DB::transaction(function () use ($transfer): void {
            $transfer->lines->each->delete();
            $transfer->delete();
        });

        return response()->noContent();
    }

    /**
     * Move a transfer along its flow
     *
     * `status` is sent (the stock leaves the source area, oldest expiry first), received (it arrives in the destination with the
     * same lots and costs) or cancelled (drafts only). Sending needs `transfers.update`, receiving `transfers.receive`.
     */
    public function move(MoveStockRequest $request, Transfer $transfer): TransferResource
    {
        $to = $request->validated('status');
        abort_unless(Purchasing::canMove('transfer', $transfer->status, $to), 409, "A {$transfer->status} transfer cannot become {$to}.");

        $transfer->loadMissing('fromArea', 'toArea');
        $area = $to === 'received' ? $transfer->toArea : $transfer->fromArea;
        abort_unless($request->user()->canAccessOutlet($area->outlet_id), 403, 'This transfer belongs to another outlet.');

        DB::transaction(match ($to) {
            'sent' => fn () => StockActions::send($transfer->load('lines'), $request->user()),
            'received' => fn () => StockActions::receiveTransfer($transfer, $request->user()),
            default => fn () => $transfer->forceFill(['status' => $to])->save(),
        });

        return new TransferResource($transfer->refresh()->load(self::WITH));
    }

    private function reach(Request $request, Transfer $transfer): void
    {
        $transfer->loadMissing('fromArea', 'toArea');
        abort_unless($request->user()->canAccessOutlet($transfer->fromArea->outlet_id) || $request->user()->canAccessOutlet($transfer->toArea->outlet_id), 403);
    }
}
