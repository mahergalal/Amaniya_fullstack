<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\User;
use App\Enums\UserRole;

/**
 * @OA\Schema(
 *     schema="UpdateHRUserRequest",
 *     type="object",
 *     title="Update HR User Request",
 *     description="Request schema for updating HR user information",
 *     @OA\Property(property="name", type="string", example="Jane Smith", description="Full name of the HR user"),
 *     @OA\Property(property="email", type="string", format="email", example="jane.smith@company.com", description="Email address (must be unique)"),
 *     @OA\Property(property="password", type="string", format="password", example="newpassword123", description="New password (minimum 8 characters)"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="newpassword123", description="Password confirmation (required if password is provided)")
 * )
 */
class UpdateHRUserRequest extends FormRequest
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

        $company = $user->company;
        if (!$company) {
            return false;
        }

        // Get the HR user ID from route parameter
        $hrUserId = $this->route('hrUser');
        
        // Check if the HR user belongs to the company admin's company
        $hrUser = User::where('id', $hrUserId)
            ->where('company_id', $company->id)
            ->where('role', UserRole::HR_COMPANY->value)
            ->first();

        if (!$hrUser) {
            return false;
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $hrUserId = $this->route('hrUser');
        
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'email', 'max:255', 'unique:users,email,' . $hrUserId],
            'password' => ['sometimes', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required_with:password', 'string', 'min:8'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.string' => 'The name must be a string.',
            'name.max' => 'The name may not be greater than 255 characters.',
            'email.email' => 'The email must be a valid email address.',
            'email.unique' => 'The email has already been taken.',
            'password.min' => 'The password must be at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password_confirmation.required_with' => 'The password confirmation field is required when password is present.',
        ];
    }

    /**
     * Handle a failed authorization attempt.
     */
    protected function failedAuthorization()
    {
        $user = auth()->user();
        if (!$user || !$user->isCompanyAdmin()) {
            abort(403, 'Only company admins can update HR users.');
        }

        $company = $user->company;
        if (!$company) {
            abort(404, 'Company profile not found.');
        }

        $hrUserId = $this->route('hrUser');
        $hrUser = User::where('id', $hrUserId)
            ->where('company_id', $company->id)
            ->where('role', UserRole::HR_COMPANY->value)
            ->first();

        if (!$hrUser) {
            abort(404, 'HR user not found or does not belong to your company.');
        }

        abort(403, 'Unauthorized to update this HR user.');
    }
}
