import { Job } from './job.model';
import { WorkerProfile } from './worker-profile.model';

export enum ApplicationStatus {
  APPLIED = 'applied',
  UNDER_REVIEW = 'under_review',
  ACCEPTED = 'accepted',
  REJECTED = 'rejected'
}

export interface Application {
  id: number;
  job_id: number;
  worker_id: number;
  status: ApplicationStatus;
  cover_letter?: string;
  created_at: string;
  updated_at: string;
  job?: Job;
  worker_profile?: WorkerProfile;
  formatted_status?: string;
  status_color?: string;
}

export interface ApplicationsResponse {
  success: boolean;
  message: string;
  data: Application[];
  meta?: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}

export interface ApplyJobRequest {
  cover_letter?: string;
}

