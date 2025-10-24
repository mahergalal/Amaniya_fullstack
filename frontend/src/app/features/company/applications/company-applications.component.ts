import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, FormsModule } from '@angular/forms';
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
    HeaderComponent,
    FooterComponent,
    ApplicationCardComponent,
    ApplicationDetailDialogComponent
  ],
  providers: [ConfirmationService, MessageService],
  templateUrl: './company-applications.component.html',
  styleUrl: './company-applications.component.scss'
})
export class CompanyApplicationsComponent implements OnInit {
  private fb = inject(FormBuilder);
  private applicationService = inject(ApplicationService);
  private authService = inject(AuthService);
  private router = inject(Router);
  private confirmationService = inject(ConfirmationService);
  private messageService = inject(MessageService);

  filterForm: FormGroup;
  applications = signal<Application[]>([]);
  isLoading = signal<boolean>(false);
  
  // Cursor-based pagination (like company jobs)
  nextCursor = signal<number | null>(null);
  hasMore = signal<boolean>(true);
  perPage = signal<number>(12);
  totalLoaded = signal<number>(0);

  // Company info
  currentUser = this.authService.currentUser;
  companyName = signal<string>('');

  // Dialog state
  showApplicationDialog = signal<boolean>(false);
  selectedApplication = signal<Application | null>(null);

  applicationStatuses = [
    { label: 'All Statuses', value: null },
    { label: 'Applied', value: ApplicationStatus.APPLIED },
    { label: 'Under Review', value: ApplicationStatus.UNDER_REVIEW },
    { label: 'Accepted', value: ApplicationStatus.ACCEPTED },
    { label: 'Rejected', value: ApplicationStatus.REJECTED }
  ];

  constructor() {
    this.filterForm = this.fb.group({
      search: [''],
      status: [null],
      job_id: [null]
    });
  }

  ngOnInit(): void {
    // Get company name from current user
    const user = this.currentUser();
    if (user?.company) {
      this.companyName.set(user.company.name || 'Your Company');
    }
    
    this.loadApplications();
    
    // Watch for filter changes
    this.filterForm.valueChanges.subscribe(() => {
      // Don't auto-search, wait for button click
    });
  }

  loadApplications(reset: boolean = true): void {
    this.isLoading.set(true);
    
    const formValue = this.filterForm.value;
    
    // Use cursor-based pagination (like company jobs)
    const params = {
      search: formValue.search ? formValue.search.trim() : undefined,
      status: formValue.status,
      job_id: formValue.job_id,
      per_page: this.perPage(),
      cursor: reset ? undefined : this.nextCursor()
    };

    // Remove empty values and handle null cursor
    Object.keys(params).forEach(key => {
      const typedKey = key as keyof typeof params;
      if (params[typedKey] === null || params[typedKey] === '' || params[typedKey] === undefined) {
        delete params[typedKey];
      }
    });

    console.log('Loading company applications with params:', params);

    this.applicationService.getCompanyApplications(params).subscribe({
      next: (response: any) => {
        console.log('Company Applications API Response:', response);
        if (response && response.data) {
          // Handle nested data structure from API
          const applicationsData = response.data.data || response.data;
          
          if (reset) {
            // Reset the applications list
            this.applications.set(applicationsData);
            this.totalLoaded.set(applicationsData.length);
          } else {
            // Append to existing applications
            const currentApplications = this.applications();
            this.applications.set([...currentApplications, ...applicationsData]);
            this.totalLoaded.set(this.totalLoaded() + applicationsData.length);
          }
          
          // Handle cursor-based pagination metadata
          const meta = response.meta;
          if (meta) {
            this.nextCursor.set(meta.next_cursor || null);
            this.hasMore.set(meta.has_more || false);
          }
        }
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading company applications:', error);
        this.isLoading.set(false);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to load applications. Please try again.'
        });
      }
    });
  }

  onSearch(): void {
    // Reset cursor-based pagination
    this.nextCursor.set(null);
    this.hasMore.set(true);
    this.totalLoaded.set(0);
    this.loadApplications(true);
  }

  onClearFilters(): void {
    this.filterForm.reset({
      search: '',
      status: null,
      job_id: null
    });
    this.onSearch();
  }

  loadMoreApplications(): void {
    if (this.hasMore() && !this.isLoading()) {
      this.loadApplications(false);
    }
  }

  onViewApplication(application: Application): void {
    this.selectedApplication.set(application);
    this.showApplicationDialog.set(true);
  }

  onUpdateApplicationStatus(event: {application: Application, status: ApplicationStatus}): void {
    const { application, status } = event;
    
    this.confirmationService.confirm({
      message: `Are you sure you want to update this application status to "${status}"?`,
      header: 'Confirm Status Update',
      icon: 'pi pi-exclamation-triangle',
      acceptLabel: 'Update',
      rejectLabel: 'Cancel',
      accept: () => {
        this.applicationService.updateApplicationStatus(application.id, status).subscribe({
          next: () => {
            this.messageService.add({
              severity: 'success',
              summary: 'Success',
              detail: 'Application status updated successfully'
            });
            this.loadApplications(); // Reload the list
          },
          error: (error) => {
            console.error('Error updating application status:', error);
            this.messageService.add({
              severity: 'error',
              summary: 'Error',
              detail: 'Failed to update application status. Please try again.'
            });
          }
        });
      }
    });
  }

  hasActiveFilters(): boolean {
    const formValue = this.filterForm.value;
    return !!(formValue.search || formValue.status || formValue.job_id);
  }

  getStatusLabel(value: any): string {
    const status = this.applicationStatuses.find(s => s.value === value);
    return status?.label || '';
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

  formatDate(date: string): string {
    return new Date(date).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  }

  onApplicationDialogClose(): void {
    this.showApplicationDialog.set(false);
    this.selectedApplication.set(null);
  }

  onApplicationStatusUpdate(event: {application: Application, status: ApplicationStatus}): void {
    const { application, status } = event;
    
    this.confirmationService.confirm({
      message: `Are you sure you want to update this application status to "${status}"?`,
      header: 'Confirm Status Update',
      icon: 'pi pi-exclamation-triangle',
      acceptLabel: 'Update',
      rejectLabel: 'Cancel',
      accept: () => {
        this.applicationService.updateApplicationStatus(application.id, status).subscribe({
          next: () => {
            this.messageService.add({
              severity: 'success',
              summary: 'Success',
              detail: 'Application status updated successfully'
            });
            this.loadApplications(); // Reload the list
            this.onApplicationDialogClose(); // Close dialog
          },
          error: (error) => {
            console.error('Error updating application status:', error);
            this.messageService.add({
              severity: 'error',
              summary: 'Error',
              detail: 'Failed to update application status. Please try again.'
            });
          }
        });
      }
    });
  }

  // Stats methods for the dashboard-style stats
  getPendingCount(): number {
    return this.applications().filter(app => 
      app.status === ApplicationStatus.APPLIED || 
      app.status === ApplicationStatus.UNDER_REVIEW
    ).length;
  }

  getAcceptedCount(): number {
    return this.applications().filter(app => 
      app.status === ApplicationStatus.ACCEPTED
    ).length;
  }

  getSuccessRate(): number {
    const total = this.applications().length;
    if (total === 0) return 0;
    const accepted = this.getAcceptedCount();
    return Math.round((accepted / total) * 100);
  }
}

