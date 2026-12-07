<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LearnerRequest extends FormRequest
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
        $learner = $this->route('learner');

        return [
            'user_id' => [
                $update ? 'sometimes' : 'required',
                'exists:users,id',
                Rule::unique('learners', 'user_id')->ignore($learner?->id ?? $learner),
            ],
            'lrn' => [
                $update ? 'sometimes' : 'required',
                'digits:12',
                Rule::unique('learners', 'lrn')->ignore($learner?->id ?? $learner),
            ],
        ];
    }
}
