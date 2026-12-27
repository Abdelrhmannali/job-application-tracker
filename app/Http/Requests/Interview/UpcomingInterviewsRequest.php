<?php

namespace App\Http\Requests\Interview;

use Illuminate\Foundation\Http\FormRequest;

class UpcomingInterviewsRequest extends FormRequest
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
            'days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'days.integer' => 'The days value must be a whole number from 1 to 365.',
            'days.min' => 'The days value must be at least 1.',
            'days.max' => 'The days value must not be greater than 365.',
        ];
    }

    /**
     * The look-ahead window in days, or null when the caller did not ask for one.
     */
    public function days(): ?int
    {
        $days = $this->validated('days');

        return $days === null ? null : (int) $days;
    }
}
