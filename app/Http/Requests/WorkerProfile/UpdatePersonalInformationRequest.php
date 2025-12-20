<?php

namespace App\Http\Requests\WorkerProfile;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\Language;
use App\Enums\WorkerType;
use App\Enums\SkilledProfessional;
use App\Enums\UnskilledWorker;
use App\Enums\Country;
use App\Enums\Nationality;

/**
 * Update Personal Information Request
 * 
 * Handles validation for updating personal information in worker profiles.
 * Matches the fields from the Bayt.com personal information form.
 */
class UpdatePersonalInformationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isWorker();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z\s\x{0600}-\x{06FF}]+$/u' // Supports Arabic and English
            ],
            'last_name' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z\s\x{0600}-\x{06FF}]+$/u'
            ],
            'birth_date' => [
                'nullable',
                'date',
                'before:today',
                'after:1900-01-01'
            ],
            'country_of_residence' => [
                'nullable',
                'string',
                'max:100'
            ],
            'nationality' => [
                'nullable',
                'string',
                Nationality::getValidationRule()
            ],
            'profession' => [
                'nullable',
                'string',
                'max:255'
                // Allow any profession string - classification will be done automatically
            ],
            'worker_type' => [
                'nullable',
                WorkerType::getValidationRule()
            ],
            'gender' => [
                'nullable',
                'in:male,female'
            ],
            'has_driver_license' => [
                'nullable',
                'boolean'
            ],
            'phone_number' => [
                'nullable',
                'string',
                'regex:/^[0-9\-\s]+$/',
                'max:20'
            ],
            'phone_country_code' => [
                'nullable',
                'string',
                'regex:/^\+[0-9]{1,4}$/',
                'max:5'
            ],
            'languages' => [
                'sometimes',
                'array',
                'max:10'
            ],
            'languages.*' => [
                Language::getValidationRule()
            ]
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'first_name.regex' => 'First name must only contain letters and spaces.',
            'last_name.regex' => 'Last name must only contain letters and spaces.',
            'birth_date.before' => 'Birth date must be before today.',
            'birth_date.after' => 'Birth date must be after 1900.',
            'gender.in' => 'Gender must be either male or female.',
            'phone_number.regex' => 'Phone number must only contain numbers, dashes, and spaces.',
            'phone_country_code.regex' => 'Country code must be in format +123.',
            'languages.max' => 'Maximum 10 languages allowed.',
            'languages.*.in' => 'Invalid language selected.',
            'nationality.in' => 'Invalid nationality selected.',
            'profession.max' => 'Profession must not exceed 255 characters.',
            'worker_type.in' => 'Invalid worker type selected.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'birth_date' => 'birth date',
            'country_of_residence' => 'country of residence',
            'nationality' => 'nationality',
            'gender' => 'gender',
            'phone_number' => 'phone number',
            'phone_country_code' => 'country code',
            'profession' => 'profession',
            'languages' => 'languages',
            'languages.*' => 'language',
        ];
    }
}
