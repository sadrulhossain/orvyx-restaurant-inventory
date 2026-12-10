<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\MoveStocktakeRequest;
use App\Http\Requests\Api\V1\StoreStocktakeRequest;
use App\Http\Resources\Api\V1\StocktakeResource;
use App\Models\Stocktake;
use App\Models\StorageArea;
use App\Support\ListQuery;
use App\Support\Purchasing;
use App\Support\Stock;
use App\Support\Stocktakes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class StocktakeController extends Controller
{
    private const WITH = ['outlet', 'storageArea', 'creator', 'decider'];

    /** List stocktakes */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Stocktake::query()->with(self::WITH)->withCount('lines');
        Stock::reachable($query, $request->user());

        return StocktakeResource::collection(ListQuery::apply(
            $query,
            $request,
            search: ['number'],
            sortable: ['number', 'status', 'counted_on'],
            filters: ['status' => fn (Builder $q, string $status) => $q->where('status', $status)],
            default: '-counted_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show one stocktake */
    public function show(Request $request, Stocktake $stocktake): StocktakeResource
    {
        abort_unless($request->user()->canAccessOutlet($stocktake->outlet_id), 403, 'This stocktake belongs to another outlet.');

        return new StocktakeResource($stocktake->load(self::WITH));
    }

    /**
     * Start a stocktake of one storage area
     *
     * One blank line is made for each item the area holds. Count them with the lines endpoints; the system quantity stays
     * hidden until the count is submitted.
     */
    public function store(StoreStocktakeRequest $request): StocktakeResource
    {
        $stocktake = DB::transaction(function () use ($request): Stocktake {
            $stocktake = new Stocktake($request->safe()->all());
            $stocktake->outlet_id = StorageArea::query()->whereKey($request->validated('storage_area_id'))->value('outlet_id');
            $stocktake->created_by = $request->user()?->id;
            $stocktake->save();
            Purchasing::number($stocktake, 'STK');
            Stocktakes::start($stocktake);

            return $stocktake;
        });

        return new StocktakeResource($stocktake->load(self::WITH));
    }

    /**
     * Submit, recount, approve or cancel a stocktake
     *
     * Submitting needs every line counted. Approving reads the stock again and posts the difference to the ledger.
     */
    public function move(MoveStocktakeRequest $request, Stocktake $stocktake): StocktakeResource
    {
        $to = $request->validated('status');
        abort_unless(Purchasing::canMove('stocktake', $stocktake->status, $to), 409, "A {$stocktake->status} stocktake cannot become {$to}.");
        abort_unless($request->user()->canAccessOutlet($stocktake->outlet_id), 403, 'This stocktake belongs to another outlet.');

        DB::transaction(function () use ($request, $stocktake, $to): void {
            $stocktake->forceFill(['status' => $to])->save();

            if ($to === 'submitted') {
                Stocktakes::submit($stocktake);
            }

            if ($to === 'approved') {
                $stocktake->forceFill(['decided_by' => $request->user()?->id])->save();
                Stocktakes::approve($stocktake, $request->user());
            }
        });

        return new StocktakeResource($stocktake->refresh()->load(self::WITH));
    }
}
