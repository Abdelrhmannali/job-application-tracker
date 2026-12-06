<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
    public function show(Request $request, int $savedFilter): JsonResponse
    {
        return response()->json(['data' => new SavedFilterResource($this->findSavedFilter($request, $savedFilter))]);
    }

    /**
     * Rename a saved filter or change the filters it holds.
     */
    public function update(UpdateSavedFilterRequest $request, int $savedFilter): JsonResponse
    {
        $savedFilter = $this->findSavedFilter($request, $savedFilter);
        $savedFilter->update($request->validated());

        return response()->json(['data' => new SavedFilterResource($savedFilter)]);
    }

    /**
     * Delete a saved filter.
     */
    public function destroy(Request $request, int $savedFilter): Response
    {
        $this->findSavedFilter($request, $savedFilter)->delete();

        return response()->noContent();
    }

    /**
     * List the applications that match a saved filter.
     */
    public function applications(Request $request, int $savedFilter): AnonymousResourceCollection
    {
        $savedFilter = $this->findSavedFilter($request, $savedFilter);

        $applications = $request->user()->applications()
            ->with('company')
            ->withCount('interviews')
            ->filter($savedFilter->filters ?? [])
            ->orderByDesc('applied_at')
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return ApplicationResource::collection($applications);
    }

    private function findSavedFilter(Request $request, int $id): SavedFilter
    {
        return $request->user()->savedFilters()->findOrFail($id);
    }
}
