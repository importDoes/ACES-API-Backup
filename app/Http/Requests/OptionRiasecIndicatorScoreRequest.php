<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OptionRiasecIndicatorScoreRequest extends FormRequest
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
            'assessment_option_id' => [
                $update ? 'sometimes' : 'required',
                'exists:assessment_options,id',
            ],
            'indicator_id' => [
                $update ? 'sometimes' : 'required',
                'exists:indicators,id',
            ],
            'score' => [
                $update ? 'sometimes' : 'required',
                'numeric',
            ],
        ];
    }
}
