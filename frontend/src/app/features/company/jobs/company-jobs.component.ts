import { Component, inject, OnInit, OnDestroy, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, FormsModule } from '@angular/forms';
import { forkJoin, Subject, debounceTime, takeUntil, take } from 'rxjs';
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
import { JobDetailsDialogComponent } from '../../../shared/components/job-details-dialog/job-details-dialog.component';
import { CreateJobDialogComponent } from '../../../shared/components/create-job-dialog/create-job-dialog.component';
import { JobService } from '../../../core/services/job.service';
import { SubscriptionPermissionService } from '../../../core/services/subscription-permission.service';
import { AuthService } from '../../../core/services/auth.service';
import { LanguageService } from '../../../core/services/language.service';
import { Job, JobType, JobStatus } from '../../../core/models';

@Component({
  selector: 'app-company-jobs',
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
    JobDetailsDialogComponent,
    CreateJobDialogComponent
  ],
  providers: [ConfirmationService, MessageService],
  templateUrl: './company-jobs.component.html',
  styleUrl: './company-jobs.component.scss'
})
export class CompanyJobsComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private jobService = inject(JobService);
  private subscriptionPermissionService = inject(SubscriptionPermissionService);
  private authService = inject(AuthService);
  private router = inject(Router);
  private confirmationService = inject(ConfirmationService);
  private messageService = inject(MessageService);
  protected translateService = inject(TranslateService);
  private languageService = inject(LanguageService);

  // For cleanup
  private destroy$ = new Subject<void>();
  private searchSubject$ = new Subject<void>();

  filterForm: FormGroup;
  jobs = signal<Job[]>([]);
  isLoading = signal<boolean>(false);
  
  // Page-based pagination (like jobs page)
  currentPage = signal<number>(1);
  perPage = signal<number>(12);
  totalRecords = signal<number>(0);

  // Company info
  currentUser = this.authService.currentUser;
  companyName = signal<string>('');
  requiresCompanyProfile = signal<boolean>(false);

  // Dialog state
  showJobDialog = signal<boolean>(false);
  selectedJob = signal<Job | null>(null);
  showCreateJobDialog = signal<boolean>(false);
  canPostJobs = signal<boolean>(true);

  jobTypes = signal([
    { label: 'All Types', value: null },
    { label: 'Full Time', value: JobType.FULL_TIME },
    { label: 'Part Time', value: JobType.PART_TIME },
    { label: 'Contract', value: JobType.CONTRACT },
    { label: 'Freelance', value: JobType.FREELANCE },
    { label: 'Internship', value: JobType.INTERNSHIP }
  ]);

  jobStatuses = signal([
    { label: 'All Statuses', value: null },
    { label: 'Active', value: JobStatus.ACTIVE },
    { label: 'Inactive', value: JobStatus.INACTIVE },
    { label: 'Closed', value: JobStatus.CLOSED }
  ]);

  constructor() {
    this.filterForm = this.fb.group({
      search: [''],
      type: [null],
      status: [null]
    });
  }

  ngOnInit(): void {
    this.setupSearchSubscription();
    this.refreshUserAndInitialize();
    this.updateDropdownLabels();
    this.translateService.onLangChange.subscribe(() => {
      this.updateDropdownLabels();
    });
  }

  private updateDropdownLabels(): void {
    this.jobTypes.set([
      { label: this.translateService.instant('company_jobs.job_types.all'), value: null },
      { label: this.translateService.instant('company_jobs.job_types.full_time'), value: JobType.FULL_TIME },
      { label: this.translateService.instant('company_jobs.job_types.part_time'), value: JobType.PART_TIME },
      { label: this.translateService.instant('company_jobs.job_types.contract'), value: JobType.CONTRACT },
      { label: this.translateService.instant('company_jobs.job_types.freelance'), value: JobType.FREELANCE },
      { label: this.translateService.instant('company_jobs.job_types.internship'), value: JobType.INTERNSHIP }
    ]);

    this.jobStatuses.set([
      { label: this.translateService.instant('company_jobs.job_statuses.all'), value: null },
      { label: this.translateService.instant('company_jobs.job_statuses.active'), value: JobStatus.ACTIVE },
      { label: this.translateService.instant('company_jobs.job_statuses.inactive'), value: JobStatus.INACTIVE },
      { label: this.translateService.instant('company_jobs.job_statuses.closed'), value: JobStatus.CLOSED }
    ]);
  }

  private setupSearchSubscription(): void {
    this.searchSubject$.pipe(
      debounceTime(300),
      takeUntil(this.destroy$)
    ).subscribe(() => {
      this.performSearch();
    });
  }

  /**
   * Ensure we have the freshest user data (including company relation) before loading content.
   */
  private refreshUserAndInitialize(): void {
    const user = this.currentUser();

    if (user && !user.company) {
      this.authService.getCurrentUser().pipe(
        take(1),
        takeUntil(this.destroy$)
      ).subscribe({
        next: () => this.initializeFromUser(),
        error: () => this.initializeFromUser()
      });
    } else {
      this.initializeFromUser();
    }
  }

  /**
   * Initialize component state from the (possibly refreshed) current user.
   */
  private initializeFromUser(): void {
    const user = this.currentUser();

    if (user?.company) {
      this.companyName.set(user.company.name || 'Your Company');
      this.requiresCompanyProfile.set(false);
    } else {
      this.companyName.set('Your Company');
    }

    this.loadDataInParallel();
  }

  ngOnDestroy(): void {
    this.destroy$.next();
    this.destroy$.complete();
  }

  /**
   * Load jobs and permissions in parallel for better performance
   */
  private loadDataInParallel(): void {
    this.isLoading.set(true);

    const user = this.currentUser();
    const hasCompany = !!(user?.company?.id || user?.company_id);

    if (!hasCompany) {
      this.requiresCompanyProfile.set(true);
      this.canPostJobs.set(false);
      this.jobs.set([]);
      this.totalRecords.set(0);
      this.isLoading.set(false);
      return;
    }
    
    forkJoin({
      jobs: this.jobService.getCompanyJobs(this.buildSearchParams()),
      permissions: this.subscriptionPermissionService.canPostJob()
    }).pipe(
      takeUntil(this.destroy$)
    ).subscribe({
      next: (results) => {
        // Handle permissions
        this.canPostJobs.set(!!results.permissions);
        
        // Handle jobs
        this.handleJobsResponse(results.jobs);
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading data:', error);
        this.isLoading.set(false);
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('common.error'),
          detail: this.translateService.instant('company_jobs.errors.data_error')
        });
      }
    });
  }

  /**
   * Build search parameters from form and current state
   */
  private buildSearchParams(): any {
    const formValue = this.filterForm.value;
    const params: any = {
      search: formValue.search ? formValue.search.trim() : undefined,
      type: formValue.type,
      status: formValue.status,
      page: this.currentPage(),
      per_page: this.perPage()
    };

    // Remove empty values
    Object.keys(params).forEach(key => {
      const typedKey = key as keyof typeof params;
      if (params[typedKey] === null || params[typedKey] === '' || params[typedKey] === undefined) {
        delete params[typedKey];
      }
    });

    return params;
  }

  /**
   * Handle jobs API response
   */
  private handleJobsResponse(response: any): void {
    if (response && response.data) {
      const jobsData = response.data.data || response.data;
      this.jobs.set(jobsData);
      
      const meta = response.data.meta || response.meta;
      const pagination = response.pagination || response.data.pagination;
      
      if (pagination && pagination.total) {
        this.totalRecords.set(pagination.total);
      } else if (meta) {
        this.totalRecords.set(meta.total || meta.total_jobs || jobsData.length || 0);
        this.currentPage.set(meta.current_page || 1);
      } else {
        this.totalRecords.set(jobsData.length);
      }
    }
  }

  loadJobs(): void {
    if (this.requiresCompanyProfile()) {
      this.isLoading.set(false);
      return;
    }

    this.isLoading.set(true);

    this.jobService.getCompanyJobs(this.buildSearchParams()).pipe(
      takeUntil(this.destroy$)
    ).subscribe({
      next: (response: any) => {
        this.handleJobsResponse(response);
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading company jobs:', error);
        this.isLoading.set(false);
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('common.error'),
          detail: this.translateService.instant('company_jobs.errors.load_error')
        });
      }
    });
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
    this.loadJobs();
  }

  onClearFilters(): void {
    this.filterForm.reset({
      search: '',
      type: null,
      status: null
    });
    this.onSearch();
  }

  onPageChange(event: PaginatorState): void {
    this.currentPage.set((event.page || 0) + 1);
    this.perPage.set(event.rows || 12);
    this.loadJobs();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  onViewJob(job: Job): void {
    const route = this.languageService.getRouteWithLanguage(`/company/jobs/view/${job.id}`);
    this.router.navigateByUrl(route);
  }

  onEditJob(job: Job): void {
    this.selectedJob.set(job);
    this.showJobDialog.set(true);
  }

  // Delete method commented out as delete button is hidden
  // onDeleteJob(job: Job): void {
  //   this.confirmationService.confirm({
  //     message: `Are you sure you want to delete "${job.title}"? This action cannot be undone.`,
  //     header: 'Confirm Delete',
  //     icon: 'pi pi-exclamation-triangle',
  //     acceptLabel: 'Delete',
  //     rejectLabel: 'Cancel',
  //     accept: () => {
  //       this.jobService.deleteJob(job.id).subscribe({
  //         next: () => {
  //           this.messageService.add({
  //             severity: 'success',
  //             summary: 'Success',
  //             detail: 'Job deleted successfully'
  //           });
  //           this.loadJobs(); // Reload the list
  //         },
  //         error: (error) => {
  //           console.error('Error deleting job:', error);
  //           this.messageService.add({
  //             severity: 'error',
  //             summary: 'Error',
  //             detail: 'Failed to delete job. Please try again.'
  //           });
  //         }
  //       });
  //     }
  //   });
  // }

  onUpdateJobStatus(job: Job, status: JobStatus): void {
    this.jobService.updateJobStatus(job.id, status).subscribe({
      next: () => {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: `Job status updated to ${status}`
        });
        this.loadJobs();
      },
      error: (error) => {
        console.error('Error updating job status:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to update job status. Please try again.'
        });
      }
    });
  }

  hasActiveFilters(): boolean {
    const formValue = this.filterForm.value;
    return !!(formValue.search || formValue.type || formValue.status);
  }

  getJobTypeLabel(value: any): string {
    const jobType = this.jobTypes().find(t => t.value === value);
    return jobType?.label || '';
  }

  getJobStatusLabel(value: any): string {
    const status = this.jobStatuses().find(s => s.value === value);
    return status?.label || '';
  }

  getJobStatusSeverity(status: JobStatus): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
    switch (status) {
      case JobStatus.ACTIVE:
        return 'success';
      case JobStatus.INACTIVE:
        return 'warning';
      case JobStatus.CLOSED:
        return 'danger';
      default:
        return 'secondary';
    }
  }

  formatSalary(min?: number, max?: number): string {
    if (!min && !max) return this.translateService.instant('company_jobs.salary_not_specified');
    if (!min) return this.translateService.instant('company_jobs.up_to', { amount: max?.toLocaleString() });
    if (!max) return this.translateService.instant('company_jobs.from', { amount: min?.toLocaleString() });
    return this.translateService.instant('company_jobs.range', { min: min?.toLocaleString(), max: max?.toLocaleString() });
  }

  formatDate(date: string): string {
    return new Date(date).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  }

  onJobDialogClose(): void {
    console.log('onJobDialogClose() called - closing job dialog');
    this.showJobDialog.set(false);
    this.selectedJob.set(null);
  }

  onJobUpdated(updatedJob: Job): void {
    // Update the job in the list
    const currentJobs = this.jobs();
    const updatedJobs = currentJobs.map(job => 
      job.id === updatedJob.id ? updatedJob : job
    );
    this.jobs.set(updatedJobs);
    
    // Close the dialog
    this.onJobDialogClose();
  }

  onCreateJob(): void {
    if (this.requiresCompanyProfile()) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('company_jobs.create_company_profile'),
        detail: this.translateService.instant('company_jobs.errors.create_profile')
      });
      return;
    }

    if (!this.canPostJobs()) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('common.warning'),
        detail: this.translateService.instant('company_jobs.errors.limit_reached')
      });
      return;
    }
    this.showCreateJobDialog.set(true);
  }

  onCreateJobDialogClose(): void {
    console.log('onCreateJobDialogClose() called - closing create job dialog');
    this.showCreateJobDialog.set(false);
  }

  onJobCreated(newJob: Job): void {
    // Add the new job to the list
    const currentJobs = this.jobs();
    this.jobs.set([newJob, ...currentJobs]);
    
    // Update total records count
    this.totalRecords.set(this.totalRecords() + 1);
    
    // Close the dialog
    this.onCreateJobDialogClose();
  }
}

