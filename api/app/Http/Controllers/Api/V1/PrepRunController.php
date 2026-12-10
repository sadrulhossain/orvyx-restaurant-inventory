<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePrepRunRequest;
use App\Http\Resources\Api\V1\PrepRunResource;
use App\Models\PrepRun;
use App\Models\Recipe;
use App\Models\StorageArea;
use App\Support\ListQuery;
use App\Support\Purchasing;
use App\Support\Stock;
use App\Support\StockActions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class PrepRunController extends Controller
{
    private const WITH = ['recipe.outputItem', 'outlet', 'storageArea', 'lot', 'creator'];

    /** List prep runs */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = PrepRun::query()->with(self::WITH);
        Stock::reachable($query, $request->user());

        return PrepRunResource::collection(ListQuery::apply(
            $query,
            $request,
            search: ['number'],
            sortable: ['number', 'prepared_on'],
            default: '-prepared_on',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a prep run */
    public function show(Request $request, PrepRun $prepRun): PrepRunResource
    {
        abort_unless($request->user()->canAccessOutlet($prepRun->outlet_id), 403);

        return new PrepRunResource($prepRun->load(self::WITH));
    }

    /**
     * Record a prep run of a sub-recipe
     *
     * `batches` is how many times the recipe was made. Its ingredients (with trim loss, oldest expiry first) leave the storage area
     * and the made item arrives as a new lot costed from what was used. Refused when an ingredient is short.
     */
    public function store(StorePrepRunRequest $request): PrepRunResource
    {
        $run = DB::transaction(function () use ($request): PrepRun {
            $recipe = Recipe::query()->findOrFail($request->validated('recipe_id'));
            $run = new PrepRun($request->safe()->all());
            $run->outlet_id = StorageArea::query()->whereKey($request->validated('storage_area_id'))->value('outlet_id');
            $run->output_quantity = 0;
            $run->created_by = $request->user()?->id;
            $run->save();
            Purchasing::number($run, 'PRP');
            StockActions::prep($run, $recipe, $request->user());

            return $run;
        });

        return new PrepRunResource($run->load(self::WITH));
    }
}
