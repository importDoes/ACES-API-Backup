<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RoadmapTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $update = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'career_pathway_id' => [
                $update ? 'sometimes' : 'required_without:recommendation_route_id',
                'nullable',
                'exists:career_pathways,id',
            ],

            'recommendation_route_id' => [
                $update ? 'sometimes' : 'required_without:career_pathway_id',
                'nullable',
                'exists:recommendation_routes,id',
            ],

            'title' => [
                $update ? 'sometimes' : 'required',
                'string',
                'max:255',
            ],

            'description' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
