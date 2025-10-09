<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\CompanySize;

/**
 * Create Company Request
 * 
 * Handles validation for creating company profiles.
 * Ensures proper company data format and business rules.
 */
class CreateCompanyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only company admins can create companies
        return auth()->check() && auth()->user()->isCompanyAdmin();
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
                'required',
                'string',
                'max:255',
                'min:2'
            ],
            'industry' => [
                'required',
                'string',
                'max:255'
            ],
            'size' => [
                'required',
                'string',
                CompanySize::getValidationRule()
            ],
            'location' => [
                'required',
                'string',
                'max:255'
            ],
            'description' => [
                'required',
                'string',
                'min:20',
                'max:2000'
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
            'size.in' => 'Please select a valid company size: startup, small, medium, large, or enterprise.',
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
        ];
    }
}
