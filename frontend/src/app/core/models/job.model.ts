import { Company } from './company.model';
import { JobCategory } from './job-category.model';

export enum JobType {
  FULL_TIME = 'full_time',
  PART_TIME = 'part_time',
  CONTRACT = 'contract',
  FREELANCE = 'freelance',
  INTERNSHIP = 'internship'
}

export enum JobStatus {
  ACTIVE = 'active',
  INACTIVE = 'inactive',
  CLOSED = 'closed'
}

export interface Job {
  id: number;
  company_id: number;
  user_id: number;
  title: string;
  description: string | null;
  requirements: string | null;
  salary_min?: number;
  salary_max?: number;
  location: string;
  country?: string;
  city?: string;
  type: JobType;
  status: JobStatus;
  category?: JobCategory;
  experience_required?: string;
  created_at: string;
  updated_at: string;
  company?: Company;
  applications_count?: number;
  views_count?: number;
  salary_range?: string;
  formatted_type?: string;
  formatted_country?: string;
  formatted_category?: string;
  posted_ago?: string;
  is_recent?: boolean;
  days_since_posted?: number;
  slug?: string;
  share_url?: string;
  is_accepting_applications?: boolean;
  user_has_applied?: boolean;
}

export interface JobSearchParams {
  search?: string;  // API expects 'search', not 'keyword'
  location?: string;
  type?: JobType;
  category?: JobCategory;
  salary_min?: number;
  salary_max?: number;
  page?: number;
  per_page?: number;
}

export interface JobsResponse {
  success: boolean;
  message: string;
  data: Job[];
  meta?: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}

