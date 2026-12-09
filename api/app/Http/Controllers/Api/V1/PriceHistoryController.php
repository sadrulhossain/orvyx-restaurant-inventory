<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PriceHistoryResource;
use App\Models\PriceHistory;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PriceHistoryController extends Controller
{
    /** List the prices paid, newest first */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PriceHistory::class);

        return PriceHistoryResource::collection(ListQuery::apply(
            PriceHistory::query()->with(['item', 'supplier']),
            $request,
            sortable: ['recorded_on', 'price_paisa'],
            filters: [
                'item_id' => fn (Builder $q, string $id) => $q->where('item_id', (int) $id),
                'supplier_id' => fn (Builder $q, string $id) => $q->where('supplier_id', (int) $id),
            ],
            default: '-recorded_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }
}
