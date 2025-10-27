<?php

namespace App\Http\Requests\Job;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\JobType;
use App\Enums\JobStatus;
use App\Enums\Country;
use App\Enums\JobCategory;

/**
 * Create Job Request
 * 
 * Handles validation for creating job postings.
 * Ensures proper job data format and business rules.
 */
class CreateJobRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only company admins can create jobs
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
            'company_id' => [
                'required',
                'integer',
                'exists:companies,id'
            ],
            'user_id' => [
                'required',
                'integer',
                'exists:users,id'
            ],
            'title' => [
                'required',
                'string',
                'max:255',
                'min:3'
            ],
            'description' => [
                'sometimes'
            ],
            'requirements' => [
                'sometimes'
            ],
            'salary_min' => [
                'sometimes'
            ],
            'salary_max' => [
                'sometimes'
            ],
            'location' => [
                'required',
                'string',
                'max:255'
            ],
            'country' => [
                'sometimes',
                'string',
                Country::getValidationRule()
            ],
            'city' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'type' => [
                'required',
                'string',
                JobType::getValidationRule()
            ],
            'category' => [
                'sometimes',
                'string',
                JobCategory::getValidationRule()
            ],
            'status' => [
                'sometimes',
                'string',
                JobStatus::getValidationRule()
            ]
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Custom validation for salary range
            $salaryMin = $this->input('salary_min');
            $salaryMax = $this->input('salary_max');
            
            // Only validate if both values are provided
            if ($salaryMin !== null && $salaryMax !== null && $salaryMax < $salaryMin) {
                $validator->errors()->add('salary_max', 'Maximum salary must be greater than or equal to minimum salary.');
            }
        });
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Set default status if not provided
        if (!$this->has('status')) {
            $this->merge(['status' => JobStatus::ACTIVE->value]);
        }

        // Add the company_id and user_id from the authenticated user
        if (auth()->check()) {
            $user = auth()->user();
            
            // Set user_id
            $this->merge(['user_id' => $user->id]);
            
            // Load the company relationship if not already loaded
            if (!$user->relationLoaded('company')) {
                $user->load('company');
            }
            
            // Check if user has a company and set company_id
            if ($user->company) {
                $this->merge(['company_id' => $user->company->id]);
            } else {
                // If user doesn't have a company, this is an error
                // This should not happen for company admins, but let's handle it gracefully
                throw new \Exception('User does not have an associated company. Please create a company profile first.');
            }
        }
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'company_id.required' => 'Company ID is required.',
            'company_id.exists' => 'The selected company does not exist.',
            'user_id.required' => 'User ID is required.',
            'user_id.exists' => 'The selected user does not exist.',
            'title.min' => 'Job title must be at least 3 characters long.',
            'description.min' => 'Job description must be at least 50 characters long.',
            'description.max' => 'Job description cannot exceed 5000 characters.',
            'salary_max.gte' => 'Maximum salary must be greater than or equal to minimum salary.',
            'country.in' => 'Please select a valid country.',
            'city.max' => 'City name cannot exceed 255 characters.',
            'type.in' => 'Please select a valid job type.',
            'category.in' => 'Please select a valid job category.',
            'status.in' => 'Please select a valid job status.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'company_id' => 'company',
            'user_id' => 'user',
            'title' => 'job title',
            'description' => 'job description',
            'requirements' => 'job requirements',
            'salary_min' => 'minimum salary',
            'salary_max' => 'maximum salary',
            'location' => 'job location',
            'country' => 'country',
            'city' => 'city',
            'type' => 'job type',
            'status' => 'job status',
        ];
    }
}
