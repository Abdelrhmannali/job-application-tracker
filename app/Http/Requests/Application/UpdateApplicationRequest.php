<?php

namespace App\Http\Requests\Application;

use App\Enums\ApplicationStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationRequest extends FormRequest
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
            'company_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('companies', 'id')->where('user_id', $this->user()->id)->withoutTrashed(),
            ],
            'role' => ['sometimes', 'required', 'string', 'max:255'],
            'status' => ['sometimes', 'required', Rule::enum(ApplicationStatus::class)],
            'source' => ['sometimes', 'nullable', 'string', 'max:100'],
            'job_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'salary_min' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000000'],
            'salary_max' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000000'],
            'currency' => ['sometimes', 'nullable', 'string', 'size:3'],
            'applied_at' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'follow_up_date' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $min = $this->input('salary_min');
                $max = $this->input('salary_max');

                if ($min !== null && $max !== null && (int) $min > (int) $max) {
                    $validator->errors()->add('salary_min', 'The minimum salary must not be greater than the maximum salary.');
                }
            },
        ];
    }
}
