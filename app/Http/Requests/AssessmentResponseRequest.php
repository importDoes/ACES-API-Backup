<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AssessmentResponseRequest extends FormRequest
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
            'assessment_session_id' => [
                $update ? 'sometimes' : 'required',
                'exists:assessment_sessions,id',
            ],
            'assessment_question_id' => [
                $update ? 'sometimes' : 'required',
                'exists:assessment_questions,id',
            ],
            'assessment_option_id' => [
                'sometimes',
                'nullable',
                'exists:assessment_options,id',
            ],
            'answer_text' => ['sometimes', 'nullable', 'string'],
            'numeric_answer' => ['sometimes', 'nullable', 'numeric'],
        ];
    }
}
