<?php

namespace App\Http\Requests\WorkerProfile;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\ProfessionalLevel;
use App\Enums\JobType;

/**
 * Update Job Preferences Request
 * 
 * Handles validation for updating job preferences in worker profiles.
 * Matches the fields from the Bayt.com job preferences form.
 */
class UpdateJobPreferencesRequest extends FormRequest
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
            'desired_professional_level' => [
                'nullable',
                ProfessionalLevel::getValidationRule()
            ],
            'desired_job_titles' => [
                'nullable',
                'array',
                'min:1',
                'max:5'
            ],
            'desired_job_titles.*' => [
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s._\-\'\(\)&,+#\x{0600}-\x{06FF}]+$/u'
            ],
            'desired_countries' => [
                'nullable',
                'array',
                'min:1',
                'max:5'
            ],
            'desired_countries.*' => [
                'string',
                'max:100'
            ],
            'desired_work_type' => [
                'nullable',
                JobType::getValidationRule()
            ],
            'expected_salary' => [
                'nullable',
                'string',
                'max:255'
            ]
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'desired_professional_level.in' => 'Professional level must be one of: entry, junior, mid_level, senior, lead, executive.',
            'desired_job_titles.min' => 'At least one desired job title is required.',
            'desired_job_titles.max' => 'Maximum 5 desired job titles allowed.',
            'desired_job_titles.*.regex' => 'Job title contains invalid characters.',
            'desired_countries.min' => 'At least one desired country is required.',
            'desired_countries.max' => 'Maximum 5 desired countries allowed.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'desired_professional_level' => 'professional level',
            'desired_job_titles' => 'desired job titles',
            'desired_job_titles.*' => 'job title',
            'desired_countries' => 'desired countries',
            'desired_countries.*' => 'country',
            'desired_work_type' => 'desired work type',
            'expected_salary' => 'expected salary',
        ];
    }
}