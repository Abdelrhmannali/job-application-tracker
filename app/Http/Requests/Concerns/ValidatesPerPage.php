<?php

namespace App\Http\Requests\Concerns;

/**
 * The page size rule shared by every paginated listing.
 */
trait ValidatesPerPage
{
    /**
     * @return array<int, string>
     */
    protected function perPageRules(): array
    {
        return ['nullable', 'integer', 'min:1', 'max:100'];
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
