import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models';

export interface SubscriptionRequest {
  id: number;
  company_id: number;
  company?: {
    id: number;
    name: string;
    email: string;
  };
  company_subscription_plan_id: number;
  subscription_plan?: {
    id: number;
    name: string;
    slug: string;
    price: number;
    formatted_price: string;
    description?: string;
    job_posts_limit: number;
    profile_views_limit: number;
    cv_downloads_limit: number;
    profile_viewing_type: string;
  };
  contact_name: string;
  contact_email: string;
  contact_phone: string;
  country: string;
  city: string;
  status: 'pending' | 'approved' | 'rejected';
  admin_notes?: string;
  reviewed_by?: number;
  reviewer?: {
    id: number;
    name: string;
    email: string;
  };
  reviewed_at?: string;
  created_at: string;
  updated_at: string;
}

export interface SubscriptionRequestStats {
  total: number;
  pending: number;
  approved: number;
  rejected: number;
}

export interface CreateSubscriptionRequestData {
  company_id: number;
  company_subscription_plan_id: number;
  contact_name: string;
  contact_email: string;
  contact_phone: string;
  country: string;
  city: string;
}

export interface ApproveRejectData {
  admin_notes?: string;
}

@Injectable({
  providedIn: 'root',
})
export class SubscriptionRequestService {
  private http = inject(HttpClient);
  private baseUrl = `${environment.apiUrl}/company-subscriptions`;

  /**
   * Get all subscription requests (Admin only)
   */
  getAllRequests(page: number = 1, perPage: number = 15, status?: string): Observable<{
    requests: SubscriptionRequest[];
    pagination: any;
  }> {
    const params: any = { page, per_page: perPage };
    if (status) {
      params.status = status;
    }
    
    return this.http
      .get<ApiResponse<{ requests: SubscriptionRequest[]; pagination: any }>>(`${this.baseUrl}/requests`, { params })
      .pipe(map((response) => response.data || { requests: [], pagination: {} }));
  }

  /**
   * Get current company's subscription requests
   */
  getMyRequests(): Observable<SubscriptionRequest[]> {
    return this.http
      .get<ApiResponse<SubscriptionRequest[]>>(`${this.baseUrl}/my-requests`)
      .pipe(map((response) => response.data || []));
  }

  /**
   * Create a new subscription request
   */
  createRequest(data: CreateSubscriptionRequestData): Observable<SubscriptionRequest> {
    return this.http
      .post<ApiResponse<SubscriptionRequest>>(`${this.baseUrl}/requests`, data)
      .pipe(map((response) => response.data!));
  }

  /**
   * Approve a subscription request (Admin only)
   */
  approveRequest(requestId: number, data?: ApproveRejectData): Observable<SubscriptionRequest> {
    return this.http
      .post<ApiResponse<SubscriptionRequest>>(`${this.baseUrl}/requests/${requestId}/approve`, data || {})
      .pipe(map((response) => response.data!));
  }

  /**
   * Reject a subscription request (Admin only)
   */
  rejectRequest(requestId: number, data?: ApproveRejectData): Observable<SubscriptionRequest> {
    return this.http
      .post<ApiResponse<SubscriptionRequest>>(`${this.baseUrl}/requests/${requestId}/reject`, data || {})
      .pipe(map((response) => response.data!));
  }

  /**
   * Get subscription request statistics (Admin only)
   */
  getRequestStats(): Observable<SubscriptionRequestStats> {
    return this.http
      .get<ApiResponse<SubscriptionRequestStats>>(`${this.baseUrl}/requests-stats`)
      .pipe(map((response) => response.data!));
  }
}

