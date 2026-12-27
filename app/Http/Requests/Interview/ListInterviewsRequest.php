<?php

namespace App\Http\Requests\Interview;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListInterviewsRequest extends FormRequest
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
            'completed' => ['nullable', 'boolean'],
            'scheduled_from' => ['nullable', 'date_format:Y-m-d'],
            'scheduled_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($this->filled('scheduled_from'), ['after_or_equal:scheduled_from']),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scheduled_from.date_format' => 'The scheduled_from date must use the YYYY-MM-DD format.',
            'scheduled_to.date_format' => 'The scheduled_to date must use the YYYY-MM-DD format.',
            'scheduled_to.after_or_equal' => 'The scheduled_to date must not be earlier than scheduled_from.',
        ];
    }

    /**
     * The completion flag, or null when the caller did not ask for one.
     */
    public function completed(): ?bool
    {
        $completed = $this->validated('completed');

        return $completed === null ? null : filter_var($completed, FILTER_VALIDATE_BOOLEAN);
    }
}
