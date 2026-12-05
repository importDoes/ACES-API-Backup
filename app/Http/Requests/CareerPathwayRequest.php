<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CareerPathwayRequest extends FormRequest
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
        $pathway = $this->route('career_pathway');

        return [
            'code' => [
                $update ? 'sometimes' : 'required',
                'string',
                'max:50',
                Rule::unique('career_pathways', 'code')->ignore($pathway?->id ?? $pathway),
            ],
            'name' => [$update ? 'sometimes' : 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
