<?php

namespace App\Http\Controllers\Api;

use App\Enums\InterviewType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Interview\StoreInterviewRequest;
use App\Http\Requests\Interview\UpdateInterviewRequest;
use App\Http\Resources\InterviewResource;
use App\Models\Application;
use App\Models\Interview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class InterviewController extends Controller
{
    /**
     * List the interviews scheduled for an application.
     */
    public function index(Request $request, int $application): AnonymousResourceCollection
    {
        $application = $this->findApplication($request, $application);

        return InterviewResource::collection(
            $application->interviews()->orderBy('scheduled_at')->get()
        );
    }

    /**
     * List the upcoming interviews across all of the user's applications,
     * soonest first. Pass ?days=N (1-365) to only
     * look that many days ahead.
     */
    public function upcoming(Request $request): AnonymousResourceCollection
    {
        return InterviewResource::collection(
            Interview::query()
                ->with('application.company')
                ->whereHas('application', fn ($query) => $query->where('user_id', $request->user()->id))
                ->where('completed', false)
                ->where('scheduled_at', '>=', now())
                ->when($request->filled('days'), function ($query) use ($request) {
                    $days = min(max($request->integer('days'), 1), 365);
                    $query->where('scheduled_at', '<=', now()->addDays($days));
                })
                ->orderBy('scheduled_at')
                ->get()
        );
    }

    /**
     * Schedule an interview for an application.
     */
    public function store(StoreInterviewRequest $request, int $application): JsonResponse
    {
        $application = $this->findApplication($request, $application);

        $attributes = $request->validated();
        $attributes['type'] ??= InterviewType::Technical;
        $attributes['completed'] ??= false;

        $interview = $application->interviews()->create($attributes);

        return (new InterviewResource($interview))->response()->setStatusCode(201);
    }

    /**
     * Show an interview.
     */
    public function show(Request $request, int $interview): JsonResponse
    {
        return response()->json(['data' => new InterviewResource($this->findInterview($request, $interview))]);
    }

    /**
     * Update an interview.
     */
    public function update(UpdateInterviewRequest $request, int $interview): JsonResponse
    {
        $interview = $this->findInterview($request, $interview);
        $interview->update($request->validated());

        return response()->json(['data' => new InterviewResource($interview)]);
    }

    /**
     * Delete an interview.
     */
    public function destroy(Request $request, int $interview): Response
    {
        $this->findInterview($request, $interview)->delete();

        return response()->noContent();
    }

    private function findApplication(Request $request, int $id): Application
    {
        return $request->user()->applications()->findOrFail($id);
    }

    private function findInterview(Request $request, int $id): Interview
    {
        return Interview::query()
            ->whereHas('application', fn ($query) => $query->where('user_id', $request->user()->id))
            ->findOrFail($id);
    }
}
