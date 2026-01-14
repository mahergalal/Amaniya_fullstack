import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable, of } from 'rxjs';
import { map, catchError } from 'rxjs/operators';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models';
import {
  CompanySubscriptionPlan,
  CompanySubscription,
  CompanySubscriptionStats,
  CompanySubscriptionPlanStats,
  CompanyUsageStats,
  CompanySubscriptionResponse,
  CompanySubscriptionPlanResponse,
  CompanySubscriptionStatsResponse,
  CompanySubscriptionPlanStatsResponse,
  CompanyUsageStatsResponse,
  CreateCompanySubscriptionRequest,
  UpdateCompanySubscriptionRequest,
  CreateCompanySubscriptionPlanRequest,
  UpdateCompanySubscriptionPlanRequest,
  UpdateCompanySubscriptionPlanLimitsRequest,
  CheckPermissionRequest,
  RecordUsageRequest
} from '../models/company-subscription.model';

@Injectable({
  providedIn: 'root'
})
export class CompanySubscriptionService {
  private http = inject(HttpClient);
  private baseUrl = `${environment.apiUrl}/company-subscriptions`;

  // Company Subscription Plans
  getActivePlans(): Observable<CompanySubscriptionPlan[]> {
    return this.http.get<{data: CompanySubscriptionPlan[]}>(`${this.baseUrl}/plans/active`)
      .pipe(map(response => response.data));
  }

  getAllPlans(): Observable<CompanySubscriptionPlan[]> {
    return this.http.get<CompanySubscriptionPlan[]>(`${this.baseUrl}/plans`);
  }

  getPlanById(id: number): Observable<CompanySubscriptionPlanResponse> {
    return this.http.get<CompanySubscriptionPlanResponse>(`${this.baseUrl}/plans/${id}`);
  }

  createPlan(plan: CreateCompanySubscriptionPlanRequest): Observable<CompanySubscriptionPlanResponse> {
    return this.http.post<CompanySubscriptionPlanResponse>(`${this.baseUrl}/plans`, plan);
  }

  updatePlan(id: number, plan: UpdateCompanySubscriptionPlanRequest): Observable<CompanySubscriptionPlanResponse> {
    return this.http.put<CompanySubscriptionPlanResponse>(`${this.baseUrl}/plans/${id}`, plan);
  }

  deletePlan(id: number): Observable<CompanySubscriptionPlanResponse> {
    return this.http.delete<CompanySubscriptionPlanResponse>(`${this.baseUrl}/plans/${id}`);
  }

  togglePlanStatus(id: number): Observable<CompanySubscriptionPlanResponse> {
    return this.http.patch<CompanySubscriptionPlanResponse>(`${this.baseUrl}/plans/${id}/toggle-status`, {});
  }

  updatePlanLimits(id: number, limits: UpdateCompanySubscriptionPlanLimitsRequest): Observable<CompanySubscriptionPlanResponse> {
    return this.http.patch<CompanySubscriptionPlanResponse>(`${this.baseUrl}/plans/${id}/update-limits`, limits);
  }

  getPlanStats(): Observable<CompanySubscriptionPlanStatsResponse> {
    return this.http.get<CompanySubscriptionPlanStatsResponse>(`${this.baseUrl}/plans-stats`);
  }

  searchPlans(query: string): Observable<CompanySubscriptionPlan[]> {
    const params = new HttpParams().set('q', query);
    return this.http.get<CompanySubscriptionPlan[]>(`${this.baseUrl}/plans/search`, { params });
  }

  // Company Subscriptions
  getAllSubscriptions(page: number = 1, perPage: number = 15): Observable<CompanySubscription[]> {
    const params = new HttpParams()
      .set('page', page.toString())
      .set('per_page', perPage.toString());
    return this.http.get<{data: CompanySubscription[]} | CompanySubscription[]>(`${this.baseUrl}/subscriptions`, { params })
      .pipe(
        map(response => {
          // Handle Laravel paginated response or direct array
          if (Array.isArray(response)) {
            return response;
          }
          if (response && 'data' in response && Array.isArray(response.data)) {
            return response.data;
          }
          return [];
        })
      );
  }

