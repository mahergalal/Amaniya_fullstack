<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompanySubscriptionPlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:company_subscription_plans,slug',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'job_posts_limit' => 'nullable|integer|min:0',
            'profile_views_limit' => 'required|integer|min:0',
            'cv_downloads_limit' => 'required|integer|min:0',
            'priority_order' => 'integer|min:0',
            'is_active' => 'boolean',
            'features' => 'nullable|array',
            'features.*' => 'string',
            'profile_viewing_type' => 'nullable|in:applied_only,all_workers'
        ];

        // For updates, make slug unique except for current record
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules['slug'] = 'required|string|max:255|unique:company_subscription_plans,slug,' . $this->route('id');
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Plan name is required',
            'slug.required' => 'Plan slug is required',
            'slug.unique' => 'This slug is already taken',
            'price.required' => 'Price is required',
            'price.min' => 'Price must be at least 0',
            'job_posts_limit.required' => 'Job posts limit is required',
            'job_posts_limit.min' => 'Job posts limit must be at least 0',
            'profile_views_limit.required' => 'Profile views limit is required',
            'profile_views_limit.min' => 'Profile views limit must be at least 0',
            'cv_downloads_limit.required' => 'CV downloads limit is required',
            'cv_downloads_limit.min' => 'CV downloads limit must be at least 0',
        ];
    }
}
