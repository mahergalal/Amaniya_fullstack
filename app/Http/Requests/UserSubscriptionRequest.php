<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserSubscriptionRequest extends FormRequest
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
            'user_id' => 'required|integer|exists:users,id',
            'subscription_plan_id' => 'required|integer|exists:subscription_plans,id',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after:starts_at',
            'status' => 'nullable|in:active,expired,cancelled',
            'amount_paid' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:255',
            'transaction_id' => 'nullable|string|max:255',
            'cancelled_at' => 'nullable|date',
            'cancellation_reason' => 'nullable|string'
        ];

        // For updates, make some fields optional
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules['user_id'] = 'sometimes|integer|exists:users,id';
            $rules['subscription_plan_id'] = 'sometimes|integer|exists:subscription_plans,id';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'User ID is required',
            'user_id.exists' => 'User does not exist',
            'subscription_plan_id.required' => 'Subscription plan ID is required',
            'subscription_plan_id.exists' => 'Subscription plan does not exist',
            'expires_at.after' => 'Expiration date must be after start date',
            'status.in' => 'Status must be active, expired, or cancelled',
            'amount_paid.numeric' => 'Amount paid must be a number',
            'amount_paid.min' => 'Amount paid must be at least 0',
        ];
    }
}
