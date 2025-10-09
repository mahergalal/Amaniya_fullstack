<?php

namespace App\Http\Requests\Job;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Delete Job Request
 * 
 * Handles validation and authorization for deleting job postings.
 * Ensures only company admins can delete their own company's jobs.
 */
class DeleteJobRequest extends FormRequest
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
     * For delete requests, we typically don't need validation rules,
     * but we can add them if needed for confirmation or other purposes.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // No validation rules needed for delete requests
            // But we can add confirmation fields if needed in the future
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            // No custom messages needed for delete requests
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            // No custom attributes needed for delete requests
        ];
    }
}
