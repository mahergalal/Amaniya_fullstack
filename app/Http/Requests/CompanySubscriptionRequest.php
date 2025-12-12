<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompanySubscriptionRequest extends FormRequest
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
            'company_id' => 'required|integer|exists:companies,id',
            'company_subscription_plan_id' => 'required|integer|exists:company_subscription_plans,id',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date',
            'status' => 'nullable|in:active,expired,cancelled',
            'amount_paid' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:255',
            'transaction_id' => 'nullable|string|max:255',
            'cancellation_reason' => 'nullable|string'
        ];
        
        // Only validate expires_at after starts_at if both are provided
        if ($this->has('starts_at') && $this->has('expires_at') && $this->starts_at && $this->expires_at) {
            $rules['expires_at'] .= '|after:starts_at';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'company_id.required' => 'Company ID is required',
            'company_id.exists' => 'Company not found',
            'company_subscription_plan_id.required' => 'Subscription plan ID is required',
            'company_subscription_plan_id.exists' => 'Subscription plan not found',
            'expires_at.after' => 'Expiry date must be after start date',
            'status.in' => 'Status must be active, expired, or cancelled',
            'amount_paid.min' => 'Amount paid must be at least 0',
        ];
    }
}
