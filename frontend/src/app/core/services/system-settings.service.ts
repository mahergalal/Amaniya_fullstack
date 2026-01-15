import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models';

export interface SystemSetting {
  key: string;
  value: any;
  type: 'string' | 'boolean' | 'integer' | 'float' | 'json';
  description?: string;
}

export interface CompanyJobPostingSetting {
  key: string;
  value: boolean;
  type: 'boolean';
  description: string;
}

export interface CompanySubscriptionPaymentModeSetting {
  key: string;
  value: boolean;
  type: 'boolean';
  description: string;
}

export interface WorkerSubscriptionPaymentModeSetting {
  key: string;
  value: boolean;
  type: 'boolean';
  description: string;
}

@Injectable({
  providedIn: 'root',
})
export class SystemSettingsService {
  private http = inject(HttpClient);
  private baseUrl = `${environment.apiUrl}/system-settings`;

  /**
   * Get all system settings
   */
  getAllSettings(): Observable<SystemSetting[]> {
    return this.http
      .get<ApiResponse<SystemSetting[]>>(`${this.baseUrl}`)
      .pipe(map((response) => response.data || []));
  }

  /**
   * Get a specific system setting by key
   */
  getSetting(key: string): Observable<SystemSetting> {
    return this.http
      .get<ApiResponse<SystemSetting>>(`${this.baseUrl}/${key}`)
      .pipe(map((response) => response.data!));
  }

  /**
   * Update a system setting
   */
  updateSetting(key: string, value: any): Observable<SystemSetting> {
    return this.http
      .put<ApiResponse<SystemSetting>>(`${this.baseUrl}/${key}`, { value })
      .pipe(map((response) => response.data!));
  }

  /**
   * Get company job posting setting
   */
  getCompanyJobPostingSetting(): Observable<CompanyJobPostingSetting> {
    return this.http
      .get<ApiResponse<CompanyJobPostingSetting>>(
        `${this.baseUrl}/company-job-posting/requires-subscription`
      )
      .pipe(map((response) => response.data!));
  }

  /**
   * Update company job posting setting
   */
  updateCompanyJobPostingSetting(
    requiresSubscription: boolean
  ): Observable<CompanyJobPostingSetting> {
    return this.http
      .put<ApiResponse<CompanyJobPostingSetting>>(
        `${this.baseUrl}/company-job-posting/requires-subscription`,
        { requires_subscription: requiresSubscription }
      )
      .pipe(map((response) => response.data!));
  }

  /**
   * Get company subscription payment mode setting
   */
  getCompanySubscriptionPaymentMode(): Observable<CompanySubscriptionPaymentModeSetting> {
    return this.http
      .get<ApiResponse<CompanySubscriptionPaymentModeSetting>>(
        `${this.baseUrl}/company-subscription/payment-mode`
      )
      .pipe(map((response) => response.data!));
  }

  /**
   * Update company subscription payment mode setting
   */
  updateCompanySubscriptionPaymentMode(
    asRequest: boolean
  ): Observable<CompanySubscriptionPaymentModeSetting> {
    return this.http
      .put<ApiResponse<CompanySubscriptionPaymentModeSetting>>(
        `${this.baseUrl}/company-subscription/payment-mode`,
        { as_request: asRequest }
      )
      .pipe(map((response) => response.data!));
  }

  /**
   * Get worker subscription payment mode setting
   */
  getWorkerSubscriptionPaymentMode(): Observable<WorkerSubscriptionPaymentModeSetting> {
    return this.http
      .get<ApiResponse<WorkerSubscriptionPaymentModeSetting>>(
        `${this.baseUrl}/worker-subscription/payment-mode`
      )
      .pipe(map((response) => response.data!));
  }

  /**
   * Update worker subscription payment mode setting
   */
  updateWorkerSubscriptionPaymentMode(
    asRequest: boolean
  ): Observable<WorkerSubscriptionPaymentModeSetting> {
    return this.http
      .put<ApiResponse<WorkerSubscriptionPaymentModeSetting>>(
        `${this.baseUrl}/worker-subscription/payment-mode`,
        { as_request: asRequest }
      )
      .pipe(map((response) => response.data!));
  }
}
