<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SavedFilter\ListSavedFilterApplicationsRequest;
use App\Http\Requests\SavedFilter\StoreSavedFilterRequest;
use App\Http\Requests\SavedFilter\UpdateSavedFilterRequest;
use App\Http\Resources\ApplicationResource;
use App\Http\Resources\SavedFilterResource;
use App\Models\SavedFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SavedFilterController extends Controller
{
    /**
     * List the saved filters of the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return SavedFilterResource::collection(
            $request->user()->savedFilters()->orderBy('name')->get()
        );
    }

    /**
     * Save a named set of application filters.
     */
    public function store(StoreSavedFilterRequest $request): JsonResponse
    {
        $savedFilter = $request->user()->savedFilters()->create($request->validated());

        return (new SavedFilterResource($savedFilter))->response()->setStatusCode(201);
    }

    /**
     * Show a saved filter.
     */
    public function show(SavedFilter $savedFilter): JsonResponse
    {
        $this->authorize('view', $savedFilter);

        return response()->json(['data' => new SavedFilterResource($savedFilter)]);
    }

    /**
     * Rename a saved filter or change the filters it holds.
     */
    public function update(UpdateSavedFilterRequest $request, SavedFilter $savedFilter): JsonResponse
    {
        $this->authorize('update', $savedFilter);

        $savedFilter->update($request->validated());

        return response()->json(['data' => new SavedFilterResource($savedFilter)]);
    }

    /**
     * Delete a saved filter.
     */
    public function destroy(SavedFilter $savedFilter): Response
    {
        $this->authorize('delete', $savedFilter);

        $savedFilter->delete();

        return response()->noContent();
    }

    /**
     * List the applications that match a saved filter.
     */
    public function applications(ListSavedFilterApplicationsRequest $request, SavedFilter $savedFilter): AnonymousResourceCollection
    {
        $this->authorize('view', $savedFilter);

        $applications = $request->user()->applications()
            ->with('company')
            ->withCount('interviews')
            ->filter($savedFilter->filters ?? [])
            ->orderByDesc('applied_at')
            ->orderByDesc('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return ApplicationResource::collection($applications);
    }
}
