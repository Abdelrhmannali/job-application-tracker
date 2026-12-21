<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Application\StoreApplicationRequest;
use App\Http\Requests\Application\UpdateApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Http\Resources\ApplicationStatusChangeResource;
use App\Models\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    /**
     * Columns the listing can be sorted by.
     */
    private const SORTABLE = ['applied_at', 'follow_up_date', 'created_at', 'role', 'status', 'salary_min', 'salary_max'];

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
            ->filter($this->filtersFrom($request))
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return ApplicationResource::collection($applications);
    }

    /**
     * Download the applications that match the current filters as a CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $applications = $request->user()->applications()
            ->with('company')
            ->withCount('interviews')
            ->filter($this->filtersFrom($request))
            ->orderByDesc('applied_at')
            ->orderByDesc('id');

        $filename = 'applications-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($applications): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'ID', 'Company', 'Role', 'Status', 'Status label', 'Source', 'Job URL',
                'Location', 'Salary min', 'Salary max', 'Currency', 'Applied at',
                'Follow-up date', 'Interviews', 'Notes', 'Created at',
            ]);

            $applications->chunk(200, function ($chunk) use ($handle): void {
                foreach ($chunk as $application) {
                    fputcsv($handle, [
                        $application->id,
                        $this->csvCell($application->company?->name),
                        $this->csvCell($application->role),
                        $application->status->value,
                        $this->csvCell($application->status->label()),
                        $this->csvCell($application->source),
                        $this->csvCell($application->job_url),
                        $this->csvCell($application->location),
                        $application->salary_min,
                        $application->salary_max,
                        $this->csvCell($application->currency),
                        $application->applied_at?->toDateString(),
                        $application->follow_up_date?->toDateString(),
                        $application->interviews_count,
                        $this->csvCell($application->notes),
                        $application->created_at?->toIso8601String(),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Keep spreadsheet software from running a cell as a formula.
     */
    private function csvCell(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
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
    public function show(Application $application): JsonResponse
    {
        $this->authorize('view', $application);

        $application->load([
            'company',
            'interviews' => fn ($query) => $query->orderBy('scheduled_at'),
            'statusChanges' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
        ]);

        return response()->json(['data' => new ApplicationResource($application)]);
    }

    /**
     * Update an application.
     */
    public function update(UpdateApplicationRequest $request, Application $application): JsonResponse
    {
        $this->authorize('update', $application);

        $attributes = $request->validated();

        $application = DB::transaction(function () use ($application, $attributes): Application {
            $current = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            $current->fill($attributes);

            if ((array_key_exists('salary_min', $attributes) || array_key_exists('salary_max', $attributes))
                && $current->salary_min !== null && $current->salary_max !== null
                && $current->salary_min > $current->salary_max) {
                $field = array_key_exists('salary_min', $attributes) ? 'salary_min' : 'salary_max';

                throw ValidationException::withMessages([
                    $field => 'The minimum salary must not be greater than the maximum salary.',
                ]);
            }

            $current->save();

            return $current;
        });

        return response()->json(['data' => new ApplicationResource($application->load('company'))]);
    }

    /**
     * Show the status timeline of an application, oldest first.
     */
    public function history(Application $application): AnonymousResourceCollection
    {
        $this->authorize('view', $application);

        return ApplicationStatusChangeResource::collection(
            $application->statusChanges()->orderBy('created_at')->orderBy('id')->get()
        );
    }

    /**
     * Soft delete an application together with its interviews.
     */
    public function destroy(Application $application): Response
    {
        $this->authorize('delete', $application);

        DB::transaction(fn () => $application->delete());

        return response()->noContent();
    }

    /**
     * Restore a soft-deleted application together with its interviews.
     */
    public function restore(Application $application): JsonResponse
    {
        $this->authorize('restore', $application);

        DB::transaction(function () use ($application): void {
            abort_unless($application->company()->exists(), 409, 'Restore the company first.');

            $application->restore();
        });

        return response()->json(['data' => new ApplicationResource($application->load('company'))]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filtersFrom(Request $request): array
    {
        return [
            'status' => $request->input('status'),
            'company_id' => $request->input('company_id'),
            'applied_from' => $request->input('applied_from'),
            'applied_to' => $request->input('applied_to'),
            'follow_up' => $request->input('follow_up'),
            'search' => $request->input('search'),
        ];
    }
}
