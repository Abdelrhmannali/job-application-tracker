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

class CompanyController extends Controller
{
    /**
     * List the companies of the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $companies = $request->user()->companies()
            ->withCount('applications')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search').'%';

                $query->where('name', 'like', $term);
            })
            ->orderBy('name')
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
    public function show(Request $request, int $company): JsonResponse
    {
        $company = $this->findCompany($request, $company)->loadCount('applications');

        return response()->json(['data' => new CompanyResource($company)]);
    }

    /**
     * Update a company.
     */
    public function update(UpdateCompanyRequest $request, int $company): JsonResponse
    {
        $company = $this->findCompany($request, $company);
        $company->update($request->validated());

        return response()->json(['data' => new CompanyResource($company)]);
    }

    /**
     * Delete a company together with its applications.
     */
    public function destroy(Request $request, int $company): Response
    {
        $this->findCompany($request, $company)->delete();

        return response()->noContent();
    }

    private function findCompany(Request $request, int $id): Company
    {
        return $request->user()->companies()->findOrFail($id);
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 15), 1), 100);
    }
}
