<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionPlanRequest extends FormRequest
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
            'slug' => 'required|string|max:255|unique:subscription_plans,slug',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'duration_months' => 'required|integer|min:1',
            'priority_order' => 'integer|min:0',
            'is_active' => 'boolean',
            'features' => 'nullable|array',
            'features.*' => 'string'
        ];

        // For updates, make slug unique except for current record
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules['slug'] = 'required|string|max:255|unique:subscription_plans,slug,' . $this->route('subscription_plan');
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
            'price.required' => 'Plan price is required',
            'price.numeric' => 'Plan price must be a number',
            'price.min' => 'Plan price must be at least 0',
            'duration_months.required' => 'Duration in months is required',
            'duration_months.integer' => 'Duration must be an integer',
            'duration_months.min' => 'Duration must be at least 1 month',
        ];
    }
}
