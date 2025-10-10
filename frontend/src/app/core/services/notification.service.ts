import { Injectable, inject, signal } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { ApiResponse } from '../models';

export interface Notification {
  id: number;
  type: string;
  title: string;
  message: string;
  is_read: boolean;
  created_at: string;
  data?: any;
}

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
   * Get all notifications for current user
   */
  getNotifications(params?: any): Observable<ApiResponse<Notification[]>> {
    this.isLoading.set(true);
    return this.apiService.get<Notification[]>('/notifications', params);
  }

  /**
   * Mark notification as read
   */
  markAsRead(id: number): Observable<ApiResponse<void>> {
    return this.apiService.patch<void>(`/notifications/${id}/read`, {});
  }

  /**
   * Mark all notifications as read
   */
  markAllAsRead(): Observable<ApiResponse<void>> {
    return this.apiService.patch<void>('/notifications/mark-all-read', {});
  }

  /**
   * Delete notification
   */
  deleteNotification(id: number): Observable<ApiResponse<void>> {
    return this.apiService.delete<void>(`/notifications/${id}`);
  }

  /**
   * Get notification statistics
   */
  getNotificationStats(): Observable<ApiResponse<any>> {
    return this.apiService.get<any>('/notifications/stats');
  }

  /**
   * Update notification settings
   */
  updateSettings(settings: any): Observable<ApiResponse<any>> {
    return this.apiService.put<any>('/notifications/settings', settings);
  }
}