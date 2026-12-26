<?php

namespace App\Http\Requests\SavedFilter;

use App\Http\Requests\Concerns\ValidatesPerPage;
use Illuminate\Foundation\Http\FormRequest;

class ListSavedFilterApplicationsRequest extends FormRequest
{
    use ValidatesPerPage;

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
            'per_page' => $this->perPageRules(),
        ];
    }
}
