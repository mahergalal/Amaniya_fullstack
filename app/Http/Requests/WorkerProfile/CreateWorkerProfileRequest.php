<?php

namespace App\Http\Requests\WorkerProfile;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\Skill;
use App\Enums\Interest;
use App\Enums\SkilledProfessional;
use App\Enums\UnskilledWorker;
use App\Enums\JobTitle;
use App\Enums\Country;

/**
 * Create Worker Profile Request
 * 
 * Handles validation for creating worker profiles.
 * Ensures proper data format for skills, experience, and CV uploads.
 */
class CreateWorkerProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only workers can create worker profiles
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
            'nationality' => [
                'sometimes',
                'string',
                'max:100',
                'regex:/^[a-zA-Z\s]+$/'
            ],
        'profession' => [
            'sometimes',
            'string',
            'in:' . implode(',', array_merge(SkilledProfessional::values(), UnskilledWorker::values()))
        ],
        'desired_job_titles.*' => [
            'sometimes',
            JobTitle::getValidationRule()
        ],
        'desired_countries.*' => [
            'sometimes',
            Country::getValidationRule()
        ],
            'education' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'experience' => [
                'sometimes',
                'integer',
                'min:0',
                'max:50'
            ],
            'skills' => [
                'sometimes',
                'array',
                'max:20' // Maximum 20 skills
            ],
            'skills.*' => [
                Skill::getValidationRule()
            ],
            'keyskills' => [
                'sometimes',
                'array',
                'max:20' // Maximum 20 skills
            ],
            'keyskills.*' => [
                Skill::getValidationRule()
            ],
            'interests' => [
                'sometimes',
                'array',
                'max:10' // Maximum 10 interests
            ],
            'interests.*' => [
                Interest::getValidationRule()
            ],
            'cv' => [
                'sometimes',
                'file',
                'mimes:pdf,doc,docx',
                'max:5120' // 5MB max
            ]
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Ensure skills and interests are arrays if provided as strings
        if ($this->has('skills') && is_string($this->skills)) {
            $this->merge([
                'skills' => array_map('trim', explode(',', $this->skills))
            ]);
        }

        if ($this->has('interests') && is_string($this->interests)) {
            $this->merge([
                'interests' => array_map('trim', explode(',', $this->interests))
            ]);
        }
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'nationality.regex' => 'Nationality must only contain letters and spaces.',
            'profession.in' => 'Invalid profession selected. Please choose from the available options.',
        'desired_job_titles.*.in' => 'Invalid job title selected. Please choose from the available options.',
        'desired_countries.*.in' => 'Invalid country selected. Please choose from the available options.',
            'experience.max' => 'Experience cannot exceed 50 years.',
            'skills.max' => 'You can add a maximum of 20 skills.',
            'skills.*.in' => 'Invalid skill selected. Please choose from the available options.',
            'keyskills.max' => 'You can add a maximum of 20 key skills.',
            'keyskills.*.in' => 'Invalid skill selected. Please choose from the available options.',
            'interests.max' => 'You can add a maximum of 10 interests.',
            'interests.*.in' => 'Invalid interest selected. Please choose from the available options.',
            'cv.mimes' => 'CV must be a PDF, DOC, or DOCX file.',
            'cv.max' => 'CV file size cannot exceed 5MB.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'nationality' => 'nationality',
            'education' => 'education level',
            'experience' => 'years of experience',
            'skills' => 'skills',
            'interests' => 'interests',
            'cv' => 'CV file',
        ];
    }
}
