<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RoadmapStepRequest extends FormRequest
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
            'roadmap_template_id' => [
                $update ? 'sometimes' : 'required',
                'exists:roadmap_templates,id',
            ],
            'title' => [$update ? 'sometimes' : 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'step_number' => [$update ? 'sometimes' : 'required', 'integer', 'min:1'],
            'stage' => ['sometimes', 'nullable', 'string', 'max:100'],
            'requirements' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
