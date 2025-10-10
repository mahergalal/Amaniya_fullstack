import { Injectable, inject, signal } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { ApiResponse } from '../models';

export interface JobAlert {
  id: number;
  title: string;
  keywords: string[];
  location?: string;
  job_type?: string;
  experience_level?: string;
  salary_range?: {
    min: number;
    max: number;
  };
  is_active: boolean;
  frequency: 'daily' | 'weekly' | 'monthly';
  created_at: string;
  updated_at: string;
}

@Injectable({
  providedIn: 'root'
})
export class JobAlertService {
  private apiService = inject(ApiService);

  // Signals for reactive state
  alerts = signal<JobAlert[]>([]);
  isLoading = signal<boolean>(false);

  /**
   * Get all job alerts for current user
   */
  getJobAlerts(): Observable<ApiResponse<JobAlert[]>> {
    this.isLoading.set(true);
    return this.apiService.get<JobAlert[]>('/job-alerts');
  }

  /**
   * Create new job alert
   */
  createJobAlert(alertData: Partial<JobAlert>): Observable<ApiResponse<JobAlert>> {
    return this.apiService.post<JobAlert>('/job-alerts', alertData);
  }

  /**
   * Update job alert
   */
  updateJobAlert(id: number, alertData: Partial<JobAlert>): Observable<ApiResponse<JobAlert>> {
    return this.apiService.put<JobAlert>(`/job-alerts/${id}`, alertData);
  }

  /**
   * Delete job alert
   */
  deleteJobAlert(id: number): Observable<ApiResponse<void>> {
    return this.apiService.delete<void>(`/job-alerts/${id}`);
  }

  /**
   * Toggle job alert status
   */
  toggleAlertStatus(id: number): Observable<ApiResponse<JobAlert>> {
    return this.apiService.patch<JobAlert>(`/job-alerts/${id}/toggle`, {});
  }

  /**
   * Get jobs matching alert criteria
   */
  getMatchingJobs(alertId: number): Observable<ApiResponse<any>> {
    return this.apiService.get<any>(`/job-alerts/${alertId}/matching-jobs`);
  }
}
