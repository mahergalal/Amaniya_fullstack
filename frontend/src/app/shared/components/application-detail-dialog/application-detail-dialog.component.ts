import { Component, Input, Output, EventEmitter, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { DialogModule } from 'primeng/dialog';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { DividerModule } from 'primeng/divider';
import { AvatarModule } from 'primeng/avatar';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { Application, ApplicationStatus } from '../../../core/models/application.model';
import { ScorecardComponent } from '../../../features/company/applications/scorecard/scorecard.component';
import { environment } from '../../../../environments/environment';

@Component({
  selector: 'app-application-detail-dialog',
  standalone: true,
  imports: [
    CommonModule,
    DialogModule,
    ButtonModule,
    TagModule,
    DividerModule,
    AvatarModule,
    TranslateModule,
    ScorecardComponent
  ],
  templateUrl: './application-detail-dialog.component.html',
  styleUrl: './application-detail-dialog.component.scss'
})
export class ApplicationDetailDialogComponent {
  @Input() visible: boolean = false;
  @Input() application: Application | null = null;
  @Output() visibleChange = new EventEmitter<boolean>();
  @Output() statusUpdate = new EventEmitter<{application: Application, status: ApplicationStatus}>();

  // Make ApplicationStatus enum available in template
  ApplicationStatus = ApplicationStatus;
  protected translateService = inject(TranslateService);

  onClose(): void {
    this.visibleChange.emit(false);
  }

  onUpdateStatus(status: ApplicationStatus): void {
    if (this.application) {
      this.statusUpdate.emit({application: this.application, status});
    }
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

  formatDate(date: string): string {
    return new Date(date).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  }

  getInitials(name: string): string {
    return name
      .split(' ')
      .map(word => word.charAt(0))
      .join('')
      .toUpperCase()
      .slice(0, 2);
  }

  formatSalary(min?: number, max?: number): string {
    if (!min && !max) return this.translateService.instant('company_applications.dialog.salary_not_specified');
    if (!min) return this.translateService.instant('company_applications.dialog.up_to', { amount: max?.toLocaleString() });
    if (!max) return this.translateService.instant('company_applications.dialog.from', { amount: min?.toLocaleString() });
    return this.translateService.instant('company_applications.dialog.range', { min: min?.toLocaleString(), max: max?.toLocaleString() });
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
    const name = application.worker?.name || 'Unknown Worker';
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
