import { Injectable, inject, signal } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { Notification, NotificationsResponse, ApiResponse } from '../models';

@Injectable({
  providedIn: 'root'
})
export class NotificationService {
  private apiService = inject(ApiService);

  // Signals for reactive state
  notifications = signal<Notification[]>([]);
  unreadCount = signal<number>(0);
  isLoading = signal<boolean>(false);

  /**
   * Get all notifications
   */
  getNotifications(params?: any): Observable<ApiResponse<Notification[]>> {
    this.isLoading.set(true);
    return this.apiService.get<Notification[]>('/notifications', params);
  }

  /**
   * Get unread notifications
   */
  getUnreadNotifications(): Observable<ApiResponse<Notification[]>> {
    return this.apiService.get<Notification[]>('/notifications/unread');
  }

  /**
   * Get notification statistics
   */
  getStatistics(): Observable<ApiResponse<any>> {
    return this.apiService.get<any>('/notifications/statistics');
  }

  /**
   * Get single notification
   */
  getNotification(id: string): Observable<ApiResponse<Notification>> {
    return this.apiService.get<Notification>(`/notifications/${id}`);
  }

  /**
   * Mark notification as read
   */
  markAsRead(id: string): Observable<ApiResponse<void>> {
    return this.apiService.patch<void>(`/notifications/${id}/read`, {});
  }

  /**
   * Mark all notifications as read
   */
  markAllAsRead(): Observable<ApiResponse<void>> {
    return this.apiService.patch<void>('/notifications/mark-all-read', {});
  }

  /**
   * Bulk mark notifications as read
   */
  bulkMarkAsRead(notificationIds: string[]): Observable<ApiResponse<void>> {
    return this.apiService.patch<void>('/notifications/bulk/mark-read', {
      notification_ids: notificationIds
    });
  }

  /**
   * Delete notification
   */
  deleteNotification(id: string): Observable<ApiResponse<void>> {
    return this.apiService.delete<void>(`/notifications/${id}`);
  }

  /**
   * Bulk delete notifications
   */
  bulkDelete(notificationIds: string[]): Observable<ApiResponse<void>> {
    return this.apiService.post<void>('/notifications/bulk/delete', {
      notification_ids: notificationIds
    });
  }
}

