<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PathwayCriteriaRequest extends FormRequest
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
            'career_pathway_id' => [
                $update ? 'sometimes' : 'required',
                'exists:career_pathways,id',
            ],
            'indicators_id' => [
                $update ? 'sometimes' : 'required',
                'exists:indicators,id',
            ],
            'weight' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'minimum_score' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ];
    }
}
