import { Injectable, inject, signal } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { Application, ApplicationsResponse, ApplyJobRequest, ApiResponse } from '../models';

@Injectable({
  providedIn: 'root'
})
export class ApplicationService {
  private apiService = inject(ApiService);

  // Signals for reactive state
  applications = signal<Application[]>([]);
  isLoading = signal<boolean>(false);

  /**
   * Get all applications (with role-based filtering)
   */
  getApplications(params?: any): Observable<ApiResponse<Application[]>> {
    this.isLoading.set(true);
    return this.apiService.get<Application[]>('/applications', params);
  }

  /**
   * Get my applications (worker view)
   */
  getMyApplications(params?: any): Observable<ApiResponse<Application[]>> {
    this.isLoading.set(true);
    return this.apiService.get<Application[]>('/me/applications', params);
  }

  /**
   * Get single application by ID
   */
  getApplication(id: number): Observable<ApiResponse<Application>> {
    return this.apiService.get<Application>(`/applications/${id}`);
  }

  /**
   * Apply for a job
   */
  applyForJob(jobId: number, data: ApplyJobRequest): Observable<ApiResponse<Application>> {
    return this.apiService.post<Application>(`/jobs/${jobId}/apply`, data);
  }

  /**
   * Update application status (Company/HR only)
   */
  updateApplicationStatus(id: number, status: string): Observable<ApiResponse<Application>> {
    return this.apiService.patch<Application>(`/applications/${id}/status`, { status });
  }

  /**
   * Bulk update application status
   */
  bulkUpdateStatus(applicationIds: number[], status: string): Observable<ApiResponse<any>> {
    return this.apiService.patch<any>('/applications/bulk/status', {
      application_ids: applicationIds,
      status
    });
  }

  /**
   * Withdraw application (Worker only)
   */
  withdrawApplication(id: number): Observable<ApiResponse<void>> {
    return this.apiService.delete<void>(`/applications/${id}`);
  }

  /**
   * Get applications for a specific job (Company/HR only)
   */
  getJobApplications(jobId: number, params?: any): Observable<ApiResponse<Application[]>> {
    return this.apiService.get<Application[]>(`/applications/job/${jobId}`, params);
  }

  /**
   * Get application statistics
   */
  getApplicationStatistics(): Observable<ApiResponse<any>> {
    return this.apiService.get<any>('/me/applications/statistics');
  }
}

