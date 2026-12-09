<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCatalogEntryRequest;
use App\Http\Requests\Api\V1\UpdateCatalogEntryRequest;
use App\Http\Resources\Api\V1\CatalogEntryResource;
use App\Models\CatalogEntry;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CatalogEntryController extends Controller
{
    /** List catalog entries */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', CatalogEntry::class);

        return CatalogEntryResource::collection(
            ListQuery::apply(CatalogEntry::query(), $request, search: ['key', 'label'], sortable: ['catalog', 'label'], filters: ['catalog' => fn (Builder $q, string $c) => $q->where('catalog', $c)], default: 'catalog')->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a catalog entry */
    public function show(CatalogEntry $catalogEntry): CatalogEntryResource
    {
        Gate::authorize('view', $catalogEntry);

        return new CatalogEntryResource($catalogEntry);
    }

    /** Create a catalog entry */
    public function store(StoreCatalogEntryRequest $request): CatalogEntryResource
    {
        return new CatalogEntryResource(CatalogEntry::query()->create($request->validated()));
    }

    /** Update a catalog entry */
    public function update(UpdateCatalogEntryRequest $request, CatalogEntry $catalogEntry): CatalogEntryResource
    {
        $catalogEntry->update($request->validated());

        return new CatalogEntryResource($catalogEntry);
    }
}
