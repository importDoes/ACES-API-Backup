<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EvaluationRequest extends FormRequest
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
                'unique:evaluations,assessment_session_id',
            ],
            'career_pathway_id' => [
                'sometimes',
                'nullable',
                'exists:career_pathways,id',
            ],
            'overall_score' => ['sometimes', 'numeric', 'min:0'],
            'evaluated_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
