<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LearnerIndicatorScoreRequest extends FormRequest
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
            'indicators_id' => [
                $update ? 'sometimes' : 'required',
                'exists:indicators,id',
            ],
            'raw_score' => [$update ? 'sometimes' : 'required', 'numeric'],
            'weighted_score' => [$update ? 'sometimes' : 'required', 'numeric'],
        ];
    }
}
