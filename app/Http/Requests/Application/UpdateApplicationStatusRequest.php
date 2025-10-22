<?php

namespace App\Http\Requests\Application;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\ApplicationStatus;
use App\Domain\Entities\Application;

class UpdateApplicationStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (!auth()->check()) {
            return false;
        }

        $user = auth()->user();
        $applicationId = $this->route('id');

        // Super admins can update any application status
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Company admins and HR can update applications for their company's jobs
        if ($user->isCompanyRole()) {
            $application = Application::with('job')->find($applicationId);
            
            if (!$application || !$application->job) {
                return false;
            }

            // Load the company relationship if not already loaded
            if (!$user->relationLoaded('company')) {
                $user->load('company');
            }

            // Check if user has a company and if the application's job belongs to their company
            return $user->company && $application->job->company_id === $user->company->id;
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                ApplicationStatus::getValidationRule()
            ],
            'notes' => [
                'sometimes',
                'string',
                'max:1000'
            ]
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Application status is required.',
            'status.in' => 'Please select a valid application status.',
            'notes.max' => 'Notes cannot exceed 1000 characters.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'status' => 'application status',
            'notes' => 'notes',
        ];
    }

    /**
     * Handle a failed authorization attempt.
     */
    protected function failedAuthorization(): void
    {
        if (!auth()->check()) {
            abort(401, 'You must be logged in to update application status.');
        }

        $user = auth()->user();
        if (!$user->isCompanyRole() && !$user->isSuperAdmin()) {
            abort(403, 'Only company administrators can update application status.');
        }

        $applicationId = $this->route('id');
        $application = Application::with('job')->find($applicationId);
        
        if (!$application) {
            abort(404, 'Application not found.');
        }

        if (!$application->job) {
            abort(404, 'Associated job not found.');
        }

        abort(403, 'You are not authorized to update this application status.');
    }
}
