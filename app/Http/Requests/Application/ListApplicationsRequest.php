<?php

namespace App\Http\Requests\Application;

use App\Enums\ApplicationStatus;
use App\Http\Requests\Concerns\ValidatesPagination;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListApplicationsRequest extends FormRequest
{
    use ValidatesPagination;

    /**
     * Columns the listing can be sorted by.
     */
    public const SORTABLE = ['applied_at', 'follow_up_date', 'created_at', 'role', 'status', 'salary_min', 'salary_max'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'company_id' => ['nullable', 'integer', 'min:1'],
            'applied_from' => ['nullable', 'date_format:Y-m-d'],
            'applied_to' => ['nullable', 'date_format:Y-m-d'],
            'follow_up' => ['nullable', Rule::in(['due', 'overdue'])],
            'trashed' => ['nullable', Rule::in(['only', 'with'])],
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(self::SORTABLE)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            ...$this->paginationRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'follow_up.in' => 'The follow_up filter must be either due or overdue.',
            'trashed.in' => 'The trashed filter must be either only or with.',
            'applied_from.date_format' => 'The applied_from date must use the YYYY-MM-DD format.',
            'applied_to.date_format' => 'The applied_to date must use the YYYY-MM-DD format.',
            'sort.in' => 'The sort column must be one of: '.implode(', ', self::SORTABLE).'.',
            'direction.in' => 'The direction must be either asc or desc.',
        ];
    }

    /**
     * The validated filters shared by the listing and the CSV export.
     *
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return $this->safe()->only(['status', 'company_id', 'applied_from', 'applied_to', 'follow_up', 'search']);
    }

    /**
     * Which soft-deleted records the listing should include, if any.
     */
    public function trashed(): ?string
    {
        return $this->validated('trashed');
    }

    public function sort(): string
    {
        return $this->string('sort')->toString() ?: 'created_at';
    }

    public function direction(): string
    {
        return $this->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
    }
}
