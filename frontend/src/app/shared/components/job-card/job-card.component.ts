import { Component, Input, Output, EventEmitter, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { ChipModule } from 'primeng/chip';
import { Job } from '../../../core/models';
import { JobService } from '../../../core/services/job.service';
import { environment } from '../../../../environments/environment';

@Component({
  selector: 'app-job-card',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    CardModule,
    ButtonModule,
    TagModule,
    ChipModule
  ],
  templateUrl: './job-card.component.html',
  styleUrl: './job-card.component.scss'
})
export class JobCardComponent {
  private router = inject(Router);
  private jobService = inject(JobService);

  @Input({ required: true }) job!: Job;
  @Input() showCompany: boolean = true;
  @Input() showApplications: boolean = false;
  @Output() apply = new EventEmitter<Job>();
  @Output() view = new EventEmitter<Job>();

  onApply(): void {
    if (!this.job.user_has_applied) {
      this.apply.emit(this.job);
    }
  }

  onView(): void {
    // Increment view count first
    this.jobService.incrementJobView(this.job.id).subscribe({
      next: () => {
      },
      error: (error) => {
        //console.error('Failed to increment view count:', error);
        // Don't show error to user as this is not critical
      }
    });

    // Emit the view event
    this.view.emit(this.job);
    
    // Navigate to job detail page
    this.router.navigate(['/jobs', this.job.id]);
  }

  getJobTypeColor(type: string): 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast' {
    const colors: Record<string, 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast'> = {
      'full_time': 'success',
      'part_time': 'info',
      'contract': 'warning',
      'freelance': 'contrast',
      'internship': 'secondary'
    };
    return colors[type] || 'secondary';
  }

  formatJobType(type: string): string {
    const formatted: Record<string, string> = {
      'full_time': 'Full Time',
      'part_time': 'Part Time',
      'contract': 'Contract',
      'freelance': 'Freelance',
      'internship': 'Internship'
    };
    return formatted[type] || type;
  }

  formatSalary(min?: number, max?: number): string {
    if (!min && !max) return 'Salary not specified';
    if (min && max) return `$${this.formatNumber(min)} - $${this.formatNumber(max)}`;
    if (min) return `From $${this.formatNumber(min)}`;
    return `Up to $${this.formatNumber(max!)}`;
  }

  private formatNumber(num: number): string {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  getTimeSince(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now.getTime() - date.getTime()) / 1000);

    const intervals: { [key: string]: number } = {
      year: 31536000,
      month: 2592000,
      week: 604800,
      day: 86400,
      hour: 3600,
      minute: 60
    };

    for (const [unit, secondsInUnit] of Object.entries(intervals)) {
      const interval = Math.floor(seconds / secondsInUnit);
      if (interval >= 1) {
        return `${interval} ${unit}${interval > 1 ? 's' : ''} ago`;
      }
    }

    return 'Just now';
  }

  getCompanyLogoUrl(): string | undefined {
    if (!this.job?.company) return undefined;
    
    // Prefer logo_url if available (full URL from API)
    if (this.job.company.logo_url) {
      return this.job.company.logo_url;
    }
    
    // Build URL from logo_path if available
    if (this.job.company.logo_path) {
      const base = environment?.baseUrl || (environment?.apiUrl || '').replace(/\/api\/v1\/?$/, '');
      if (base) {
        return `${base}/storage/${this.job.company.logo_path}`;
      }
    }
    
    return undefined;
  }
}

