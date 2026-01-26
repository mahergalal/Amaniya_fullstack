import { Component, Input, Output, EventEmitter, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { ChipModule } from 'primeng/chip';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { Application, ApplicationStatus } from '../../../core/models/application.model';
import { environment } from '../../../../environments/environment';

@Component({
  selector: 'app-application-card',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    CardModule,
    ButtonModule,
    TagModule,
    ChipModule,
    TranslateModule
  ],
  templateUrl: './application-card.component.html',
  styleUrl: './application-card.component.scss'
})
export class ApplicationCardComponent {
  private router = inject(Router);
  protected translateService = inject(TranslateService);

  @Input({ required: true }) application!: Application;
  @Input() showJob: boolean = true;
  @Output() view = new EventEmitter<Application>();
  @Output() updateStatus = new EventEmitter<{application: Application, status: ApplicationStatus}>();

  // Make ApplicationStatus enum available in template
  ApplicationStatus = ApplicationStatus;

  onView(): void {
    this.view.emit(this.application);
  }

  onUpdateStatus(status: ApplicationStatus): void {
    this.updateStatus.emit({application: this.application, status});
  }

  getStatusSeverity(status: ApplicationStatus): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
    switch (status) {
      case ApplicationStatus.APPLIED:
        return 'info';
      case ApplicationStatus.UNDER_REVIEW:
        return 'warning';
      case ApplicationStatus.ACCEPTED:
        return 'success';
      case ApplicationStatus.REJECTED:
        return 'danger';
      default:
        return 'secondary';
    }
  }

  getStatusLabel(status: ApplicationStatus): string {
    switch (status) {
      case ApplicationStatus.APPLIED:
        return this.translateService.instant('company_applications.statuses.applied');
      case ApplicationStatus.UNDER_REVIEW:
        return this.translateService.instant('company_applications.statuses.under_review');
      case ApplicationStatus.ACCEPTED:
        return this.translateService.instant('company_applications.statuses.accepted');
      case ApplicationStatus.REJECTED:
        return this.translateService.instant('company_applications.statuses.rejected');
      default:
        return status;
    }
  }

  formatSalary(min?: number, max?: number): string {
    if (!min && !max) return 'Salary not specified';
    if (!min) return `Up to $${max?.toLocaleString()}`;
    if (!max) return `From $${min?.toLocaleString()}`;
    return `$${min?.toLocaleString()} - $${max?.toLocaleString()}`;
  }

  getTimeSince(date: string): string {
    const now = new Date();
    const past = new Date(date);
    const diffInSeconds = Math.floor((now.getTime() - past.getTime()) / 1000);
    
    if (diffInSeconds < 60) return this.translateService.instant('company_applications.card.just_now');
    if (diffInSeconds < 3600) return this.translateService.instant('company_applications.card.minutes_ago', { minutes: Math.floor(diffInSeconds / 60) });
    if (diffInSeconds < 86400) return this.translateService.instant('company_applications.card.hours_ago', { hours: Math.floor(diffInSeconds / 3600) });
    if (diffInSeconds < 2592000) return this.translateService.instant('company_applications.card.days_ago', { days: Math.floor(diffInSeconds / 86400) });
    if (diffInSeconds < 31536000) return this.translateService.instant('company_applications.card.months_ago', { months: Math.floor(diffInSeconds / 2592000) });
    return this.translateService.instant('company_applications.card.years_ago', { years: Math.floor(diffInSeconds / 31536000) });
  }

  getInitials(name: string): string {
    return name
      .split(' ')
      .map(word => word.charAt(0))
      .join('')
      .toUpperCase()
      .slice(0, 2);
  }

  formatLanguages(languages: string[] | { [key: string]: string }): string {
    if (Array.isArray(languages)) {
      return languages.join(', ');
    } else if (typeof languages === 'object') {
      return Object.values(languages).join(', ');
    }
    return String(languages);
  }

  getProfilePhotoUrl(application: Application): string {
    // Check worker_profile first (where the actual photo data is)
    if (application.worker_profile?.profile_photo_url) {
      return application.worker_profile.profile_photo_url;
    }
    // Build URL from path if available
    if (application.worker_profile?.profile_photo_path) {
      const base = environment?.baseUrl || (environment?.apiUrl || '').replace(/\/api\/v1\/?$/, '');
      if (base) {
        return `${base}/storage/${application.worker_profile.profile_photo_path}`;
      }
      // Fallback to path if baseUrl not available (shouldn't happen in production)
      return application.worker_profile.profile_photo_path;
    }
    // Fallback to worker object
    if (application.worker?.profile_photo_path) {
      const base = environment?.baseUrl || (environment?.apiUrl || '').replace(/\/api\/v1\/?$/, '');
      if (base) {
        return `${base}/storage/${application.worker.profile_photo_path}`;
      }
      return application.worker.profile_photo_path;
    }
    // Return a data URI for a simple default avatar
    return this.createDefaultAvatar(application);
  }

  private createDefaultAvatar(application: Application): string {
    const name = application.worker?.name || this.translateService.instant('company_applications.card.unknown_worker');
    const initials = this.getInitials(name);
    
    // Create a simple SVG data URI with red gradient (matching dashboard theme)
    const svg = `
      <svg width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient id="grad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" style="stop-color:#ef4444;stop-opacity:1" />
            <stop offset="100%" style="stop-color:#dc2626;stop-opacity:1" />
          </linearGradient>
        </defs>
        <circle cx="50" cy="50" r="50" fill="url(#grad)"/>
        <text x="50" y="50" text-anchor="middle" dy="0.35em" fill="white" font-family="Arial, sans-serif" font-size="32" font-weight="bold">${initials}</text>
      </svg>
    `;
    
    return 'data:image/svg+xml;base64,' + btoa(svg);
  }

  onImageError(event: any): void {
    // Create a default avatar using initials
    const img = event.target;
    const workerName = img.alt || 'Worker';
    const initials = this.getInitials(workerName);
    
    // Create a data URI for a simple avatar with initials
    const canvas = document.createElement('canvas');
    canvas.width = 100;
    canvas.height = 100;
    const ctx = canvas.getContext('2d');
    
    if (ctx) {
      // Background gradient (red theme)
      const gradient = ctx.createLinearGradient(0, 0, 100, 100);
      gradient.addColorStop(0, '#ef4444');
      gradient.addColorStop(1, '#dc2626');
      
      ctx.fillStyle = gradient;
      ctx.fillRect(0, 0, 100, 100);
      
      // Add initials
      ctx.fillStyle = 'white';
      ctx.font = 'bold 32px Arial, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(initials, 50, 50);
      
      // Set the canvas as the image source
      img.src = canvas.toDataURL();
    }
  }
}