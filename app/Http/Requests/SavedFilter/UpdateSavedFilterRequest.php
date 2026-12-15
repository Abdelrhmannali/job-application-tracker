<?php

namespace App\Http\Requests\SavedFilter;

use App\Enums\ApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSavedFilterRequest extends FormRequest
{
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
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('saved_filters', 'name')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('savedFilter')),
            ],
            'filters' => ['sometimes', 'required', 'array:status,company_id,search,applied_from,applied_to,follow_up'],
            'filters.status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'filters.company_id' => [
                'nullable',
                'integer',
                Rule::exists('companies', 'id')->where('user_id', $this->user()->id),
            ],
            'filters.search' => ['nullable', 'string', 'max:255'],
            'filters.applied_from' => ['nullable', 'date'],
            'filters.applied_to' => ['nullable', 'date', 'after_or_equal:filters.applied_from'],
            'filters.follow_up' => ['nullable', Rule::in(['due', 'overdue'])],
        ];
    }
}
