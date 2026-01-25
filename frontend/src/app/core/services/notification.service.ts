import { Injectable, inject, signal } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { ApiResponse } from '../models';
import { environment } from '../../../environments/environment';
import Pusher from 'pusher-js';

// Import Echo dynamically or use require
declare var Echo: any;

declare global {
  interface Window {
    Pusher: typeof Pusher;
    Echo: any;
  }
}

export interface Notification {
  id: number;
  type: string;
  title: string;
  message: string;
  is_read: boolean;
  created_at: string;
  action_url?: string;
  data?: any;
}

@Injectable({
  providedIn: 'root'
})
export class NotificationService {
  private apiService = inject(ApiService);
  private echo: any = null;
  private isInitialized = false;

  // Signals for reactive state
  notifications = signal<Notification[]>([]);
  unreadCount = signal<number>(0);
  isLoading = signal<boolean>(false);

  constructor() {
    // Make Pusher available globally for Laravel Echo (SSR compatible)
    if (typeof window !== 'undefined') {
      window.Pusher = Pusher;
      
      // Dynamically import Echo to avoid type issues
      import('laravel-echo').then((EchoModule) => {
        if (typeof window !== 'undefined') {
          window.Echo = EchoModule.default;
        }
      });
    }
  }

  /**
   * Initialize Laravel Echo with Pusher for real-time notifications
   */
  async initializeEcho(token: string, userId: number): Promise<void> {
    if (this.isInitialized) {
      return;
    }

    // Skip if Pusher is not configured (avoids failed connections in production)
    const key = environment.pusherKey;
    if (!key || key === 'your-pusher-key') {
      return;
    }

    // Ensure Echo is loaded
    if (!window.Echo) {
      const EchoModule = await import('laravel-echo');
      window.Echo = EchoModule.default;
    }

    // authEndpoint must be the full API/base URL: Laravel's route is /broadcasting/auth
    const authEndpoint = `${environment.baseUrl}/broadcasting/auth`;

    this.echo = new window.Echo({
      broadcaster: 'pusher',
      key,
      cluster: environment.pusherCluster ?? 'mt1',
      forceTLS: true,
      encrypted: true,
      authEndpoint,
      auth: {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: 'application/json'
        }
      }
    });

    // Subscribe to user's private channel
    const channel = this.echo.private(`user.${userId}`);

    // Listen for new job posted events (for workers)
    channel.listen('.new-job-posted', (data: any) => {
      const notification: Notification = {
        id: Date.now(), // Temporary ID until received from server
        type: 'job_match',
        title: data.notification.title,
        message: data.notification.message,
        is_read: false,
        created_at: new Date().toISOString(),
        data: data
      };
      
      // Add notification to the list
      this.notifications.update(notifications => [notification, ...notifications]);
      this.unreadCount.update(count => count + 1);
      
      // Show toast notification (you can integrate with PrimeNG MessageService here)
      this.showToastNotification(notification);
    });

    // Listen for new job application events (for companies)
    channel.listen('.new-job-application', (data: any) => {
      const notification: Notification = {
        id: Date.now(), // Temporary ID until received from server
        type: 'job_application',
        title: data.notification.title,
        message: data.notification.message,
        is_read: false,
        created_at: new Date().toISOString(),
        data: data
      };
      
      // Add notification to the list
      this.notifications.update(notifications => [notification, ...notifications]);
      this.unreadCount.update(count => count + 1);
      
      // Show toast notification
      this.showToastNotification(notification);
    });

    this.isInitialized = true;
  }

  /**
   * Disconnect from Echo
   */
  disconnect(): void {
    if (this.echo) {
      this.echo.disconnect();
      this.isInitialized = false;
      this.echo = null;
    }
  }

  /**
   * Show toast notification
   */
  private showToastNotification(notification: Notification): void {
    // Emit a custom event that components can listen to
    const event = new CustomEvent('notification-received', {
      detail: notification
    });
    window.dispatchEvent(event);
  }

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