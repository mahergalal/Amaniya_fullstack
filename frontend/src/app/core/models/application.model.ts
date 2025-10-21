// Import WorkerProfile from the existing model
import { WorkerProfile } from './worker-profile.model';

export enum ApplicationStatus {
  APPLIED = 'applied',
  UNDER_REVIEW = 'under_review',
  ACCEPTED = 'accepted',
  REJECTED = 'rejected'
}

export interface Worker {
  id: number;
  name: string;
  email: string;
  profile_photo_path?: string;
  worker_profile?: WorkerProfile;
}

export interface Application {
  id: number;
  job_id: number;
  worker_id: number;
  status: ApplicationStatus;
  formatted_status: string;
  status_color: string;
  cover_letter?: string;
  created_at: string;
  updated_at: string;
  job?: {
    id: number;
    title: string;
    company_id: number;
    location?: string;
    type?: string;
    salary_min?: number;
    salary_max?: number;
    company?: {
      name: string;
    };
  };
  worker?: Worker;
  worker_profile?: WorkerProfile;
  is_pending: boolean;
  is_under_review: boolean;
  is_accepted: boolean;
  is_rejected: boolean;
  applied_ago: string;
  days_since_applied: number;
  last_updated_ago: string;
}

export interface ApplicationsResponse {
  success: boolean;
  message: string;
  data: Application[] | {
    applications: Application[];
    job_id: number;
    count: number;
  };
  meta?: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}