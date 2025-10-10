import { Company } from './company.model';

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
  description: string;
  requirements: string;
  salary_min?: number;
  salary_max?: number;
  location: string;
  type: JobType;
  status: JobStatus;
  experience_required?: string;
  created_at: string;
  updated_at: string;
  company?: Company;
  applications_count?: number;
  salary_range?: string;
  formatted_type?: string;
}

export interface JobSearchParams {
  keyword?: string;
  location?: string;
  type?: JobType;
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

