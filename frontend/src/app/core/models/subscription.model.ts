export interface SubscriptionPlan {
  id: number;
  name: string;
  slug: string;
  description: string;
  price: number;
  formatted_price: string;
  duration_months: number;
  duration_text: string;
  priority_order: number;
  is_active: boolean;
  features: string[];
  created_at: string;
  updated_at: string;
}

export interface UserSubscription {
  id: number;
  user_id: number;
  subscription_plan_id: number;
  starts_at: string;
  expires_at: string;
  status: 'active' | 'expired' | 'cancelled';
  amount_paid: number;
  formatted_amount_paid: string;
  payment_method?: string;
  transaction_id?: string;
  cancelled_at?: string;
  cancellation_reason?: string;
  days_remaining: number;
  is_active: boolean;
  is_expired: boolean;
  created_at: string;
  updated_at: string;
  
  // Relationships
  user?: {
    id: number;
    name: string;
    email: string;
    role: string;
  };
  subscription_plan?: SubscriptionPlan;
}

export interface SubscriptionStats {
  total: number;
  active: number;
  inactive: number;
}

export interface UserSubscriptionStats {
  total: number;
  active: number;
  expired: number;
  cancelled: number;
}

export interface CreateSubscriptionPlanRequest {
  name: string;
  slug: string;
  description?: string;
  price: number;
  duration_months: number;
  priority_order?: number;
  is_active?: boolean;
  features?: string[];
}

export interface UpdateSubscriptionPlanRequest extends Partial<CreateSubscriptionPlanRequest> {}

export interface CreateUserSubscriptionRequest {
  user_id: number;
  subscription_plan_id: number;
  starts_at?: string;
  expires_at?: string;
  status?: 'active' | 'expired' | 'cancelled';
  amount_paid?: number;
  payment_method?: string;
  transaction_id?: string;
}

export interface UpdateUserSubscriptionRequest extends Partial<CreateUserSubscriptionRequest> {}

export interface SubscriptionRequest {
  id: number;
  user_id: number;
  subscription_plan_id: number;
  status: 'pending' | 'approved' | 'rejected';
  rejection_reason?: string;
  reviewed_by?: number;
  reviewed_at?: string;
  created_at: string;
  updated_at: string;
  
  // Relationships
  user?: {
    id: number;
    name: string;
    email: string;
    phone_number?: string;
    nationality?: string;
  };
  subscription_plan?: SubscriptionPlan;
  reviewer?: {
    id: number;
    name: string;
    email: string;
  };
}

export interface SubscriptionRequestStats {
  total: number;
  pending: number;
  approved: number;
  rejected: number;
}

export interface CreateSubscriptionRequestRequest {
  subscription_plan_id: number;
}

export interface RejectSubscriptionRequestRequest {
  reason?: string;
}