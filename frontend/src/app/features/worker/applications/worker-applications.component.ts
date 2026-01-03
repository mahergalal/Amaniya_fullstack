import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { ApplicationService } from '../../../core/services/application.service';
import { AuthService } from '../../../core/services/auth.service';
import { LanguageService } from '../../../core/services/language.service';
import { Application, ApplicationStatus } from '../../../core/models/application.model';
import { Job, JobType } from '../../../core/models/job.model';
import { TranslateModule, TranslateService } from '@ngx-translate/core';

@Component({
  selector: 'app-worker-applications',
  standalone: true,
  imports: [
    CommonModule, 
    RouterLink, 
    FormsModule,
    TranslateModule,
    HeaderComponent, 
    FooterComponent
  ],
  templateUrl: './worker-applications.component.html',
  styleUrls: ['./worker-applications.component.scss']
})
export class WorkerApplicationsComponent implements OnInit {
  private applicationService = inject(ApplicationService);
  private authService = inject(AuthService);
  private translateService = inject(TranslateService);
  protected languageService = inject(LanguageService);

  // Data
  applications: Application[] = [];
  isLoading = false;
  
  // Pagination
  currentPage = 1;
  perPage = 15;
  totalApplications = 0;
  totalPages = 0;
  
  // Filters
  selectedStatus: string | null = null;
  
  // UI State
  expandedCoverLetters = new Set<number>();
  showWithdrawModal = false;
  applicationToWithdraw: Application | null = null;
  withdrawingId: number | null = null;

  // For template
  Math = Math;

  ngOnInit(): void {
    this.loadApplications();
  }

  /**
   * Load applications from API
   */
  loadApplications(): void {
    this.isLoading = true;

    const params: any = {
      page: this.currentPage,
      per_page: this.perPage
    };

    if (this.selectedStatus) {
      params.status = this.selectedStatus;
    }

    this.applicationService.getMyApplications(params).subscribe({
      next: (response) => {
        const applications = Array.isArray(response.data) 
          ? response.data 
          : response.data?.applications || [];
        this.applications = applications;
        
        if (response.meta) {
          this.currentPage = response.meta.current_page ?? 1;
          this.perPage = response.meta.per_page ?? 15;
          this.totalApplications = response.meta.total ?? 0;
          this.totalPages = response.meta.last_page ?? 1;
        }
        
        this.isLoading = false;
      },
      error: (error) => {
        console.error('Error loading applications:', error);
        this.isLoading = false;
      }
    });
  }

  /**
   * Filter applications by status
   */
  filterByStatus(status: string | null): void {
    this.selectedStatus = status;
    this.currentPage = 1; // Reset to first page
    this.loadApplications();
  }

  /**
   * Handle per page change
   */
  onPerPageChange(): void {
    this.currentPage = 1; // Reset to first page
    this.loadApplications();
  }

