export enum CompanySize {
  STARTUP = 'startup',
  SMALL = 'small',
  MEDIUM = 'medium',
  LARGE = 'large',
  ENTERPRISE = 'enterprise'
}

export interface Company {
  id: number;
  user_id: number;
  name: string;
  type?: string;
  company_type?: string; // API field name
  industry: string;
  size: CompanySize;
  location: string;
  description: string;
  logo_path?: string;
  cover_photo_path?: string;
  created_at: string;
  updated_at: string;
  logo_url?: string;
  active_jobs_count?: number;
  formatted_size?: string;
  
  // Additional fields for company profile
  website_url?: string;
  city?: string;
  country?: string;
  address?: string;
  postal_code?: string;
  contact_email?: string;
  contact_person_name?: string;
  contact_person_designation?: string;
  contact_phone?: string;
  
  // Statistics from API
  detailed_statistics?: {
    total_applications: number;
    pending_applications: number;
    jobs_by_status: {
      active: number;
      inactive: number;
      closed: number;
    };
  };
}

export interface CompaniesResponse {
  success: boolean;
  message: string;
  data: Company[];
  meta?: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}

