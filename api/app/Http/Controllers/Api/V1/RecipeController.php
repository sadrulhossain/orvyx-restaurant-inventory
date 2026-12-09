<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRecipeRequest;
use App\Http\Requests\Api\V1\UpdateRecipeRequest;
use App\Http\Resources\Api\V1\RecipeResource;
use App\Models\Recipe;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RecipeController extends Controller
{
    private const WITH = ['outputItem.units.recipeUnit'];

    /**
     * List recipes
     *
     * `kind` is `dish` or `sub_recipe`. Costs are calculated from current supplier prices.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Recipe::class);

        return RecipeResource::collection(ListQuery::apply(
            Recipe::query()->with(self::WITH),
            $request,
            search: ['name'],
            sortable: ['name'],
            filters: [
                'kind' => fn (Builder $q, string $kind) => $kind === 'dish' ? $q->whereNull('output_item_id') : $q->whereNotNull('output_item_id'),
                'active' => fn (Builder $q, string $active) => $q->where('active', $active === '1'),
            ],
            default: 'name',
        )->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a recipe */
    public function show(Recipe $recipe): RecipeResource
    {
        Gate::authorize('view', $recipe);

        return new RecipeResource($recipe->load(self::WITH));
    }

    /**
     * Create a recipe
     *
     * With `output_item_id` (a prepared item) it is a sub-recipe and `yield_quantity` is in that item's recipe unit; without, a dish and the yield is portions.
     */
    public function store(StoreRecipeRequest $request): RecipeResource
    {
        return new RecipeResource(Recipe::query()->create($request->validated())->load(self::WITH));
    }

    /** Update a recipe */
    public function update(UpdateRecipeRequest $request, Recipe $recipe): RecipeResource
    {
        $recipe->update($request->validated());

        return new RecipeResource($recipe->load(self::WITH));
    }

    /** Delete a recipe and its lines */
    public function destroy(Recipe $recipe): Response
    {
        Gate::authorize('delete', $recipe);
        abort_if($recipe->menuItems()->exists(), 409, 'Menu items sell this recipe.');
        abort_if($recipe->outputItem?->recipeLines()->exists(), 409, 'Other recipes use the item this recipe makes.');

        // Lines go one by one so each deletion is audited.
        DB::transaction(function () use ($recipe): void {
            $recipe->lines->each->delete();
            $recipe->delete();
        });

        return response()->noContent();
    }
}
