<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $paymentMethod = $this->input('payment_method');
        
        $rules = [
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'payment_method' => 'required|string|in:paypal,stripe,bank_transfer',
            'payment_data' => 'required|array',
        ];

        // Add conditional validation based on payment method
        if ($paymentMethod === 'stripe') {
            $rules['payment_data.card_number'] = 'required|string|size:16';
            $rules['payment_data.expiry_date'] = 'required|string|regex:/^(0[1-9]|1[0-2])\/\d{2}$/';
            $rules['payment_data.cvv'] = 'required|string|size:3';
            $rules['payment_data.cardholder_name'] = 'required|string|max:255';
        } elseif ($paymentMethod === 'paypal') {
            $rules['payment_data.email'] = 'required|email|max:255';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'subscription_plan_id.required' => 'Please select a subscription plan.',
            'subscription_plan_id.exists' => 'The selected subscription plan is invalid.',
            'payment_method.required' => 'Please select a payment method.',
            'payment_method.in' => 'The selected payment method is not supported.',
            'payment_data.required' => 'Payment data is required.',
            'payment_data.card_number.required_if' => 'Card number is required for card payments.',
            'payment_data.card_number.size' => 'Card number must be exactly 16 digits.',
            'payment_data.expiry_date.required_if' => 'Expiry date is required for card payments.',
            'payment_data.expiry_date.regex' => 'Expiry date must be in MM/YY format.',
            'payment_data.cvv.required_if' => 'CVV is required for card payments.',
            'payment_data.cvv.size' => 'CVV must be exactly 3 digits.',
            'payment_data.cardholder_name.required_if' => 'Cardholder name is required for card payments.',
            'payment_data.email.required_if' => 'Email is required for PayPal payments.',
            'payment_data.email.email' => 'Please provide a valid email address.',
        ];
    }
}