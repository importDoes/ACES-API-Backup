<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AcademicRecordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $update = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'learner_id' => [
                $update ? 'sometimes' : 'required',
                'exists:learners,id',
            ],
            'education_level' => [$update ? 'sometimes' : 'required', 'string', 'max:100'],
            'school_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'school_year' => ['sometimes', 'nullable', 'string', 'max:20'],
            'completion_status' => ['sometimes', 'nullable', 'string', 'max:100'],
            'remarks' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
