<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RiasecTypeRequest extends FormRequest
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
        $type = $this->route('riasec_type');

        return [
            'code' => [
                $update ? 'sometimes' : 'required',
                'string',
                'size:1',
                Rule::unique('riasec_types', 'code')->ignore($type?->id ?? $type),
            ],
            'name' => [
                $update ? 'sometimes' : 'required',
                'string',
                'max:255',
                Rule::unique('riasec_types', 'name')->ignore($type?->id ?? $type),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
