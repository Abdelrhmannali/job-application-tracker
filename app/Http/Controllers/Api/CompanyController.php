<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\ListCompaniesRequest;
use App\Http\Requests\Company\StoreCompanyRequest;
use App\Http\Requests\Company\UpdateCompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Support\LikeSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CompanyController extends Controller
{
    /**
     * List the companies of the authenticated user.
     */
    public function index(ListCompaniesRequest $request): AnonymousResourceCollection
    {
        $sort = $request->sort();
        $sort = in_array($sort, ListCompaniesRequest::SORTABLE, true) ? $sort : 'name';

        $companies = $request->user()->companies()
            ->when($request->trashed() === 'only', fn ($query) => $query->onlyTrashed())
            ->when($request->trashed() === 'with', fn ($query) => $query->withTrashed())
            ->withCount('applications')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->whereRaw(LikeSearch::condition('name'), [LikeSearch::pattern($request->string('search')->toString())]);
            })
            ->orderBy($sort, $request->direction())
            ->orderBy('id')
            ->paginate($request->perPage())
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
}
