<?php

namespace App\Http\Requests\WorkerProfile;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Update Education Request
 * 
 * Handles validation for updating education information in worker profiles.
 * Matches the fields from the Bayt.com education form.
 */
class UpdateEducationRequest extends FormRequest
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
            'education_records' => [
                'required',
                'array',
                'min:1'
            ],
            'education_records.*.education_level' => [
                'required',
                'in:high_school,diploma,bachelor,masters,doctorate'
            ],
            'education_records.*.university' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s.\-\'\(\)&,\x{0600}-\x{06FF}]+$/u'
            ],
            'education_records.*.major' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s.\-\'\(\)&,\x{0600}-\x{06FF}]+$/u'
            ],
            'education_records.*.education_country' => [
                'required',
                'string',
                'max:100'
            ],
            'education_records.*.graduation_date' => [
                'required',
                'date',
                'before_or_equal:today',
                'after:1950-01-01'
            ]
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'education_records.*.education_level.in' => 'Education level must be one of: high school, diploma, bachelor, masters, doctorate.',
            'education_records.*.university.regex' => 'University name contains invalid characters.',
            'education_records.*.major.regex' => 'Major contains invalid characters.',
            'education_records.*.graduation_date.before_or_equal' => 'Graduation date cannot be in the future.',
            'education_records.*.graduation_date.after' => 'Graduation date must be after 1950.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'education_records.*.education_level' => 'education level',
            'education_records.*.university' => 'university',
            'education_records.*.major' => 'major',
            'education_records.*.education_country' => 'education country',
            'education_records.*.graduation_date' => 'graduation date',
        ];
    }
}