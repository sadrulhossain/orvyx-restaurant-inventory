<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\MoveStockRequest;
use App\Http\Requests\Api\V1\StoreIssueRequest;
use App\Http\Requests\Api\V1\UpdateIssueRequest;
use App\Http\Resources\Api\V1\IssueRequestResource;
use App\Models\IssueRequest;
use App\Models\StorageArea;
use App\Support\ListQuery;
use App\Support\Purchasing;
use App\Support\Stock;
use App\Support\StockActions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class IssueRequestController extends Controller
{
    private const WITH = ['outlet', 'storageArea', 'creator', 'lines.item.units.stockUnit'];

    /** List issue requests */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = IssueRequest::query()->with(['outlet', 'storageArea', 'creator']);
        Stock::reachable($query, $request->user());

        return IssueRequestResource::collection(ListQuery::apply(
            $query,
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

    /** Show an issue request with its lines */
    public function show(Request $request, IssueRequest $issueRequest): IssueRequestResource
    {
        $this->reach($request, $issueRequest);

        return new IssueRequestResource($issueRequest->load(self::WITH));
    }

    /** Create a draft request for stock from a storage area. Quantities are in each item's stock unit. */
    public function store(StoreIssueRequest $request): IssueRequestResource
    {
        $issue = DB::transaction(function () use ($request): IssueRequest {
            $issue = new IssueRequest($request->safe()->except('lines'));
            $issue->outlet_id = StorageArea::query()->whereKey($request->validated('storage_area_id'))->value('outlet_id');
            $issue->created_by = $request->user()?->id;
            $issue->save();
            Purchasing::number($issue, 'IR');
            $issue->lines()->createMany($request->validated('lines'));

            return $issue;
        });

        return new IssueRequestResource($issue->load(self::WITH));
    }

    /** Update a draft request; `lines`, when sent, replace the old ones */
    public function update(UpdateIssueRequest $request, IssueRequest $issueRequest): IssueRequestResource
    {
        abort_unless($issueRequest->status === 'draft', 409, 'Only a draft can be edited.');
        $this->reach($request, $issueRequest);

        DB::transaction(function () use ($request, $issueRequest): void {
            $issueRequest->update($request->safe()->except('lines'));

            if ($request->has('storage_area_id')) {
                $issueRequest->forceFill(['outlet_id' => StorageArea::query()->whereKey($request->validated('storage_area_id'))->value('outlet_id')])->save();
            }

            if ($request->has('lines')) {
                $issueRequest->lines->each->delete();
                $issueRequest->lines()->createMany($request->validated('lines'));
            }
        });

        return new IssueRequestResource($issueRequest->refresh()->load(self::WITH));
    }

    /** Delete a draft request */
    public function destroy(Request $request, IssueRequest $issueRequest): Response
    {
        abort_unless($issueRequest->status === 'draft', 409, 'Only a draft can be deleted. Cancel it instead.');
        $this->reach($request, $issueRequest);

        DB::transaction(function () use ($issueRequest): void {
            $issueRequest->lines->each->delete();
            $issueRequest->delete();
        });

        return response()->noContent();
    }

    /**
     * Move an issue request along its flow
     *
     * `status` is submitted, approved, rejected, cancelled or issued. Approving and rejecting need `issue_requests.approve`;
     * issuing (stock leaves the area, oldest expiry first) needs `issue_requests.issue` and is refused when stock is short.
     */
    public function move(MoveStockRequest $request, IssueRequest $issueRequest): IssueRequestResource
    {
        $to = $request->validated('status');
        abort_unless(Purchasing::canMove('issue_request', $issueRequest->status, $to), 409, "A {$issueRequest->status} request cannot become {$to}.");
        $this->reach($request, $issueRequest);

        if ($to === 'issued') {
            DB::transaction(fn () => StockActions::issue($issueRequest->load('lines'), $request->user()));
        } else {
            $issueRequest->forceFill(['status' => $to])->save();
        }

        return new IssueRequestResource($issueRequest->refresh()->load(self::WITH));
    }

    private function reach(Request $request, IssueRequest $issueRequest): void
    {
        abort_unless($request->user()->canAccessOutlet($issueRequest->outlet_id), 403, 'This request belongs to another outlet.');
    }
}
