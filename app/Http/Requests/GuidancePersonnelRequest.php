<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuidancePersonnelRequest extends FormRequest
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
        $personnel = $this->route('guidance_personnel');

        return [
            'user_id' => [
                $update ? 'sometimes' : 'required',
                'exists:users,id',
                Rule::unique('guidance_personnel', 'user_id')
                    ->ignore($personnel?->id ?? $personnel),
            ],
            'personnel_type' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
