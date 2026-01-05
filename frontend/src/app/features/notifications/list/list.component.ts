import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { BadgeModule } from 'primeng/badge';
import { MessageService } from 'primeng/api';
import { ToastModule } from 'primeng/toast';
import { SkeletonModule } from 'primeng/skeleton';
import { MenuModule } from 'primeng/menu';
import { MenuItem } from 'primeng/api';
import { NotificationService, Notification } from '../../../core/services/notification.service';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

@Component({
  selector: 'app-notifications-list',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    CardModule,
    ButtonModule,
    BadgeModule,
    ToastModule,
    SkeletonModule,
    MenuModule,
    HeaderComponent,
    FooterComponent
  ],
  providers: [MessageService],
  templateUrl: './list.component.html',
  styleUrl: './list.component.scss'
})
export class NotificationsListComponent implements OnInit {
  notificationService = inject(NotificationService);
  messageService = inject(MessageService);

  notifications = signal<Notification[]>([]);
  isLoading = signal<boolean>(true);
  unreadCount = this.notificationService.unreadCount;

  get unreadNotificationsCount(): number {
    return this.notifications().filter((n: Notification) => !n.is_read).length;
  }

  constructor() {}

  ngOnInit(): void {
    this.loadNotifications();
  }

  loadNotifications(): void {
    this.isLoading.set(true);
    
    this.notificationService.getNotifications({ per_page: 50 }).subscribe({
      next: (response) => {
        if (response.data) {
          this.notifications.set(response.data);
        }
        this.isLoading.set(false);
      },
      error: (error) => {
       // console.error('Failed to load notifications:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to load notifications'
        });
        this.isLoading.set(false);
      }
    });
  }

  markAsRead(notification: Notification): void {
    if (notification.is_read) return;

    this.notificationService.markAsRead(notification.id).subscribe({
      next: () => {
        // Update local state
        this.notifications.update(notifications => 
          notifications.map(n => n.id === notification.id ? { ...n, is_read: true } : n)
        );
        
        // Update unread count
        const unread = this.notifications().filter(n => !n.is_read).length;
        this.notificationService.unreadCount.set(unread);
      },
      error: (error) => {
       // console.error('Failed to mark as read:', error);
      }
    });
  }

  markAllAsRead(): void {
    this.notificationService.markAllAsRead().subscribe({
      next: () => {
        // Update local state
        this.notifications.update(notifications => 
          notifications.map(n => ({ ...n, is_read: true }))
        );
        
        // Reset unread count
        this.notificationService.unreadCount.set(0);
        
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'All notifications marked as read'
        });
      },
      error: (error) => {
      //  console.error('Failed to mark all as read:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to mark all as read'
        });
      }
    });
  }

  deleteNotification(notificationId: number): void {
    this.notificationService.deleteNotification(notificationId).subscribe({
      next: () => {
        // Remove from local state
        this.notifications.update(notifications => 
          notifications.filter(n => n.id !== notificationId)
        );
        
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Notification deleted'
        });
      },
      error: (error) => {
       // console.error('Failed to delete notification:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to delete notification'
        });
      }
    });
  }

  getNotificationIcon(type: string): string {
    switch (type) {
      case 'job_match':
      case 'new_job_posting':
        return 'pi pi-briefcase';
      case 'job_application':
        return 'pi pi-user-plus';
      case 'application_status_update':
        return 'pi pi-check-circle';
      default:
        return 'pi pi-bell';
    }
  }

  getNotificationSeverity(type: string): string {
    switch (type) {
      case 'job_match':
      case 'new_job_posting':
        return 'info';
      case 'job_application':
        return 'success';
      case 'application_status_update':
        return 'warn';
      default:
        return 'secondary';
    }
  }

  formatDate(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now.getTime() - date.getTime()) / 1000);
    
    if (diffInSeconds < 60) {
      return 'Just now';
    } else if (diffInSeconds < 3600) {
      const minutes = Math.floor(diffInSeconds / 60);
      return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
    } else if (diffInSeconds < 86400) {
      const hours = Math.floor(diffInSeconds / 3600);
      return `${hours} hour${hours > 1 ? 's' : ''} ago`;
    } else {
      return date.toLocaleDateString();
    }
  }
}

