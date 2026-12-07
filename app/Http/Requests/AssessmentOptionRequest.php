<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AssessmentOptionRequest extends FormRequest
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
            'assessment_question_id' => [
                $update ? 'sometimes' : 'required',
                'exists:assessment_questions,id',
            ],
            'option_text' => [$update ? 'sometimes' : 'required', 'string'],
            'score_value' => ['sometimes', 'numeric'],
            'order_number' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
