export interface ApiResponse<T = any> {
  success: boolean;
  message: string;
  data?: T;
  errors?: Record<string, string[]>;
  pagination?: {
    total: number;
    cursor?: string;
  };
  meta?: {
    current_page?: number;
    per_page?: number;
    total?: number;
    last_page?: number;
    next_cursor?: number;
    has_more?: boolean;
    total_returned?: number;
    [key: string]: any;
  };
}

export interface PaginationMeta {
  current_page: number;
  per_page: number;
  total: number;
  last_page: number;
  from?: number;
  to?: number;
}

// Specific interface for jobs API response
export interface JobsApiResponse {
  data: {
    data: any[];
    meta: {
      total_jobs: number;
      active_jobs: number;
      recent_jobs: number;
      has_remote_jobs: boolean;
      salary_ranges: {
        min_salary: string;
        max_salary: string;
        avg_min_salary: number;
        avg_max_salary: number;
      };
      job_types: Record<string, number>;
      locations: string[];
    };
  };
  message: string;
  pagination: {
    total: number;
    cursor: string;
  };
}

