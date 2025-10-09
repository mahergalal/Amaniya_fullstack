<?php

namespace App\Http\Requests\WorkerProfile;

use Illuminate\Foundation\Http\FormRequest;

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
                'string',
                'max:50',
                'distinct'
            ],
            'interests' => [
                'sometimes',
                'array',
                'max:10' // Maximum 10 interests
            ],
            'interests.*' => [
                'string',
                'max:50',
                'distinct'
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
            'experience.max' => 'Experience cannot exceed 50 years.',
            'skills.max' => 'You can add a maximum of 20 skills.',
            'skills.*.distinct' => 'Skills must be unique.',
            'interests.max' => 'You can add a maximum of 10 interests.',
            'interests.*.distinct' => 'Interests must be unique.',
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
