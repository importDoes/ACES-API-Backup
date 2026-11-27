<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndicatorRiasecMappingRequest extends FormRequest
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
            'indicators_id' => [
                $update ? 'sometimes' : 'required',
                'exists:indicators,id',
            ],
            'riasec_type_id' => [
                $update ? 'sometimes' : 'required',
                'exists:riasec_types,id',
            ],
            'mapping_weight' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
