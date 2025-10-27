<?php

namespace App\Http\Requests\Application;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Domain\Entities\Job;
use App\Enums\JobStatus;
use App\Enums\ApplicationStatus;

/**
 * Create Application Request
 * 
 * Handles validation for job applications.
 * Ensures workers can only apply to active jobs once.
 */
class CreateApplicationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only workers can apply to jobs
        if (!auth()->check() || !auth()->user()->isWorker()) {
            return false;
        }

        // Check if job exists and is active
        $job = Job::find($this->route('job'));
        if (!$job || !$job->isAcceptingApplications()) {
            return false;
        }

        // Check if user hasn't already applied
        return !$job->hasUserApplied(auth()->id());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cover_letter' => [
                'nullable',
                'string',
                'min:50',
                'max:2000'
            ],
            'job_id' => [
                'required',
                'integer',
                'exists:jobs,id',
                Rule::exists('jobs', 'id')->where(function ($query) {
                    $query->where('status', JobStatus::ACTIVE->value);
                })
            ]
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Add job_id from route parameter
        $this->merge([
            'job_id' => $this->route('job'),
            'worker_id' => auth()->id(),
            'status' => ApplicationStatus::APPLIED->value
        ]);
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'cover_letter.min' => 'Cover letter must be at least 50 characters long if provided.',
            'cover_letter.max' => 'Cover letter cannot exceed 2000 characters.',
            'job_id.exists' => 'The selected job is not available for applications.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'cover_letter' => 'cover letter',
            'job_id' => 'job',
        ];
    }

    /**
     * Handle a failed authorization attempt.
     */
    protected function failedAuthorization(): void
    {
        if (!auth()->check()) {
            abort(401, 'You must be logged in to apply for jobs.');
        }

        if (!auth()->user()->isWorker()) {
            abort(403, 'Only workers can apply for jobs.');
        }

        $job = Job::find($this->route('job'));
        if (!$job) {
            abort(404, 'Job not found.');
        }

        if (!$job->isAcceptingApplications()) {
            abort(403, 'This job is no longer accepting applications.');
        }

        if ($job->hasUserApplied(auth()->id())) {
            abort(409, 'You have already applied to this job.');
        }

        abort(403, 'You are not authorized to apply for this job.');
    }
}
