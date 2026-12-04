<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Application\StoreApplicationRequest;
use App\Http\Requests\Application\UpdateApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApplicationController extends Controller
{
    /**
     * Columns the listing can be sorted by.
     */
    private const SORTABLE = ['applied_at', 'created_at', 'role', 'status'];

    /**
     * List the applications of the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $sort = $request->string('sort')->toString();
        $sort = in_array($sort, self::SORTABLE, true) ? $sort : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        $applications = $request->user()->applications()
            ->with('company')
            ->withCount('interviews')
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->filled('company_id'), function ($query) use ($request) {
                $query->where('company_id', $request->integer('company_id'));
            })
            ->when($request->date('applied_from'), function ($query, $date) {
                $query->whereDate('applied_at', '>=', $date);
            })
            ->when($request->date('applied_to'), function ($query, $date) {
                $query->whereDate('applied_at', '<=', $date);
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search').'%';

                $query->where(function ($query) use ($term) {
                    $query->where('role', 'like', $term)
                        ->orWhereHas('company', fn ($company) => $company->where('name', 'like', $term));
                });
            })
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return ApplicationResource::collection($applications);
    }

    /**
     * Create an application.
     */
    public function store(StoreApplicationRequest $request): JsonResponse
    {
        $attributes = $request->validated();
        $attributes['status'] ??= ApplicationStatus::Applied;

        $application = $request->user()->applications()->create($attributes);

        return (new ApplicationResource($application->load('company')))->response()->setStatusCode(201);
    }

    /**
     * Show an application with its interviews.
     */
    public function show(Request $request, int $application): JsonResponse
    {
        $application = $this->findApplication($request, $application)
            ->load(['company', 'interviews' => fn ($query) => $query->orderBy('scheduled_at')]);

        return response()->json(['data' => new ApplicationResource($application)]);
    }

    /**
     * Update an application.
     */
    public function update(UpdateApplicationRequest $request, int $application): JsonResponse
    {
        $application = $this->findApplication($request, $application);
        $application->update($request->validated());

        return response()->json(['data' => new ApplicationResource($application->load('company'))]);
    }

    /**
     * Delete an application together with its interviews.
     */
    public function destroy(Request $request, int $application): Response
    {
        $this->findApplication($request, $application)->delete();

        return response()->noContent();
    }

    private function findApplication(Request $request, int $id): Application
    {
        return $request->user()->applications()->findOrFail($id);
    }
}
