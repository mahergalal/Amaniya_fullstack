import { Injectable, inject, signal } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { ViewTrackingService } from './view-tracking.service';
import { Job, JobsResponse, JobSearchParams, ApiResponse } from '../models';

@Injectable({
  providedIn: 'root'
})
export class JobService {
  private apiService = inject(ApiService);
  private viewTrackingService = inject(ViewTrackingService);

  // Signals for reactive state
  jobs = signal<Job[]>([]);
  isLoading = signal<boolean>(false);

  /**
   * Get all jobs with optional filters
   */
  getJobs(params?: JobSearchParams): Observable<ApiResponse<Job[]>> {
    this.isLoading.set(true);
    return this.apiService.get<Job[]>('/jobs', params);
  }

  /**
   * Search jobs
   */
  searchJobs(params: JobSearchParams): Observable<ApiResponse<Job[]>> {
    this.isLoading.set(true);
    return this.apiService.get<Job[]>('/jobs', params);
  }

  /**
   * Get recent jobs
   */
  getRecentJobs(): Observable<ApiResponse<Job[]>> {
    return this.apiService.get<Job[]>('/jobs/recent');
  }

  /**
   * Get single job by ID
   */
  getJob(id: number): Observable<ApiResponse<Job>> {
    return this.apiService.get<Job>(`/jobs/${id}`);
  }

  /**
   * Get recommended jobs for current user
   */
  getRecommendedJobs(): Observable<ApiResponse<Job[]>> {
    return this.apiService.get<Job[]>('/me/recommended-jobs');
  }

  /**
   * Get jobs for the authenticated company
   */
  getCompanyJobs(params?: JobSearchParams): Observable<ApiResponse<Job[]>> {
    this.isLoading.set(true);
    return this.apiService.get<Job[]>('/me/company/jobs', params);
  }

  /**
   * Get company jobs with cursor-based pagination
   */
  getCompanyJobsWithCursor(params?: JobSearchParams & { cursor?: number | null }): Observable<ApiResponse<Job[]>> {
    this.isLoading.set(true);
    return this.apiService.get<Job[]>('/me/company/jobs', params);
  }

  /**
   * Create new job (Company Admin/HR only)
   */
  createJob(jobData: Partial<Job>): Observable<ApiResponse<Job>> {
    return this.apiService.post<Job>('/jobs', jobData);
  }

  /**
   * Update job
   */
  updateJob(id: number, jobData: Partial<Job>): Observable<ApiResponse<Job>> {
    return this.apiService.put<Job>(`/jobs/${id}`, jobData);
  }

  /**
   * Delete job
   */
  deleteJob(id: number): Observable<ApiResponse<void>> {
    return this.apiService.delete<void>(`/jobs/${id}`);
  }

  /**
   * Update job status
   */
  updateJobStatus(id: number, status: string): Observable<ApiResponse<Job>> {
    return this.apiService.patch<Job>(`/jobs/${id}/status`, { status });
  }

  /**
   * Get job statistics
   */
  getJobStatistics(id: number): Observable<ApiResponse<any>> {
    return this.apiService.get<any>(`/jobs/${id}/statistics`);
  }

  /**
   * Increment job view count (only if not already viewed by this user)
   */
  incrementJobView(id: number): Observable<ApiResponse<void>> {
    // Check if this job has already been viewed by the current user
    if (this.viewTrackingService.hasViewedJob(id)) {
      // Return a mock observable that doesn't make an API call
      return new Observable(observer => {
        observer.next({ success: true, message: 'Already viewed', data: undefined });
        observer.complete();
      });
    }

    // Mark the job as viewed before making the API call
    this.viewTrackingService.markJobAsViewed(id);
    
    // Make the API call to increment the view count
    return this.apiService.post<void>(`/jobs/${id}/view`, {});
  }

  /**
   * Clear all viewed jobs (useful for testing or user logout)
   */
  clearViewedJobs(): void {
    this.viewTrackingService.clearViewedJobs();
  }

  /**
   * Get the count of viewed jobs
   */
  getViewedJobsCount(): number {
    return this.viewTrackingService.getViewedJobsCount();
  }
}

