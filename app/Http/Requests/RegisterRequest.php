<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
        return [
            'lrn' => [
                'required',
                'string',
                'digits:12',
                'unique:users,lrn',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],

            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:user_details,email',
            ],

            'age' => ['required', 'integer', 'min:18'],
            'gender' => ['required', 'string', 'max:50'],
            'birthdate' => [
                'required',
                'date',
                'before_or_equal:' . now()->subYears(18)->toDateString(),
            ],

            // Address Information
            'address' => ['required', 'array'],
            'address.address_number' => ['nullable', 'string', 'max:255'],
            'address.street' => ['required', 'string', 'max:255'],
            'address.barangay' => ['required', 'string', 'max:255'],
            'address.district' => ['nullable', 'string', 'max:255'],
            'address.municipality' => ['required', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:255'],
            'address.province' => ['required', 'string', 'max:255'],
            'address.zip_code' => ['required', 'string', 'regex:/^\d{4}$/'],

            'contact_number' => ['required', 'string', 'max:20'],
            'parent_guardian_name' => ['required', 'string', 'max:255'],
            'guardian_contact_number' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lrn.digits' => 'LRN must contain exactly 12 digits.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'birthdate.before_or_equal' => 'Student must be at least 18 years old to register.',
            'age.min' => 'Student must be at least 18 years old to register.',
            'address.zip_code.regex' => 'ZIP Code must contain exactly 4 digits (numbers only).',
        ];
    }
}
