<?php

namespace App\Http\Requests\Application;

use App\Enums\ApplicationStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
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
                'required',
                'integer',
                Rule::exists('companies', 'id')->where('user_id', $this->user()->id)->withoutTrashed(),
            ],
            'role' => ['required', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'source' => ['nullable', 'string', 'max:100'],
            'job_url' => ['nullable', 'url', 'max:2048'],
            'location' => ['nullable', 'string', 'max:255'],
            'salary_min' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'currency' => ['nullable', 'string', 'size:3'],
            'applied_at' => ['nullable', 'date', 'before_or_equal:today'],
            'follow_up_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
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
