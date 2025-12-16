import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApplicationsResponse } from '../models/application.model';

@Injectable({
  providedIn: 'root'
})
export class ApplicationService {
  private http = inject(HttpClient);
  private apiUrl = environment.apiUrl;

  /**
   * Get applications for a specific job
   * Match scores are automatically calculated when applications are created, so they're always included
   */
  getJobApplications(jobId: number): Observable<ApplicationsResponse> {
    return this.http.get<ApplicationsResponse>(`${this.apiUrl}/applications/job/${jobId}`);
  }

  /**
   * Get all applications for the current user
   */
  getMyApplications(params?: any): Observable<ApplicationsResponse> {
    return this.http.get<ApplicationsResponse>(`${this.apiUrl}/me/applications`, { params });
  }

  /**
   * Get all applications (for admin/company)
   */
  getApplications(params?: any): Observable<ApplicationsResponse> {
    return this.http.get<ApplicationsResponse>(`${this.apiUrl}/applications`, { params });
  }

  /**
   * Get all applications for the current company
   */
  getCompanyApplications(params?: any): Observable<ApplicationsResponse> {
    return this.http.get<ApplicationsResponse>(`${this.apiUrl}/applications`, { params });
  }

  /**
   * Get application by ID
   */
  getApplication(applicationId: number): Observable<any> {
    return this.http.get(`${this.apiUrl}/applications/${applicationId}`);
  }

  /**
   * Update application status
   */
  updateApplicationStatus(applicationId: number, status: string): Observable<any> {
    return this.http.patch(`${this.apiUrl}/applications/${applicationId}/status`, { status });
  }

  /**
   * Withdraw application
   */
  withdrawApplication(applicationId: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/applications/${applicationId}`);
  }

  /**
   * Apply for a job
   */
  applyForJob(jobId: number, coverLetter: string): Observable<any> {
    return this.http.post(`${this.apiUrl}/jobs/${jobId}/apply`, { cover_letter: coverLetter });
  }

  /**
   * Get application statistics
   */
  getApplicationStatistics(): Observable<any> {
    return this.http.get(`${this.apiUrl}/me/applications/statistics`);
  }
}