import { Component, inject, OnInit, OnDestroy, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, FormsModule } from '@angular/forms';
import { Subject, debounceTime, takeUntil } from 'rxjs';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { DropdownModule } from 'primeng/dropdown';
import { PaginatorModule, PaginatorState } from 'primeng/paginator';
import { SkeletonModule } from 'primeng/skeleton';
import { CardModule } from 'primeng/card';
import { TagModule } from 'primeng/tag';
import { BadgeModule } from 'primeng/badge';
import { TooltipModule } from 'primeng/tooltip';
import { ConfirmDialogModule } from 'primeng/confirmdialog';
import { ToastModule } from 'primeng/toast';
import { ConfirmationService, MessageService } from 'primeng/api';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { ApplicationCardComponent } from '../../../shared/components/application-card/application-card.component';
import { ApplicationDetailDialogComponent } from '../../../shared/components/application-detail-dialog/application-detail-dialog.component';
import { ApplicationService } from '../../../core/services/application.service';
import { AuthService } from '../../../core/services/auth.service';
import { Application, ApplicationStatus } from '../../../core/models/application.model';

@Component({
  selector: 'app-company-applications',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    FormsModule,
    InputTextModule,
    ButtonModule,
    DropdownModule,
    PaginatorModule,
    SkeletonModule,
    CardModule,
    TagModule,
    BadgeModule,
    TooltipModule,
    ConfirmDialogModule,
    ToastModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent,
    ApplicationCardComponent,
    ApplicationDetailDialogComponent,
  ],
  providers: [ConfirmationService, MessageService],
  templateUrl: './company-applications.component.html',
  styleUrl: './company-applications.component.scss',
})
export class CompanyApplicationsComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private applicationService = inject(ApplicationService);
  private authService = inject(AuthService);
  private router = inject(Router);
  private confirmationService = inject(ConfirmationService);
  private messageService = inject(MessageService);
  protected translateService = inject(TranslateService);

  // For cleanup
  private destroy$ = new Subject<void>();
  private searchSubject$ = new Subject<void>();

  filterForm: FormGroup;
  applications = signal<Application[]>([]);
  isLoading = signal<boolean>(false);

  // Page-based pagination (like jobs page)
  currentPage = signal<number>(1);
  perPage = signal<number>(12);
  totalRecords = signal<number>(0);

  // Company info
  currentUser = this.authService.currentUser;
  companyName = signal<string>('');

  // Dialog state
  showApplicationDialog = signal<boolean>(false);
  selectedApplication = signal<Application | null>(null);

  applicationStatuses = signal<Array<{ label: string; value: ApplicationStatus | null }>>([]);

  constructor() {
    this.filterForm = this.fb.group({
      search: [''],
      status: [null],
      job_id: [null],
    });
  }

  ngOnInit(): void {
    // Initialize application statuses with translations
    this.applicationStatuses.set([
      { label: this.translateService.instant('company_applications.statuses.all'), value: null },
      { label: this.translateService.instant('company_applications.statuses.applied'), value: ApplicationStatus.APPLIED },
      { label: this.translateService.instant('company_applications.statuses.under_review'), value: ApplicationStatus.UNDER_REVIEW },
      { label: this.translateService.instant('company_applications.statuses.accepted'), value: ApplicationStatus.ACCEPTED },
      { label: this.translateService.instant('company_applications.statuses.rejected'), value: ApplicationStatus.REJECTED },
    ]);

    // Get company name from current user
    const user = this.currentUser();
    if (user?.company) {
      this.companyName.set(user.company.name || this.translateService.instant('company_applications.your_company'));
    }

    // Load applications
    this.loadApplications();

    // Setup debounced search
    this.searchSubject$.pipe(debounceTime(300), takeUntil(this.destroy$)).subscribe(() => {
      this.performSearch();
    });
  }

  ngOnDestroy(): void {
    this.destroy$.next();
    this.destroy$.complete();
  }

  loadApplications(): void {
    this.isLoading.set(true);

    const params = this.buildSearchParams();

    this.applicationService
      .getCompanyApplications(params)
      .pipe(takeUntil(this.destroy$))
      .subscribe({
        next: (response: any) => {
          this.handleApplicationsResponse(response);
          this.isLoading.set(false);
        },
        error: (error) => {
         // console.error('Error loading company applications:', error);
          this.isLoading.set(false);
          this.messageService.add({
            severity: 'error',
            summary: this.translateService.instant('common.error'),
            detail: this.translateService.instant('company_applications.errors.load_error'),
          });
        },
      });
  }

  /**
   * Build search parameters from form and current state
   */
  private buildSearchParams(): any {
    const formValue = this.filterForm.value;
    const params: any = {
      search: formValue.search ? formValue.search.trim() : undefined,
      status: formValue.status,
      job_id: formValue.job_id,
      page: this.currentPage(),
      per_page: this.perPage(),
    };

    // Remove empty values
    Object.keys(params).forEach((key) => {
      const typedKey = key as keyof typeof params;
      if (params[typedKey] === null || params[typedKey] === '' || params[typedKey] === undefined) {
        delete params[typedKey];
      }
    });

    return params;
  }

  /**
   * Handle applications API response
   */
  private handleApplicationsResponse(response: any): void {
    if (response && response.data) {
      const applicationsData = response.data.data || response.data;
      this.applications.set(applicationsData);

      const meta = response.data.meta || response.meta;
      const pagination = response.pagination || response.data.pagination;

      if (pagination && pagination.total) {
        this.totalRecords.set(pagination.total);
      } else if (meta) {
        this.totalRecords.set(
          meta.total || meta.total_applications || applicationsData.length || 0
        );
        this.currentPage.set(meta.current_page || 1);
      } else {
        this.totalRecords.set(applicationsData.length);
      }
    }
  }

  onSearch(): void {
    // Reset to first page
    this.currentPage.set(1);

    // Use debounced search for better performance
    this.searchSubject$.next();
  }

  /**
   * Perform the actual search (called after debounce)
   */
  private performSearch(): void {
    this.loadApplications();
  }

  onClearFilters(): void {
    this.filterForm.reset({
      search: '',
      status: null,
      job_id: null,
    });
    this.onSearch();
  }

  onPageChange(event: PaginatorState): void {
    this.currentPage.set((event.page || 0) + 1);
    this.perPage.set(event.rows || 12);
    this.loadApplications();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  onViewApplication(application: Application): void {
    this.selectedApplication.set(application);
    this.showApplicationDialog.set(true);
  }

  onUpdateApplicationStatus(event: { application: Application; status: ApplicationStatus }): void {
    const { application, status } = event;

    // Get display name for status
    const statusDisplayName = this.getStatusDisplayName(status);
    const currentStatusName = this.getStatusDisplayName(application.status);
    const candidateName = application.worker?.name || 'N/A';

    this.confirmationService.confirm({
      message: `
        <div class="confirmation-icon-wrapper">
          <i class="pi pi-exclamation-triangle"></i>
        </div>
        <p class="confirmation-main-text">${this.translateService.instant('company_applications.confirm.update_message')}</p>
        <div class="confirmation-details">
          <div class="confirmation-detail-row">
            <span class="detail-label">${this.translateService.instant('company_applications.confirm.current_status')}:</span>
            <span class="detail-value current-status">${currentStatusName}</span>
          </div>
          <div class="confirmation-detail-row">
            <span class="detail-label">${this.translateService.instant('company_applications.confirm.new_status')}:</span>
            <span class="detail-value new-status status-${status}">${statusDisplayName}</span>
          </div>
          <div class="confirmation-detail-row">
            <span class="detail-label">${this.translateService.instant('company_applications.confirm.candidate')}:</span>
            <span class="detail-value">${candidateName}</span>
          </div>
        </div>
        <p class="confirmation-warning-text">⚠️ ${this.translateService.instant('company_applications.confirm.cannot_undo')}</p>
      `,
      header: this.translateService.instant('company_applications.confirm.header'),
      icon: 'pi pi-info-circle',
      acceptIcon: 'pi pi-check',
      rejectIcon: 'pi pi-times',
      acceptLabel: this.translateService.instant('company_applications.confirm.accept'),
      rejectLabel: this.translateService.instant('common.cancel'),
      acceptButtonStyleClass: 'p-button-confirm stylish-confirm-btn',
      rejectButtonStyleClass: 'p-button-cancel stylish-cancel-btn',
      accept: () => {
        this.applicationService.updateApplicationStatus(application.id, status).subscribe({
          next: () => {
            this.messageService.add({
              severity: 'success',
              summary: this.translateService.instant('common.success'),
              detail: this.translateService.instant('company_applications.messages.update_success'),
            });
            this.loadApplications(); // Reload the list
          },
          error: (error) => {
            //console.error('Error updating application status:', error);
            this.messageService.add({
              severity: 'error',
              summary: this.translateService.instant('common.error'),
              detail: this.translateService.instant('company_applications.messages.update_error'),
            });
          },
        });
      },
    });
  }

  hasActiveFilters(): boolean {
    const formValue = this.filterForm.value;
    return !!(formValue.search || formValue.status || formValue.job_id);
  }

  getStatusLabel(value: any): string {
    const status = this.applicationStatuses().find((s) => s.value === value);
    return status?.label || '';
  }

  getStatusDisplayName(status: ApplicationStatus): string {
    const statusMap: { [key: string]: string } = {
      applied: this.translateService.instant('company_applications.statuses.applied'),
      under_review: this.translateService.instant('company_applications.statuses.under_review'),
      accepted: this.translateService.instant('company_applications.statuses.accepted'),
      rejected: this.translateService.instant('company_applications.statuses.rejected'),
    };
    return statusMap[status] || status;
  }

  getStatusSeverity(
    status: ApplicationStatus
  ): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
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

  formatDate(date: string): string {
    return new Date(date).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
    });
  }

  onApplicationDialogClose(): void {
    this.showApplicationDialog.set(false);
    this.selectedApplication.set(null);
  }

  onApplicationStatusUpdate(event: { application: Application; status: ApplicationStatus }): void {
    const { application, status } = event;

    // Get display name for status
    const statusDisplayName = this.getStatusDisplayName(status);
    const currentStatusName = this.getStatusDisplayName(application.status);
    const candidateName = application.worker?.name || 'N/A';

    this.confirmationService.confirm({
      message: `
        <div class="confirmation-icon-wrapper">
          <i class="pi pi-exclamation-triangle"></i>
        </div>
        <p class="confirmation-main-text">${this.translateService.instant('company_applications.confirm.update_message')}</p>
        <div class="confirmation-details">
          <div class="confirmation-detail-row">
            <span class="detail-label">${this.translateService.instant('company_applications.confirm.current_status')}:</span>
            <span class="detail-value current-status">${currentStatusName}</span>
          </div>
          <div class="confirmation-detail-row">
            <span class="detail-label">${this.translateService.instant('company_applications.confirm.new_status')}:</span>
            <span class="detail-value new-status status-${status}">${statusDisplayName}</span>
          </div>
          <div class="confirmation-detail-row">
            <span class="detail-label">${this.translateService.instant('company_applications.confirm.candidate')}:</span>
            <span class="detail-value">${candidateName}</span>
          </div>
        </div>
        <p class="confirmation-warning-text">⚠️ ${this.translateService.instant('company_applications.confirm.cannot_undo')}</p>
      `,
      header: this.translateService.instant('company_applications.confirm.header'),
      icon: 'pi pi-info-circle',
      acceptIcon: 'pi pi-check',
      rejectIcon: 'pi pi-times',
      acceptLabel: this.translateService.instant('company_applications.confirm.accept'),
      rejectLabel: this.translateService.instant('common.cancel'),
      acceptButtonStyleClass: 'p-button-confirm stylish-confirm-btn',
      rejectButtonStyleClass: 'p-button-cancel stylish-cancel-btn',
      accept: () => {
        this.applicationService.updateApplicationStatus(application.id, status).subscribe({
          next: () => {
            this.messageService.add({
              severity: 'success',
              summary: this.translateService.instant('common.success'),
              detail: this.translateService.instant('company_applications.messages.update_success'),
            });
            this.loadApplications(); // Reload the list
            this.onApplicationDialogClose(); // Close dialog
          },
          error: (error) => {
          //  console.error('Error updating application status:', error);
            this.messageService.add({
              severity: 'error',
              summary: this.translateService.instant('common.error'),
              detail: this.translateService.instant('company_applications.messages.update_error'),
            });
          },
        });
      },
    });
  }

  // Stats methods for the dashboard-style stats
  getPendingCount(): number {
    return this.applications().filter(
      (app) =>
        app.status === ApplicationStatus.APPLIED || app.status === ApplicationStatus.UNDER_REVIEW
    ).length;
  }

  getAcceptedCount(): number {
    return this.applications().filter((app) => app.status === ApplicationStatus.ACCEPTED).length;
  }

  getSuccessRate(): number {
    const total = this.applications().length;
    if (total === 0) return 0;
    const accepted = this.getAcceptedCount();
    return Math.round((accepted / total) * 100);
  }
}
