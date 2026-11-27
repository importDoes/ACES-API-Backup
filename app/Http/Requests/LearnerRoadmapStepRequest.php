<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LearnerRoadmapStepRequest extends FormRequest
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
            'learner_roadmap_id' => [
                $update ? 'sometimes' : 'required',
                'exists:learner_roadmaps,id',
            ],
            'roadmap_step_id' => [
                'sometimes',
                'nullable',
                'exists:roadmap_steps,id',
            ],
            'title' => [$update ? 'sometimes' : 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'step_number' => [$update ? 'sometimes' : 'required', 'integer', 'min:1'],
            'status' => [
                'sometimes',
                Rule::in(['pending', 'in_progress', 'completed', 'skipped']),
            ],
            'target_date' => ['sometimes', 'nullable', 'date'],
            'completed_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
