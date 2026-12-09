<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUnitConversionRequest;
use App\Http\Requests\Api\V1\UpdateUnitConversionRequest;
use App\Http\Resources\Api\V1\UnitConversionResource;
use App\Models\UnitConversion;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UnitConversionController extends Controller
{
    /** List unit conversions */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', UnitConversion::class);

        return UnitConversionResource::collection(
            ListQuery::apply(UnitConversion::query()->with(['fromUnit', 'toUnit']), $request)->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a unit conversion */
    public function show(UnitConversion $unitConversion): UnitConversionResource
    {
        Gate::authorize('view', $unitConversion);

        return new UnitConversionResource($unitConversion->load(['fromUnit', 'toUnit']));
    }

    /** Create a unit conversion */
    public function store(StoreUnitConversionRequest $request): UnitConversionResource
    {
        return new UnitConversionResource(UnitConversion::query()->create($request->validated())->load(['fromUnit', 'toUnit']));
    }

    /** Update a unit conversion */
    public function update(UpdateUnitConversionRequest $request, UnitConversion $unitConversion): UnitConversionResource
    {
        $unitConversion->update($request->validated());

        return new UnitConversionResource($unitConversion->load(['fromUnit', 'toUnit']));
    }

    /** Delete a unit conversion */
    public function destroy(UnitConversion $unitConversion): Response
    {
        Gate::authorize('delete', $unitConversion);
        $unitConversion->delete();

        return response()->noContent();
    }
}
