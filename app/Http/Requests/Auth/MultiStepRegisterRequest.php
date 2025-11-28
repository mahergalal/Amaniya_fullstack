<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use App\Enums\EducationLevel;
use App\Enums\Nationality;

/**
 * Multi-Step Register Request
 * 
 * Handles validation for multi-step user registration with profile information.
 */
class MultiStepRegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Registration is open to everyone
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Basic user information
            'first_name' => [
                'required',
                'string',
                'max:255',
                'min:2'
            ],
            'last_name' => [
                'required',
                'string',
                'max:255',
                'min:2'
            ],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                'unique:users,email'
            ],
            'password' => [
                'required_without:google_oauth',
                'nullable',
                'string',
                'confirmed',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/'
            ],
            'google_oauth' => [
                'nullable',
                'boolean'
            ],
            'complete_profile_later' => [
                'nullable',
                'boolean'
            ],
            'role' => [
                'required',
                'string',
                'in:worker,company_admin,admin'
            ],
            'phoneNumber' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+[0-9]+$/'
            ],
            'birth_date' => [
                'nullable',
                'date',
                'before:today'
            ],
            'gender' => [
                'nullable',
                'string',
                'in:male,female,other'
            ],
            
            // Education information
            'highestEducation' => [
                'required',
                'string',
                'in:' . implode(',', EducationLevel::values())
            ],
            'course' => [
                'required',
                'string',
                'max:255'
            ],
            'specialization' => [
                'required',
                'string',
                'max:255'
            ],
            'instituteLocation' => [
                'required',
                'string',
                'max:255'
            ],
            'education_records' => [
                'nullable',
                'array'
            ],
            'education_records.*.education_level' => [
                'required',
                'string',
                'in:' . implode(',', EducationLevel::values())
            ],
            'education_records.*.university' => [
                'required',
                'string',
                'max:255'
            ],
            'education_records.*.major' => [
                'required',
                'string',
                'max:255'
            ],
            'education_records.*.education_country' => [
                'required',
                'string',
                'max:255'
            ],
            'education_records.*.graduation_date' => [
                'nullable',
                'date'
            ],
            
            // Work experience
            'experience' => [
                'nullable',
                'integer',
                'min:0',
                'max:50'
            ],
            'has_driver_license' => [
                'required',
                'boolean'
            ],
            'work_experience' => [
                'nullable',
                'array'
            ],
            'work_experience.*.job_title' => [
                'required',
                'string',
                'max:255'
            ],
            'work_experience.*.company_name' => [
                'required',
                'string',
                'max:255'
            ],
            'work_experience.*.company_industry' => [
                'nullable',
                'string',
                'max:255'
            ],
            'work_experience.*.job_location' => [
                'required',
                'string',
                'max:255'
            ],
            'work_experience.*.city' => [
                'nullable',
                'string',
                'max:255'
            ],
            'work_experience.*.start_date' => [
                'required',
                'date'
            ],
            'work_experience.*.end_date' => [
                'nullable',
                'date',
                'after:work_experience.*.start_date'
            ],
            'work_experience.*.is_current_job' => [
                'nullable',
                'boolean'
            ],
            'work_experience.*.description' => [
                'nullable',
                'string',
                'max:1000'
            ],
            
            // Personal information
            'nationality' => [
                'required',
                'string',
                Nationality::getValidationRule()
            ],
            'currentCountry' => [
                'required',
                'string',
                'max:255'
            ],
            'profession' => [
                'required',
                'string',
                'max:255'
            ],
            'keyskills' => [
                'required',
                'array',
                'min:1'
            ],
            'keyskills.*' => [
                'required',
                'string',
                'max:100'
            ],
            'interests' => [
                'nullable',
                'array'
            ],
            'interests.*' => [
                'string',
                'max:100'
            ],
            'languages' => [
                'nullable',
                'array'
            ],
            'languages.*' => [
                'string',
                'max:50'
            ],
            'bio' => [
                'nullable',
                'string',
                'max:500'
            ],
            
            // Job preferences
            'desired_job_titles' => [
                'nullable',
                'array'
            ],
            'desired_job_titles.*' => [
                'string',
                'max:255'
            ],
            'desired_countries' => [
                'nullable',
                'array'
            ],
            'desired_countries.*' => [
                'string',
                'max:255'
            ],
            
            // Profile photo (optional)
            'profilePhoto' => [
                'nullable',
                'file',
                'image',
                'mimes:jpeg,png,jpg,gif',
                'max:3072' // 3MB
            ]
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Full name is required',
            'name.min' => 'Full name must be at least 2 characters',
            
            'email.required' => 'Email address is required',
            'email.email' => 'Please enter a valid email address',
            'email.unique' => 'This email address is already registered',
            
            'password.required' => 'Password is required',
            'password.confirmed' => 'Password confirmation does not match',
            'password.min' => 'Password must be at least 8 characters',
            'password.regex' => 'Password must contain uppercase, lowercase, number, and special character (@$!%*?&)',
            
            'role.required' => 'User role is required',
            'role.in' => 'Invalid user role selected',
            
            'phoneNumber.required' => 'Phone number is required',
            'phoneNumber.regex' => 'Phone number must start with + and contain only digits',
            
            'highestEducation.required' => 'Please select your highest education level',
            'highestEducation.in' => 'Invalid education level selected',
            
            'course.required' => 'Course/Program is required',
            'specialization.required' => 'Specialization is required',
            'instituteLocation.required' => 'Institute location is required',
            
            'nationality.required' => 'Nationality is required',
            'currentCountry.required' => 'Current country is required',
            
            'keyskills.required' => 'At least one key skill is required',
            'keyskills.array' => 'Skills must be provided as a list',
            'keyskills.min' => 'At least one key skill is required',
            'keyskills.*.required' => 'Each skill is required',
            'keyskills.*.max' => 'Each skill must not exceed 100 characters',
            
            // Profile photo error messages
            'profilePhoto.image' => 'Profile photo must be an image',
            'profilePhoto.mimes' => 'Profile photo must be a JPEG, PNG, JPG, or GIF file',
            'profilePhoto.max' => 'Profile photo must not exceed 3MB'
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convert keyskills to array if it's a JSON string or comma-separated string
        if ($this->has('keyskills') && is_string($this->keyskills)) {
            // Try to decode as JSON first
            $decoded = json_decode($this->keyskills, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $this->merge(['keyskills' => $decoded]);
            } else {
                // Fallback to comma-separated string
                $this->merge([
                    'keyskills' => explode(',', $this->keyskills)
                ]);
            }
        }
    }
}
