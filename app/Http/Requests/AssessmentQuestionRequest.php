<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssessmentQuestionRequest extends FormRequest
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
            'indicators_id' => [
                $update ? 'sometimes' : 'required',
                'exists:indicators,id',
            ],
            'question_text' => [$update ? 'sometimes' : 'required', 'string'],
            'question_type' => [
                $update ? 'sometimes' : 'required',
                Rule::in(['multiple_choice', 'text', 'number', 'boolean']),
            ],
            'is_required' => ['sometimes', 'boolean'],
            'order_number' => ['sometimes', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
