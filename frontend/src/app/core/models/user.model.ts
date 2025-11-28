export enum UserRole {
  WORKER = 'worker',
  COMPANY_ADMIN = 'company_admin',
  HR_COMPANY = 'hr_company',
  SUPER_ADMIN = 'super_admin'
}

export enum UserStatus {
  ACTIVE = 'active',
  INACTIVE = 'inactive',
  PENDING = 'pending'
}

export interface User {
  id: number;
  name: string;
  email: string;
  role: UserRole;
  status: UserStatus;
  email_verified_at?: string;
  created_at: string;
  updated_at: string;
  company_id?: number;
  company?: {
    id: number;
    name: string;
  };
  // Subscription information
  subscription_plan_name?: string;
  subscription_plan_slug?: string;
  subscription_status?: 'active' | 'inactive';
  subscription_priority_order?: number;
}

export interface AuthResponse {
  data: {
    user: User;
    token: string;
    token_type: string;
    expires_in: number;
  };
  message: string;
}

export interface LoginRequest {
  identifier: string;  // Can be email or phone number
  password: string;
}

export interface RegisterRequest {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  role: UserRole;
}

