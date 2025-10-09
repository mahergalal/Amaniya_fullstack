<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\UserRole;

/**
 * @OA\Schema(
 *     schema="CreateHRUserRequest",
 *     required={"name", "email", "password", "password_confirmation"},
 *     @OA\Property(property="name", type="string", example="HR Manager"),
 *     @OA\Property(property="email", type="string", format="email", example="hr@company.com"),
 *     @OA\Property(property="password", type="string", format="password", example="password123"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="password123")
 * )
 */
class CreateHRUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = auth()->user();
        
        if (!$user || !$user->isCompanyAdmin()) {
            return false;
        }

        // Check if the company already has an HR user
        $company = $user->company;
        if (!$company) {
            return false;
        }

        // Check if there's already an HR user for this company
        $existingHRUser = \App\Models\User::where('company_id', $company->id)
            ->where('role', 'hr_company')
            ->first();

        if ($existingHRUser) {
            return false;
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'min:8'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'The HR user name is required.',
            'name.max' => 'The HR user name may not be greater than 255 characters.',
            'email.required' => 'The HR user email is required.',
            'email.email' => 'The HR user email must be a valid email address.',
            'email.unique' => 'The HR user email has already been taken.',
            'password.required' => 'The password is required.',
            'password.min' => 'The password must be at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password_confirmation.required' => 'The password confirmation is required.',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     */
    protected function failedAuthorization()
    {
        $user = auth()->user();
        
        if (!$user || !$user->isCompanyAdmin()) {
            abort(403, 'Only company admins can create HR users.');
        }

        $company = $user->company;
        if (!$company) {
            abort(404, 'Company profile not found.');
        }

        $existingHRUser = \App\Models\User::where('company_id', $company->id)
            ->where('role', 'hr_company')
            ->first();

        if ($existingHRUser) {
            abort(422, 'Your company already has an HR user. Each company can only have one HR user.');
        }

        abort(403, 'Unauthorized to create HR user.');
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'name' => 'HR user name',
            'email' => 'HR user email',
            'password' => 'password',
            'password_confirmation' => 'password confirmation',
        ];
    }
}
