<?php

namespace App\Http\Requests\WorkerProfile;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Update Work Experience Request
 * 
 * Handles validation for updating work experience in worker profiles.
 * Matches the fields from the Bayt.com work experience form.
 */
class UpdateWorkExperienceRequest extends FormRequest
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
            'experience' => [
                'nullable',
                'integer',
                'min:0',
                'max:50'
            ],
            'work_experiences' => [
                'required',
                'array',
                'min:1'
            ],
            'work_experiences.*.job_title' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s._\-\'\(\)&,+#\x{0600}-\x{06FF}]+$/u'
            ],
            'work_experiences.*.company_name' => [
                'required',
                'string',
                'max:255'
            ],
            'work_experiences.*.company_industry' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s._\-\'\(\)&,+#\x{0600}-\x{06FF}]+$/u'
            ],
            'work_experiences.*.job_location' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s._\-\'\(\)&,+#\x{0600}-\x{06FF}]+$/u'
            ],
            'work_experiences.*.city' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s._\-\'\(\)&,+#\x{0600}-\x{06FF}]+$/u'
            ],
            'work_experiences.*.start_date' => [
                'required',
                'date',
                'before_or_equal:today',
                'after:1950-01-01'
            ],
            'work_experiences.*.is_current_job' => [
                'sometimes',
                'boolean'
            ],
            'work_experiences.*.end_date' => [
                'required_if:work_experiences.*.is_current_job,false',
                'nullable',
                'date',
                'after:work_experiences.*.start_date',
                'before_or_equal:today'
            ],
            'work_experiences.*.description' => [
                'nullable',
                'string',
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
            'work_experiences.*.job_title.regex' => 'Job title contains invalid characters.',
            'work_experiences.*.company_industry.regex' => 'Industry contains invalid characters.',
            'work_experiences.*.job_location.regex' => 'Job location contains invalid characters.',
            'work_experiences.*.city.regex' => 'City contains invalid characters.',
            'work_experiences.*.start_date.before_or_equal' => 'Start date cannot be in the future.',
            'work_experiences.*.start_date.after' => 'Start date must be after 1950.',
            'work_experiences.*.end_date.required_if' => 'End date is required when not currently working.',
            'work_experiences.*.end_date.after' => 'End date must be after start date.',
            'work_experiences.*.end_date.before_or_equal' => 'End date cannot be in the future.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'work_experiences.*.job_title' => 'job title',
            'work_experiences.*.company_name' => 'company name',
            'work_experiences.*.company_industry' => 'company industry',
            'work_experiences.*.job_location' => 'job location',
            'work_experiences.*.city' => 'city',
            'work_experiences.*.start_date' => 'start date',
            'work_experiences.*.end_date' => 'end date',
            'work_experiences.*.description' => 'description',
        ];
    }
}