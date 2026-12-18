<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\StoreCompanyRequest;
use App\Http\Requests\Company\UpdateCompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CompanyController extends Controller
{
    /**
     * Columns the listing can be sorted by.
     */
    private const SORTABLE = ['name', 'created_at', 'applications_count'];

    /**
     * List the companies of the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $sort = $request->string('sort')->toString();
        $sort = in_array($sort, self::SORTABLE, true) ? $sort : 'name';
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';

        $companies = $request->user()->companies()
            ->withCount('applications')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search').'%';

                $query->where('name', 'like', $term);
            })
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return CompanyResource::collection($companies);
    }

    /**
     * Create a company.
     */
    public function store(StoreCompanyRequest $request): JsonResponse
    {
        $company = $request->user()->companies()->create($request->validated());

        return (new CompanyResource($company))->response()->setStatusCode(201);
    }

    /**
     * Show a company.
     */
    public function show(Company $company): JsonResponse
    {
        $this->authorize('view', $company);

        return response()->json(['data' => new CompanyResource($company->loadCount('applications'))]);
    }

    /**
     * Update a company.
     */
    public function update(UpdateCompanyRequest $request, Company $company): JsonResponse
    {
        $this->authorize('update', $company);

        $company->update($request->validated());

        return response()->json(['data' => new CompanyResource($company)]);
    }

    /**
     * Soft delete a company together with its applications.
     */
    public function destroy(Company $company): Response
    {
        $this->authorize('delete', $company);

        DB::transaction(fn () => $company->delete());

        return response()->noContent();
    }

    /**
     * Restore a soft-deleted company together with its applications.
     */
    public function restore(Company $company): JsonResponse
    {
        $this->authorize('restore', $company);

        DB::transaction(fn () => $company->restore());

        return response()->json(['data' => new CompanyResource($company->loadCount('applications'))]);
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 15), 1), 100);
    }
}
