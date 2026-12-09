<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRecipeLineRequest;
use App\Http\Requests\Api\V1\UpdateRecipeLineRequest;
use App\Http\Resources\Api\V1\RecipeLineResource;
use App\Models\Recipe;
use App\Models\RecipeLine;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class RecipeLineController extends Controller
{
    private const WITH = ['item.units.recipeUnit'];

    /** List the lines of a recipe */
    public function index(Request $request, Recipe $recipe): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', RecipeLine::class);

        return RecipeLineResource::collection(
            $recipe->lines()->with(self::WITH)->orderBy('id')->paginate(ListQuery::perPage($request, 100))->withQueryString(),
        );
    }

    /** Show a line */
    public function show(Recipe $recipe, RecipeLine $line): RecipeLineResource
    {
        Gate::authorize('view', $line);

        return new RecipeLineResource($line->load(self::WITH));
    }

    /**
     * Add a line to a recipe
     *
     * `quantity` is the usable amount in the item's recipe unit; `trim_loss_percent` is what is lost preparing it. The item may be a prepared item made by another recipe, never by this one.
     */
    public function store(StoreRecipeLineRequest $request, Recipe $recipe): RecipeLineResource
    {
        $line = $recipe->lines()->create($request->validated());

        return new RecipeLineResource($line->load(self::WITH));
    }

    /** Update a line */
    public function update(UpdateRecipeLineRequest $request, Recipe $recipe, RecipeLine $line): RecipeLineResource
    {
        $line->update($request->validated());

        return new RecipeLineResource($line->load(self::WITH));
    }

    /** Delete a line */
    public function destroy(Recipe $recipe, RecipeLine $line): Response
    {
        Gate::authorize('delete', $line);
        $line->delete();

        return response()->noContent();
    }
}