  /**
   * Go to specific page
   */
  goToPage(page: number): void {
    if (page >= 1 && page <= this.totalPages && page !== this.currentPage) {
      this.currentPage = page;
      this.loadApplications();
      // Scroll to top
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

  /**
   * Get page numbers for pagination
   */
  getPageNumbers(): (number | string)[] {
    const pages: (number | string)[] = [];
    const maxVisible = 5;

    if (this.totalPages <= maxVisible) {
      // Show all pages if total is less than max visible
      for (let i = 1; i <= this.totalPages; i++) {
        pages.push(i);
      }
    } else {
      // Show first page
      pages.push(1);

      let start = Math.max(2, this.currentPage - 1);
      let end = Math.min(this.totalPages - 1, this.currentPage + 1);

      if (this.currentPage <= 3) {
        end = 4;
      } else if (this.currentPage >= this.totalPages - 2) {
        start = this.totalPages - 3;
      }

      if (start > 2) {
        pages.push('...');
      }

      for (let i = start; i <= end; i++) {
        pages.push(i);
      }

      if (end < this.totalPages - 1) {
        pages.push('...');
      }

      // Show last page
      pages.push(this.totalPages);
    }

    return pages;
  }

  /**
   * Get CSS class for filter buttons
   */
  getFilterButtonClass(status: string | null): string {
    if (this.selectedStatus === status) {
      return 'bg-blue-600 text-white';
    }
    return 'bg-gray-100 text-gray-700 hover:bg-gray-200';
  }

  /**
   * Get CSS class for status badge
   */
  getStatusClass(status: ApplicationStatus): string {
    switch (status) {
      case ApplicationStatus.APPLIED:
        return 'bg-blue-100 text-blue-800';
      case ApplicationStatus.UNDER_REVIEW:
        return 'bg-yellow-100 text-yellow-800';
      case ApplicationStatus.ACCEPTED:
        return 'bg-green-100 text-green-800';
      case ApplicationStatus.REJECTED:
        return 'bg-red-100 text-red-800';
      default:
        return 'bg-gray-100 text-gray-800';
    }
  }

  /**
   * Format status text
   */
  formatStatus(status: ApplicationStatus): string {
    switch (status) {
      case ApplicationStatus.APPLIED:
        return this.translateService.instant('worker_applications.status_applied');
      case ApplicationStatus.UNDER_REVIEW:
        return this.translateService.instant('worker_applications.status_under_review');
      case ApplicationStatus.ACCEPTED:
        return this.translateService.instant('worker_applications.status_applied'); // Using applied for accepted
      case ApplicationStatus.REJECTED:
        return this.translateService.instant('worker_applications.status_cancelled');
      default:
        return status;
    }
  }

  /**
   * Format job type
   */
  formatJobType(type?: string | JobType): string {
    if (!type) return '';
    
    switch (type) {
      case JobType.FULL_TIME:
      case 'full_time':
        return this.translateService.instant('jobs.full_time');
      case JobType.PART_TIME:
      case 'part_time':
        return this.translateService.instant('jobs.part_time');
      case JobType.CONTRACT:
      case 'contract':
        return this.translateService.instant('jobs.contract');
      case JobType.FREELANCE:
      case 'freelance':
        return this.translateService.instant('jobs.freelance');
      case JobType.INTERNSHIP:
      case 'internship':
        return this.translateService.instant('jobs.internship');
      default:
        return type.toString();
    }
  }

  /**
   * Format salary range
   */
  formatSalaryRange(job?: any): string {
    if (!job) return '';
    
    const min = job.salary_min;
    const max = job.salary_max;

    if (min && max) {
      return this.translateService.instant('worker_applications.salary_range', {
        min: this.formatNumber(min),
        max: this.formatNumber(max)
      });
    } else if (min) {
      return this.translateService.instant('worker_applications.from_salary', {
        amount: this.formatNumber(min)
      });
    } else if (max) {
      return this.translateService.instant('worker_applications.up_to_salary', {
        amount: this.formatNumber(max)
      });
    }
    
    return this.translateService.instant('worker_applications.salary_not_specified');
  }

  /**
   * Format number with commas
   */
  formatNumber(num: number): string {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  /**
   * Format date to relative time
   */
  formatDate(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const diffInMs = now.getTime() - date.getTime();
    const diffInDays = Math.floor(diffInMs / (1000 * 60 * 60 * 24));

    if (diffInDays === 0) {
      const diffInHours = Math.floor(diffInMs / (1000 * 60 * 60));
      if (diffInHours === 0) {
        const diffInMinutes = Math.floor(diffInMs / (1000 * 60));
        return diffInMinutes <= 1 ? 'just now' : `${diffInMinutes} minutes ago`;
      }
      return diffInHours === 1 ? '1 hour ago' : `${diffInHours} hours ago`;
    } else if (diffInDays === 1) {
      return 'yesterday';
    } else if (diffInDays < 7) {
      return `${diffInDays} days ago`;
    } else if (diffInDays < 30) {
      const weeks = Math.floor(diffInDays / 7);
      return weeks === 1 ? '1 week ago' : `${weeks} weeks ago`;
    } else if (diffInDays < 365) {
      const months = Math.floor(diffInDays / 30);
      return months === 1 ? '1 month ago' : `${months} months ago`;
    } else {
      return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
      });
    }
  }

  /**
   * Toggle cover letter expansion
   */
  toggleCoverLetter(applicationId: number): void {
    if (this.expandedCoverLetters.has(applicationId)) {
      this.expandedCoverLetters.delete(applicationId);
    } else {
      this.expandedCoverLetters.add(applicationId);
    }
  }

  /**
   * Check if application can be withdrawn
   */
  canWithdraw(status: ApplicationStatus): boolean {
    return status === ApplicationStatus.APPLIED || status === ApplicationStatus.UNDER_REVIEW;
  }

  /**
   * Get current step for status tracker (1-3)
   */
  getCurrentStep(status: ApplicationStatus): number {
    switch (status) {
      case ApplicationStatus.APPLIED:
        return 1;
      case ApplicationStatus.UNDER_REVIEW:
        return 2;
      case ApplicationStatus.REJECTED:
        return 3;
      default:
        return 1;
    }
  }

  /**
   * Check if step is completed
   */
  isStepCompleted(status: ApplicationStatus, step: number): boolean {
    const currentStep = this.getCurrentStep(status);
    return step < currentStep;
  }

  /**
   * Check if step is active (current)
   */
  isStepActive(status: ApplicationStatus, step: number): boolean {
    return this.getCurrentStep(status) === step;
  }

  /**
   * Show withdraw confirmation modal
   */
  confirmWithdraw(application: Application): void {
    this.applicationToWithdraw = application;
    this.showWithdrawModal = true;
  }

  /**
   * Cancel withdraw
   */
  cancelWithdraw(): void {
    this.applicationToWithdraw = null;
    this.showWithdrawModal = false;
  }

  /**
   * Get route with language prefix
   */
  getRouteWithLanguage(route: string): string {
    return this.languageService.getRouteWithLanguage(route);
  }

  /**
   * Get job detail route with language prefix
   */
  getJobDetailRoute(jobId: number): string {
    return this.languageService.getRouteWithLanguage(`/jobs/${jobId}`);
  }

  /**
   * Withdraw application
   */
  withdrawApplication(): void {
    if (!this.applicationToWithdraw) return;

    this.withdrawingId = this.applicationToWithdraw.id;
    this.showWithdrawModal = false;

    this.applicationService.withdrawApplication(this.applicationToWithdraw.id).subscribe({
      next: () => {
        // Remove from list or reload
        this.applications = this.applications.filter(
          app => app.id !== this.applicationToWithdraw!.id
        );
        
        this.totalApplications--;
        
        // Show success message (you can add a toast/notification service)
        console.log('Application withdrawn successfully');
        
        this.withdrawingId = null;
        this.applicationToWithdraw = null;
        
        // Reload if current page is empty and not first page
        if (this.applications.length === 0 && this.currentPage > 1) {
          this.currentPage--;
          this.loadApplications();
        }
      },
      error: (error) => {
        console.error('Error withdrawing application:', error);
        this.withdrawingId = null;
        // Show error message
      }
    });
  }
}
