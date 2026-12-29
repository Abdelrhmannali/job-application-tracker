<?php

namespace App\Http\Requests\Concerns;

/**
 * The pagination rules shared by every paginated listing.
 */
trait ValidatesPagination
{
    /**
     * @return array<string, array<int, string>>
     */
    protected function paginationRules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * The page size to hand to the paginator, after validation.
     */
    public function perPage(): int
    {
        $perPage = $this->validated('per_page');

        return $perPage === null ? 15 : (int) $perPage;
    }
}
