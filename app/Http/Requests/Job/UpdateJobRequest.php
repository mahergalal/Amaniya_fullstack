<?php

namespace App\Http\Requests\Job;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\JobType;
use App\Enums\JobStatus;
use App\Enums\Country;
use App\Enums\JobCategory;

/**
 * Update Job Request
 * 
 * Handles validation for updating job postings.
 * Ensures proper job data format and business rules.
 */
class UpdateJobRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (!auth()->check() || !auth()->user()->isCompanyAdmin()) {
            return false;
        }

        $user = auth()->user();
        $jobId = $this->route('id'); // Get the job ID from the route parameter

        // Load the company relationship if not already loaded
        if (!$user->relationLoaded('company')) {
            $user->load('company');
        }

        // Check if user has a company
        if (!$user->company) {
            return false;
        }

        // Get the job and check if it belongs to the user's company
        $job = \App\Domain\Entities\Job::find($jobId);
        if (!$job) {
            return false;
        }

        // Check if the job belongs to the user's company
        return $job->company_id === $user->company->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => [
                'sometimes',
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
                'sometimes',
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
                'sometimes',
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
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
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
            'title' => 'job title',
            'description' => 'job description',
            'requirements' => 'job requirements',
            'salary_min' => 'minimum salary',
            'salary_max' => 'maximum salary',
            'location' => 'job location',
            'country' => 'country',
            'city' => 'city',
            'type' => 'job type',
            'category' => 'job category',
            'status' => 'job status',
        ];
    }
}
