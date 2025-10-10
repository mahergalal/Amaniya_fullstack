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

