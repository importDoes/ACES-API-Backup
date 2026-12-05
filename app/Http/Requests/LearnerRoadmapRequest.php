<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LearnerRoadmapRequest extends FormRequest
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
                'unique:learner_roadmaps,evaluation_id',
            ],
            'roadmap_template_id' => [
                $update ? 'sometimes' : 'required',
                'exists:roadmap_templates,id',
            ],
            'status' => [
                'sometimes',
                Rule::in(['active', 'completed', 'cancelled']),
            ],
            'started_at' => ['sometimes', 'nullable', 'date'],
            'completed_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:started_at'],
        ];
    }
}