  getActiveSubscriptions(): Observable<CompanySubscription[]> {
    return this.http.get<CompanySubscription[]>(`${this.baseUrl}/subscriptions/active`);
  }

  getSubscriptionById(id: number): Observable<CompanySubscriptionResponse> {
    return this.http.get<CompanySubscriptionResponse>(`${this.baseUrl}/subscriptions/${id}`);
  }

  createSubscription(subscription: CreateCompanySubscriptionRequest): Observable<CompanySubscriptionResponse> {
    return this.http.post<CompanySubscriptionResponse>(`${this.baseUrl}/subscriptions`, subscription);
  }

  updateSubscription(id: number, subscription: UpdateCompanySubscriptionRequest): Observable<CompanySubscriptionResponse> {
    return this.http.put<CompanySubscriptionResponse>(`${this.baseUrl}/subscriptions/${id}`, subscription);
  }

  cancelSubscription(id: number, reason?: string): Observable<CompanySubscriptionResponse> {
    const body = reason ? { reason } : {};
    return this.http.patch<CompanySubscriptionResponse>(`${this.baseUrl}/subscriptions/${id}/cancel`, body);
  }

  renewSubscription(id: number): Observable<CompanySubscriptionResponse> {
    return this.http.patch<CompanySubscriptionResponse>(`${this.baseUrl}/subscriptions/${id}/renew`, {});
  }

  getSubscriptionStats(): Observable<CompanySubscriptionStatsResponse> {
    return this.http.get<CompanySubscriptionStatsResponse>(`${this.baseUrl}/subscriptions-stats`);
  }

  getExpiringSoon(days: number = 7): Observable<CompanySubscription[]> {
    const params = new HttpParams().set('days', days.toString());
    return this.http.get<CompanySubscription[]>(`${this.baseUrl}/subscriptions/expiring-soon`, { params });
  }

  // Stripe/Nomod Payment Methods
  // Response can be either Stripe (client_secret) or Nomod (checkout_url/url)
  createStripePayment(companySubscriptionPlanId: number): Observable<ApiResponse<{
    client_secret?: string;
    payment_intent_id?: string;
    checkout_url?: string;
    url?: string;
    payment_id?: string;
    link_id?: string;
    checkout_id?: string;
    plan_id?: number;
    reference_id?: string;
  }>> {
    return this.http.post<ApiResponse<{
      client_secret?: string;
      payment_intent_id?: string;
      checkout_url?: string;
      url?: string;
      payment_id?: string;
      link_id?: string;
      plan_id?: number;
      reference_id?: string;
    }>>(
      `${this.baseUrl}/stripe/create-payment`,
      { company_subscription_plan_id: companySubscriptionPlanId }
    );
  }

  confirmStripePayment(
    paymentIntentId: string, 
    companySubscriptionPlanId: number,
    cardDetails: {
      card_number: string;
      expiry_date: string;
      cvv: string;
      cardholder_name: string;
    }
  ): Observable<CompanySubscriptionResponse> {
    return this.http.post<CompanySubscriptionResponse>(
      `${this.baseUrl}/stripe/confirm-payment`,
      {
        payment_intent_id: paymentIntentId,
        company_subscription_plan_id: companySubscriptionPlanId,
        ...cardDetails
      }
    );
  }

  // Company-specific subscription management
  getCompanySubscriptions(companyId: number): Observable<CompanySubscription[]> {
    return this.http.get<CompanySubscription[]>(`${this.baseUrl}/company/${companyId}/subscriptions`);
  }

