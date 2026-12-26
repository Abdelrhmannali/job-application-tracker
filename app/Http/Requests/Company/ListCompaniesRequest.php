<?php

namespace App\Http\Requests\Company;

use App\Http\Requests\Concerns\ValidatesPerPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListCompaniesRequest extends FormRequest
{
    use ValidatesPerPage;

    /**
     * Columns the listing can be sorted by.
     */
    public const SORTABLE = ['name', 'created_at', 'applications_count'];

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
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(self::SORTABLE)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => $this->perPageRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sort.in' => 'The sort column must be one of: '.implode(', ', self::SORTABLE).'.',
            'direction.in' => 'The direction must be either asc or desc.',
        ];
    }

    public function sort(): string
    {
        return $this->string('sort')->toString() ?: 'name';
    }

    public function direction(): string
    {
        return $this->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
    }
}
