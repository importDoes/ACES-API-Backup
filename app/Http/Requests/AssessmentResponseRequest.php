<?php

namespace App\Http\Requests;

use App\Models\AssessmentResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssessmentResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $update = $this->isMethod('PUT') || $this->isMethod('PATCH');

        $existingResponse = $this->route('assessment_response');

        $questionId = $this->input('assessment_question_id')
            ?? ($existingResponse instanceof AssessmentResponse
                ? $existingResponse->assessment_question_id
                : null);

        return [
            'assessment_session_id' => [
                $update ? 'prohibited' : 'required',
                'exists:assessment_sessions,id',
            ],

            'assessment_question_id' => [
                $update ? 'prohibited' : 'required',
                'exists:assessment_questions,id',
            ],

            'assessment_option_id' => [
                'sometimes',
                'nullable',
                Rule::exists('assessment_options', 'id')
                    ->where('assessment_question_id', $questionId),
            ],

            'answer_text' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'numeric_answer' => [
                'sometimes',
                'nullable',
                'numeric',
            ],
        ];
    }
}
