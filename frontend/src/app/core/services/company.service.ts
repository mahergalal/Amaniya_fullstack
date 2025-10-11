import { Injectable, inject, signal } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { Company, CompaniesResponse, ApiResponse } from '../models';

@Injectable({
  providedIn: 'root'
})
export class CompanyService {
  private apiService = inject(ApiService);

  // Signals for reactive state
  companies = signal<Company[]>([]);
  isLoading = signal<boolean>(false);

  /**
   * Get all companies
   */
  getCompanies(params?: any): Observable<ApiResponse<Company[]>> {
    this.isLoading.set(true);
    return this.apiService.get<Company[]>('/companies', params);
  }

  /**
   * Get single company by ID
   */
  getCompany(id: number): Observable<ApiResponse<Company>> {
    return this.apiService.get<Company>(`/companies/${id}`);
  }

  /**
   * Get my company profile
   */
  getMyCompany(): Observable<ApiResponse<Company>> {
    return this.apiService.get<Company>('/me/company');
  }

  /**
   * Create company profile
   */
  createCompany(companyData: Partial<Company>): Observable<ApiResponse<Company>> {
    return this.apiService.post<Company>('/me/company', companyData);
  }

  /**
   * Update my company profile
   */
  updateMyCompany(companyData: Partial<Company>): Observable<ApiResponse<Company>> {
    return this.apiService.put<Company>('/me/company', companyData);
  }

  /**
   * Delete company profile
   */
  deleteMyCompany(): Observable<ApiResponse<void>> {
    return this.apiService.delete<void>('/me/company');
  }

  /**
   * Upload company logo
   */
  uploadLogo(file: File): Observable<ApiResponse<any>> {
    const formData = new FormData();
    formData.append('logo', file);
    return this.apiService.post<any>('/me/company/upload-logo', formData);
  }

  /**
   * Upload company cover photo
   */
  uploadCoverPhoto(file: File): Observable<ApiResponse<any>> {
    const formData = new FormData();
    formData.append('cover_photo', file);
    return this.apiService.post<any>('/me/company/upload-cover-photo', formData);
  }

  /**
   * Get company statistics
   */
  getCompanyStatistics(): Observable<ApiResponse<any>> {
    return this.apiService.get<any>('/me/company/statistics');
  }

  /**
   * Get jobs for a specific company
   */
  getCompanyJobs(companyId: number, params?: any): Observable<ApiResponse<any[]>> {
    return this.apiService.get<any[]>(`/companies/${companyId}/jobs`, params);
  }
}

