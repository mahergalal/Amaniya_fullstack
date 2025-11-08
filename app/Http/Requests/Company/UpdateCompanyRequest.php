<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\CompanySize;
use App\Enums\CompanyType;
use App\Enums\Country;

/**
 * Update Company Request
 * 
 * Handles validation for updating company profiles.
 * Ensures proper company data format and business rules.
 */
class UpdateCompanyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only company admins can update companies
        return auth()->check() && auth()->user()->isCompanyAdmin();
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        \Log::info('UpdateCompanyRequest: Received data', $this->all());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'string',
                'max:255',
                'min:2'
            ],
            'industry' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'size' => [
                'sometimes',
                'string',
                'in:' . implode(',', CompanySize::getAllValues())
            ],
            'location' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'description' => [
                'sometimes',
                'nullable',
                'string',
                'min:20',
                'max:2000'
            ],
            // New contact and location fields
            'city' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'country' => [
                'sometimes',
                'string',
                'in:' . implode(',', Country::getAllValues())
            ],
            'address' => [
                'sometimes',
                'string',
                'max:1000'
            ],
            'postal_code' => [
                'sometimes',
                'string',
                'max:20'
            ],
            'contact_person_name' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'contact_person_designation' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'contact_phone' => [
                'sometimes',
                'string',
                'max:50'
            ],
            'contact_email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255'
            ],
            'website_url' => [
                'sometimes',
                'nullable',
                'url',
                'max:255'
            ],
            'company_type' => [
                'sometimes',
                'string',
                'in:' . implode(',', CompanyType::getAllValues())
            ]
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'name.min' => 'Company name must be at least 2 characters long.',
            'description.min' => 'Company description must be at least 20 characters long.',
            'description.max' => 'Company description cannot exceed 2000 characters.',
            'size.in' => 'Please select a valid company size.',
            'country.in' => 'Please select a valid country.',
            'company_type.in' => 'Please select a valid company type.',
            'contact_email.email' => 'Please provide a valid email address.',
            'website_url.url' => 'Please provide a valid website URL.',
            'contact_phone.max' => 'Contact phone number cannot exceed 50 characters.',
            'address.max' => 'Address cannot exceed 1000 characters.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'name' => 'company name',
            'industry' => 'company industry',
            'size' => 'company size',
            'location' => 'company location',
            'description' => 'company description',
            'city' => 'city',
            'country' => 'country',
            'address' => 'address',
            'postal_code' => 'postal code',
            'contact_person_name' => 'contact person name',
            'contact_person_designation' => 'contact person designation',
            'contact_phone' => 'contact phone',
            'contact_email' => 'contact email',
            'website_url' => 'website URL',
            'company_type' => 'company type',
        ];
    }
}
