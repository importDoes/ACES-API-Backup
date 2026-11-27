<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RecommendationRequest extends FormRequest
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
            'evaluation_id' => [
                $update ? 'sometimes' : 'required',
                'exists:evaluations,id',
            ],
            'career_pathway_id' => [
                $update ? 'sometimes' : 'required',
                'exists:career_pathways,id',
            ],
            'rank' => [$update ? 'sometimes' : 'required', 'integer', 'min:1'],
            'compatibility_score' => [
                $update ? 'sometimes' : 'required',
                'numeric',
                'between:0,100',
            ],
            'explanation' => ['sometimes', 'nullable', 'string'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }
}
