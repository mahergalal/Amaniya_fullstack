export interface CompanySubscriptionPlan {
  id: number;
  name: string;
  slug: string;
  description: string;
  price: number;
  formatted_price: string;
  job_posts_limit: number;
  profile_views_limit: number;
  cv_downloads_limit: number;
  priority_order: number;
  is_active: boolean;
  plan_type: string;
  plan_color: string;
  features: string[];
  profile_viewing_type?: 'applied_only' | 'all_workers';
  created_at: string;
  updated_at: string;
}

export interface CompanySubscription {
  id: number;
  company_id: number;
  company_subscription_plan_id: number;
  starts_at: string;
  expires_at: string;
  status: 'active' | 'expired' | 'cancelled';
  amount_paid: number;
  payment_method?: string;
  transaction_id?: string;
  cancelled_at?: string;
  cancellation_reason?: string;
  jobs_posted_count: number;
  profile_views_count: number;
  cv_downloads_count: number;
  downloaded_cv_ids: number[];
  remaining_job_posts: number;
  remaining_profile_views: number;
  remaining_cv_downloads: number;
  created_at: string;
  updated_at: string;
  
  // Relationships
  company?: {
    id: number;
    name: string;
    industry: string;
  };
  subscription_plan?: {
    id: number;
    name: string;
    slug: string;
    price: number;
    formatted_price: string;
    job_posts_limit: number;
    profile_views_limit: number;
    cv_downloads_limit: number;
    features: string[];
  };
}

export interface CompanySubscriptionStats {
  total: number;
  active: number;
  expired: number;
  cancelled: number;
}

export interface CompanySubscriptionPlanStats {
  total: number;
  active: number;
  inactive: number;
}

export interface CompanyUsageStats {
  has_subscription: boolean;
  plan_name?: string;
  plan_slug?: string;
  expires_at?: string;
  usage?: {
    jobs_posted: number;
    jobs_limit: number;
    jobs_remaining: number;
    profile_views: number;
    profile_views_limit: number;
    profile_views_remaining: number;
    cv_downloads: number;
    cv_downloads_limit: number;
    cv_downloads_remaining: number;
  };
}

export interface CompanySubscriptionResponse {
  success: boolean;
  message: string;
  data?: CompanySubscription | CompanySubscription[];
}

export interface CompanySubscriptionPlanResponse {
  success: boolean;
  message: string;
  data?: CompanySubscriptionPlan | CompanySubscriptionPlan[];
}

export interface CompanySubscriptionStatsResponse {
  success: boolean;
  data: CompanySubscriptionStats;
}

export interface CompanySubscriptionPlanStatsResponse {
  success: boolean;
  data: CompanySubscriptionPlanStats;
}

export interface CompanyUsageStatsResponse {
  success: boolean;
  data: CompanyUsageStats;
}

export interface CreateCompanySubscriptionRequest {
  company_id: number;
  company_subscription_plan_id: number;
  starts_at?: string;
  expires_at?: string;
  status?: 'active' | 'expired' | 'cancelled';
  amount_paid?: number;
  payment_method?: string;
  transaction_id?: string;
}

export interface UpdateCompanySubscriptionRequest {
  starts_at?: string;
  expires_at?: string;
  status?: 'active' | 'expired' | 'cancelled';
  amount_paid?: number;
  payment_method?: string;
  transaction_id?: string;
  cancellation_reason?: string;
}

export interface CreateCompanySubscriptionPlanRequest {
  name: string;
  slug: string;
  description?: string;
  price: number;
  job_posts_limit: number;
  profile_views_limit: number;
  cv_downloads_limit: number;
  priority_order?: number;
  is_active?: boolean;
  features?: string[];
}

export interface UpdateCompanySubscriptionPlanRequest {
  name?: string;
  slug?: string;
  description?: string;
  price?: number;
  job_posts_limit?: number;
  profile_views_limit?: number;
  cv_downloads_limit?: number;
  priority_order?: number;
  is_active?: boolean;
  features?: string[];
}

export interface UpdateCompanySubscriptionPlanLimitsRequest {
  job_posts_limit?: number;
  profile_views_limit?: number;
  cv_downloads_limit?: number;
}

export interface CheckPermissionRequest {
  action: 'post_job' | 'view_profile' | 'view_worker_profile' | 'contact_worker' | 'view_applications' | 'download_cv';
  worker_id?: number;
}

export interface RecordUsageRequest {
  action: 'job_post' | 'profile_view' | 'cv_download';
  worker_id?: number;
}
