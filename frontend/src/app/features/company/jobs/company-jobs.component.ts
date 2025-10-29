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
import { JobDetailsDialogComponent } from '../../../shared/components/job-details-dialog/job-details-dialog.component';
import { CreateJobDialogComponent } from '../../../shared/components/create-job-dialog/create-job-dialog.component';
import { JobService } from '../../../core/services/job.service';
import { SubscriptionPermissionService } from '../../../core/services/subscription-permission.service';
import { AuthService } from '../../../core/services/auth.service';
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
    HeaderComponent,
    FooterComponent,
    JobDetailsDialogComponent,
    CreateJobDialogComponent
  ],
  providers: [ConfirmationService, MessageService],
  templateUrl: './company-jobs.component.html',
  styleUrl: './company-jobs.component.scss'
})
export class CompanyJobsComponent implements OnInit {
  private fb = inject(FormBuilder);
  private jobService = inject(JobService);
  private subscriptionPermissionService = inject(SubscriptionPermissionService);
  private authService = inject(AuthService);
  private router = inject(Router);
  private confirmationService = inject(ConfirmationService);
  private messageService = inject(MessageService);

  filterForm: FormGroup;
  jobs = signal<Job[]>([]);
  isLoading = signal<boolean>(false);
  
  // Cursor-based pagination
  nextCursor = signal<number | null>(null);
  hasMore = signal<boolean>(true);
  perPage = signal<number>(12);
  totalLoaded = signal<number>(0);

  // Company info
  currentUser = this.authService.currentUser;
  companyName = signal<string>('');

  // Dialog state
  showJobDialog = signal<boolean>(false);
  selectedJob = signal<Job | null>(null);
  showCreateJobDialog = signal<boolean>(false);
  canPostJobs = signal<boolean>(true);

  jobTypes = [
    { label: 'All Types', value: null },
    { label: 'Full Time', value: JobType.FULL_TIME },
    { label: 'Part Time', value: JobType.PART_TIME },
    { label: 'Contract', value: JobType.CONTRACT },
    { label: 'Freelance', value: JobType.FREELANCE },
    { label: 'Internship', value: JobType.INTERNSHIP }
  ];

  jobStatuses = [
    { label: 'All Statuses', value: null },
    { label: 'Active', value: JobStatus.ACTIVE },
    { label: 'Inactive', value: JobStatus.INACTIVE },
    { label: 'Closed', value: JobStatus.CLOSED }
  ];

  constructor() {
    this.filterForm = this.fb.group({
      search: [''],
      type: [null],
      status: [null]
    });
  }

  ngOnInit(): void {
    // Get company name from current user
    const user = this.currentUser();
    if (user?.company) {
      this.companyName.set(user.company.name || 'Your Company');
    }
    
    this.loadJobs();
    // Check posting permission and cache result
    this.subscriptionPermissionService.canPostJob().subscribe(canPost => {
      this.canPostJobs.set(!!canPost);
    });
    
    // Watch for filter changes
    this.filterForm.valueChanges.subscribe(() => {
      // Don't auto-search, wait for button click
    });
  }

  loadJobs(reset: boolean = true): void {
    this.isLoading.set(true);
    
    const formValue = this.filterForm.value;
    
    // Use cursor-based pagination
    const params = {
      search: formValue.search ? formValue.search.trim() : undefined,
      type: formValue.type,
      status: formValue.status,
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

    console.log('Loading company jobs with params:', params);

    this.jobService.getCompanyJobsWithCursor(params).subscribe({
      next: (response: any) => {
        console.log('Company Jobs API Response:', response);
        if (response && response.data) {
          // Handle nested data structure from API
          const jobsData = response.data.data || response.data;
          
          if (reset) {
            // Reset the jobs list
            this.jobs.set(jobsData);
            this.totalLoaded.set(jobsData.length);
          } else {
            // Append to existing jobs
            const currentJobs = this.jobs();
            this.jobs.set([...currentJobs, ...jobsData]);
            this.totalLoaded.set(this.totalLoaded() + jobsData.length);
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
        console.error('Error loading company jobs:', error);
        this.isLoading.set(false);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to load jobs. Please try again.'
        });
      }
    });
  }

  onSearch(): void {
    // Reset cursor-based pagination
    this.nextCursor.set(null);
    this.hasMore.set(true);
    this.totalLoaded.set(0);
    this.loadJobs(true);
  }

  onClearFilters(): void {
    this.filterForm.reset({
      search: '',
      type: null,
      status: null
    });
    this.onSearch();
  }

  loadMoreJobs(): void {
    if (this.hasMore() && !this.isLoading()) {
      this.loadJobs(false);
    }
  }

  onViewJob(job: Job): void {
    this.router.navigate(['/company/jobs/view', job.id]);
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
    const jobType = this.jobTypes.find(t => t.value === value);
    return jobType?.label || '';
  }

  getJobStatusLabel(value: any): string {
    const status = this.jobStatuses.find(s => s.value === value);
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
    if (!min && !max) return 'Salary not specified';
    if (!min) return `Up to $${max?.toLocaleString()}`;
    if (!max) return `From $${min?.toLocaleString()}`;
    return `$${min?.toLocaleString()} - $${max?.toLocaleString()}`;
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
    if (!this.canPostJobs()) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Limit reached',
        detail: 'Limit reached posting jobs'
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
    
    // Update total loaded count
    this.totalLoaded.set(this.totalLoaded() + 1);
    
    // Close the dialog
    this.onCreateJobDialogClose();
  }
}

