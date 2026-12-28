<?php

namespace App\Http\Controllers\Api;

use App\Enums\InterviewType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Interview\ListInterviewsRequest;
use App\Http\Requests\Interview\StoreInterviewRequest;
use App\Http\Requests\Interview\UpcomingInterviewsRequest;
use App\Http\Requests\Interview\UpdateInterviewRequest;
use App\Http\Resources\InterviewResource;
use App\Models\Application;
use App\Models\Interview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class InterviewController extends Controller
{
    /**
     * List the interviews scheduled for an application.
     */
    public function index(ListInterviewsRequest $request, Application $application): AnonymousResourceCollection
    {
        $this->authorize('view', $application);

        $filters = $request->validated();

        $interviews = $application->interviews()
            ->when($request->completed() !== null, fn ($query) => $query->where('completed', $request->completed()))
            ->when(isset($filters['scheduled_from']), fn ($query) => $query->where('scheduled_at', '>=', Carbon::parse($filters['scheduled_from'])->startOfDay()))
            ->when(isset($filters['scheduled_to']), fn ($query) => $query->where('scheduled_at', '<', Carbon::parse($filters['scheduled_to'])->addDay()->startOfDay()))
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->get();

        return InterviewResource::collection($interviews);
    }

    /**
     * List the upcoming interviews across all of the user's applications,
     * soonest first. Pass ?days=N (1-365) to only
     * look that many days ahead.
     */
    public function upcoming(UpcomingInterviewsRequest $request): AnonymousResourceCollection
    {
        $days = $request->days();

        return InterviewResource::collection(
            Interview::query()
                ->with('application.company')
                ->whereHas('application', fn ($query) => $query->where('user_id', $request->user()->id))
                ->where('completed', false)
                ->where('scheduled_at', '>=', now())
                ->when($days !== null, fn ($query) => $query->where('scheduled_at', '<=', now()->addDays($days)))
                ->orderBy('scheduled_at')
                ->get()
        );
    }

    /**
     * Schedule an interview for an application.
     */
    public function store(StoreInterviewRequest $request, Application $application): JsonResponse
    {
        $this->authorize('update', $application);

        $attributes = $request->validated();
        $attributes['type'] ??= InterviewType::Technical;
        $attributes['completed'] ??= false;

        $interview = $application->interviews()->create($attributes);

        return (new InterviewResource($interview))->response()->setStatusCode(201);
    }

    /**
     * Show an interview.
     */
    public function show(Interview $interview): JsonResponse
    {
        $this->authorize('view', $interview);

        return response()->json(['data' => new InterviewResource($interview)]);
    }

    /**
     * Update an interview.
     */
    public function update(UpdateInterviewRequest $request, Interview $interview): JsonResponse
    {
        $this->authorize('update', $interview);

        $interview->update($request->validated());

        return response()->json(['data' => new InterviewResource($interview)]);
    }

    /**
     * Soft delete an interview.
     */
    public function destroy(Interview $interview): Response
    {
        $this->authorize('delete', $interview);

        $interview->delete();

        return response()->noContent();
    }
}
