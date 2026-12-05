<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuidanceReviewRequest extends FormRequest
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
                'unique:guidance_reviews,evaluation_id',
            ],
            'guidance_personnel_id' => [
                $update ? 'sometimes' : 'required',
                'exists:guidance_personnel,id',
            ],
            'review_status' => [
                $update ? 'sometimes' : 'required',
                Rule::in(['pending', 'approved', 'adjusted', 'rejected']),
            ],
            'comments' => ['sometimes', 'nullable', 'string'],
            'adjustment_reason' => [
                'sometimes',
                'nullable',
                'required_if:review_status,adjusted',
                'string',
            ],
            'reviewed_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