  getCompanyActiveSubscription(companyId: number): Observable<CompanySubscriptionResponse> {
    return this.http.get<CompanySubscriptionResponse>(`${this.baseUrl}/company/${companyId}/active-subscription`).pipe(
      catchError((error: any) => {
        // 404 is expected when there's no active subscription - return empty response
        if (error.status === 404) {
          return of({
            success: false,
            message: 'No active subscription found',
            data: undefined
          } as CompanySubscriptionResponse);
        }
        // Re-throw other errors
        throw error;
      })
    );
  }

  getCompanyUsageStats(companyId: number): Observable<CompanyUsageStatsResponse> {
    return this.http.get<CompanyUsageStatsResponse>(`${this.baseUrl}/company/${companyId}/usage-stats`);
  }

  checkCompanyPermission(companyId: number, request: CheckPermissionRequest): Observable<{ success: boolean; data: { can_perform: boolean; action: string } }> {
    const params = new HttpParams()
      .set('action', request.action)
      .set('worker_id', request.worker_id?.toString() || '');
    return this.http.get<{ success: boolean; data: { can_perform: boolean; action: string } }>(`${this.baseUrl}/company/${companyId}/check-permission`, { params });
  }

  recordCompanyUsage(companyId: number, request: RecordUsageRequest): Observable<{ success: boolean; message: string }> {
    return this.http.post<{ success: boolean; message: string }>(`${this.baseUrl}/company/${companyId}/record-usage`, request);
  }

  // Helper methods
  canCompanyPostJob(companyId: number): Observable<boolean> {
    return this.checkCompanyPermission(companyId, { action: 'post_job' }).pipe(
      map(response => !!response?.data?.can_perform),
      catchError(() => of(false))
    );
  }

  canCompanyViewProfile(companyId: number): Observable<boolean> {
    return this.checkCompanyPermission(companyId, { action: 'view_profile' }).pipe(
      map(response => !!response?.data?.can_perform),
      catchError(() => of(false))
    );
  }

  canCompanyDownloadCV(companyId: number, workerId: number): Observable<boolean> {
    return this.checkCompanyPermission(companyId, { action: 'download_cv', worker_id: workerId }).pipe(
      map(response => !!response?.data?.can_perform),
      catchError(() => of(false))
    );
  }

  canCompanyViewWorkerProfile(companyId: number, workerId: number): Observable<boolean> {
    return this.checkCompanyPermission(companyId, { action: 'view_worker_profile', worker_id: workerId }).pipe(
      map(response => {
        const canPerform = !!response?.data?.can_perform;
        return canPerform;
      }),
      catchError((error) => {
        //error('canCompanyViewWorkerProfile error:', error);
        return of(false);
      })
    );
  }

  canCompanyContactWorker(companyId: number, workerId: number): Observable<boolean> {
    return this.checkCompanyPermission(companyId, { action: 'contact_worker', worker_id: workerId }).pipe(
      map(response => !!response?.data?.can_perform),
      catchError(() => of(false))
    );
  }

  canCompanyViewApplications(companyId: number): Observable<boolean> {
    return this.checkCompanyPermission(companyId, { action: 'view_applications' }).pipe(
      map(response => !!response?.data?.can_perform),
      catchError(() => of(false))
    );
  }

  recordJobPost(companyId: number): Observable<boolean> {
    return this.recordCompanyUsage(companyId, { action: 'job_post' }).pipe(
      map(response => !!response?.success),
      catchError(() => of(false))
    );
  }

  recordProfileView(companyId: number): Observable<boolean> {
    return this.recordCompanyUsage(companyId, { action: 'profile_view' }).pipe(
      map(response => !!response?.success),
      catchError(() => of(false))
    );
  }

  recordCvDownload(companyId: number, workerId: number): Observable<boolean> {
    return this.recordCompanyUsage(companyId, { action: 'cv_download', worker_id: workerId }).pipe(
      map(response => !!response?.success),
      catchError(() => of(false))
    );
  }
}
