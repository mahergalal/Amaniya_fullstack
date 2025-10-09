<?php

namespace App\Http\Requests\WorkerProfile;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Update Worker Profile Request
 * 
 * Handles validation for updating worker profiles.
 * Similar to create but allows partial updates.
 */
class UpdateWorkerProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only the profile owner can update their profile
        return auth()->check() && 
               auth()->user()->isWorker() && 
               auth()->user()->workerProfile?->id === (int) $this->route('id');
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
                'max:20'
            ],
            'skills.*' => [
                'string',
                'max:50',
                'distinct'
            ],
            'interests' => [
                'sometimes',
                'array',
                'max:10'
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
                'max:5120'
            ]
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('skills') && is_string($this->skills)) {
            $this->merge([
                'skills' => array_filter(array_map('trim', explode(',', $this->skills)))
            ]);
        }

        if ($this->has('interests') && is_string($this->interests)) {
            $this->merge([
                'interests' => array_filter(array_map('trim', explode(',', $this->interests)))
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
}
