import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { ApiResponse } from '../models/api-response.model';
import { 
  SubscriptionPlan, 
  UserSubscription, 
  SubscriptionStats, 
  UserSubscriptionStats,
  CreateSubscriptionPlanRequest,
  UpdateSubscriptionPlanRequest,
  CreateUserSubscriptionRequest,
  UpdateUserSubscriptionRequest,
  SubscriptionRequest,
  SubscriptionRequestStats,
  CreateSubscriptionRequestRequest,
  RejectSubscriptionRequestRequest
} from '../models/subscription.model';

@Injectable({
  providedIn: 'root'
})
export class SubscriptionService {
  private apiService = inject(ApiService);

  // Subscription Plans
  getActivePlans(): Observable<ApiResponse<SubscriptionPlan[]>> {
    return this.apiService.get('/subscriptions/plans/active');
  }

  getAllPlans(page: number = 1, limit: number = 15): Observable<ApiResponse<SubscriptionPlan[]>> {
    return this.apiService.get('/subscriptions/plans', { page, limit });
  }

  getPlanById(id: number): Observable<ApiResponse<SubscriptionPlan>> {
    return this.apiService.get(`/subscriptions/plans/${id}`);
  }

  createPlan(plan: CreateSubscriptionPlanRequest): Observable<ApiResponse<SubscriptionPlan>> {
    return this.apiService.post('/subscriptions/plans', plan);
  }

  updatePlan(id: number, plan: UpdateSubscriptionPlanRequest): Observable<ApiResponse<SubscriptionPlan>> {
    return this.apiService.put(`/subscriptions/plans/${id}`, plan);
  }

  deletePlan(id: number): Observable<ApiResponse<void>> {
    return this.apiService.delete(`/subscriptions/plans/${id}`);
  }

  togglePlanStatus(id: number): Observable<ApiResponse<SubscriptionPlan>> {
    return this.apiService.patch(`/subscriptions/plans/${id}/toggle-status`, {});
  }

  getPlanStats(): Observable<ApiResponse<SubscriptionStats>> {
    return this.apiService.get('/subscriptions/plans-stats');
  }

  // User Subscriptions
  getAllUserSubscriptions(page: number = 1, limit: number = 15): Observable<ApiResponse<UserSubscription[]>> {
    return this.apiService.get('/subscriptions/user-subscriptions', { page, limit });
  }

  getUserSubscriptions(userId: number): Observable<ApiResponse<UserSubscription[]>> {
    return this.apiService.get(`/subscriptions/user-subscriptions/user/${userId}`);
  }

  getUserActiveSubscription(userId: number): Observable<ApiResponse<UserSubscription | null>> {
    return this.apiService.get(`/subscriptions/user-subscriptions/user/${userId}/active`);
  }

  getMySubscriptions(): Observable<ApiResponse<UserSubscription[]>> {
    return this.apiService.get('/subscriptions/my-subscriptions');
  }

  getMyActiveSubscription(): Observable<ApiResponse<UserSubscription | null>> {
    return this.apiService.get('/subscriptions/my-subscription');
  }

  createUserSubscription(subscription: CreateUserSubscriptionRequest): Observable<ApiResponse<UserSubscription>> {
    return this.apiService.post('/subscriptions/user-subscriptions', subscription);
  }

  updateUserSubscription(id: number, subscription: UpdateUserSubscriptionRequest): Observable<ApiResponse<UserSubscription>> {
    return this.apiService.put(`/subscriptions/user-subscriptions/${id}`, subscription);
  }

  deleteUserSubscription(id: number): Observable<ApiResponse<void>> {
    return this.apiService.delete(`/subscriptions/user-subscriptions/${id}`);
  }

  cancelUserSubscription(id: number, reason?: string): Observable<ApiResponse<UserSubscription>> {
    return this.apiService.patch(`/subscriptions/user-subscriptions/${id}/cancel`, { reason });
  }

  extendUserSubscription(id: number, months: number): Observable<ApiResponse<UserSubscription>> {
    return this.apiService.patch(`/subscriptions/user-subscriptions/${id}/extend`, { months });
  }

  getUserSubscriptionStats(): Observable<ApiResponse<UserSubscriptionStats>> {
    return this.apiService.get('/subscriptions/user-subscriptions-stats');
  }

  getExpiringSubscriptions(days: number = 7): Observable<ApiResponse<UserSubscription[]>> {
    return this.apiService.get('/subscriptions/user-subscriptions/expiring', { days });
  }

  // Professional Payment Methods
  createStripePayment(subscriptionPlanId: number): Observable<ApiResponse<{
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
    return this.apiService.post('/payments/stripe/create', { subscription_plan_id: subscriptionPlanId });
  }

  createPayPalPayment(subscriptionPlanId: number): Observable<ApiResponse<{approval_url: string, payment_id: string}>> {
    return this.apiService.post('/payments/paypal/create', { subscription_plan_id: subscriptionPlanId });
  }

  getPaymentMethods(): Observable<ApiResponse<any[]>> {
    return this.apiService.get('/payments/methods');
  }

  verifyPayment(transactionId: string, paymentMethod: string): Observable<ApiResponse<any>> {
    return this.apiService.post('/payments/verify', { transaction_id: transactionId, payment_method: paymentMethod });
  }

  getPaymentHistory(): Observable<ApiResponse<UserSubscription[]>> {
    return this.apiService.get('/payments/history');
  }

  // Legacy payment method (keeping for backward compatibility)
  processPayment(paymentData: any): Observable<ApiResponse<unknown>> {
    return this.apiService.post('/payments/process', paymentData);
  }

  // Subscription Requests
  getAllSubscriptionRequests(page: number = 1, limit: number = 15, status?: string): Observable<ApiResponse<SubscriptionRequest[]>> {
    const params: any = { page, limit };
    if (status) {
      params.status = status;
    }
    return this.apiService.get('/subscriptions/subscription-requests', params);
  }

  createSubscriptionRequest(request: CreateSubscriptionRequestRequest): Observable<ApiResponse<SubscriptionRequest>> {
    return this.apiService.post('/subscriptions/subscription-requests', request);
  }

  approveSubscriptionRequest(id: number): Observable<ApiResponse<SubscriptionRequest>> {
    return this.apiService.post(`/subscriptions/subscription-requests/${id}/approve`, {});
  }

  rejectSubscriptionRequest(id: number, reason?: string): Observable<ApiResponse<SubscriptionRequest>> {
    return this.apiService.post(`/subscriptions/subscription-requests/${id}/reject`, { reason });
  }

  getSubscriptionRequestStats(): Observable<ApiResponse<SubscriptionRequestStats>> {
    return this.apiService.get('/subscriptions/subscription-requests/stats');
  }

  // Get current user's subscription requests
  getMySubscriptionRequests(): Observable<ApiResponse<SubscriptionRequest[]>> {
    return this.apiService.get('/subscriptions/my-subscription-requests');
  }
}
