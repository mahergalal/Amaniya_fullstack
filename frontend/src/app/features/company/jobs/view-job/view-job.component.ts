import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule } from '@angular/forms';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { DropdownModule } from 'primeng/dropdown';
import { InputNumberModule } from 'primeng/inputnumber';
import { TagModule } from 'primeng/tag';
import { BadgeModule } from 'primeng/badge';
import { DividerModule } from 'primeng/divider';
import { SkeletonModule } from 'primeng/skeleton';
import { ToastModule } from 'primeng/toast';
import { MessageService } from 'primeng/api';
import { HeaderComponent } from '../../../../shared/components/header/header.component';
import { FooterComponent } from '../../../../shared/components/footer/footer.component';
import { ApplicationCardComponent } from '../../../../shared/components/application-card/application-card.component';
import { JobService } from '../../../../core/services/job.service';
import { ApplicationService } from '../../../../core/services/application.service';
import { AuthService } from '../../../../core/services/auth.service';
import { EnumService, EnumOption } from '../../../../core/services/enum.service';
import { Job, JobType, JobStatus } from '../../../../core/models';
import { Application } from '../../../../core/models/application.model';

@Component({
  selector: 'app-view-job',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    InputTextModule,
    InputTextareaModule,
    DropdownModule,
    InputNumberModule,
    TagModule,
    BadgeModule,
    DividerModule,
    SkeletonModule,
    ToastModule,
    HeaderComponent,
    FooterComponent,
    ApplicationCardComponent
  ],
  providers: [MessageService],
  templateUrl: './view-job.component.html',
  styleUrl: './view-job.component.scss'
})
export class ViewJobComponent implements OnInit {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private fb = inject(FormBuilder);
  private jobService = inject(JobService);
  private applicationService = inject(ApplicationService);
  private authService = inject(AuthService);
  private enumService = inject(EnumService);
  private messageService = inject(MessageService);

  // Signals
  job = signal<Job | null>(null);
  applications = signal<Application[]>([]);
  isLoading = signal<boolean>(true);
  isLoadingApplications = signal<boolean>(false);
  isEditing = signal<boolean>(false);
  isSaving = signal<boolean>(false);
  countries = signal<EnumOption[]>([]);
  showApplications = signal<boolean>(false);

  // Form
  jobForm!: FormGroup;

  // Dropdown options
  jobTypes = [
    { label: 'Full Time', value: JobType.FULL_TIME },
    { label: 'Part Time', value: JobType.PART_TIME },
    { label: 'Contract', value: JobType.CONTRACT },
    { label: 'Freelance', value: JobType.FREELANCE },
    { label: 'Internship', value: JobType.INTERNSHIP }
  ];

  jobStatuses = [
    { label: 'Active', value: JobStatus.ACTIVE },
    { label: 'Inactive', value: JobStatus.INACTIVE },
    { label: 'Closed', value: JobStatus.CLOSED }
  ];

  ngOnInit(): void {
    this.initializeForm();
    this.loadCountries();
    this.loadJob();
  }

  private initializeForm(): void {
    this.jobForm = this.fb.group({
      title: ['', [Validators.required, Validators.minLength(3)]],
      description: ['', [Validators.required, Validators.minLength(10)]],
      requirements: ['', [Validators.required, Validators.minLength(10)]],
      salary_min: [null, [Validators.required, Validators.min(0)]],
      salary_max: [null, [Validators.required, Validators.min(0)]],
      location: ['', [Validators.required, Validators.minLength(2)]],
      country: ['', [Validators.required]],
      city: ['', [Validators.required]],
      type: ['', [Validators.required]],
      status: ['', [Validators.required]]
    });
  }

  private loadCountries(): void {
    this.enumService.getCountries().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.countries.set(response.data);
        }
      },
      error: (error) => {
        console.error('Error loading countries:', error);
      }
    });
  }

  private loadJob(): void {
    const jobId = this.route.snapshot.paramMap.get('id');
    if (!jobId) {
      this.router.navigate(['/company/jobs']);
      return;
    }

    this.isLoading.set(true);
    this.jobService.getJob(+jobId).subscribe({
      next: (response: any) => {
        if (response && response.data) {
          const job = response.data;
          this.job.set(job);
          this.populateForm(job);
        }
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading job:', error);
        this.isLoading.set(false);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to load job details. Please try again.'
        });
        this.router.navigate(['/company/jobs']);
      }
    });
  }

  private populateForm(job: Job): void {
    this.jobForm.patchValue({
      title: job.title,
      description: job.description,
      requirements: job.requirements,
      salary_min: job.salary_min,
      salary_max: job.salary_max,
      location: job.location,
      country: job.country,
      city: job.city,
      type: job.type,
      status: job.status
    });
  }

  onEdit(): void {
    this.isEditing.set(true);
  }

  onCancel(): void {
    this.isEditing.set(false);
    // Reset form to original values
    if (this.job()) {
      this.populateForm(this.job()!);
    }
  }

  onSave(): void {
    if (this.jobForm.invalid) {
      this.markFormGroupTouched();
      return;
    }

    const jobId = this.route.snapshot.paramMap.get('id');
    if (!jobId || !this.job()) {
      return;
    }

    this.isSaving.set(true);
    const formValue = this.jobForm.value;

    this.jobService.updateJob(+jobId, formValue).subscribe({
      next: (response: any) => {
        if (response && response.data) {
          this.job.set(response.data);
          this.isEditing.set(false);
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Job updated successfully!'
          });
        }
        this.isSaving.set(false);
      },
      error: (error) => {
        console.error('Error updating job:', error);
        this.isSaving.set(false);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to update job. Please try again.'
        });
      }
    });
  }

  // Delete method commented out as delete button is hidden
  // onDelete(): void {
  //   // This would typically open a confirmation dialog
  //   // For now, we'll just navigate back
  //   this.router.navigate(['/company/jobs']);
  // }

  onBack(): void {
    this.router.navigate(['/company/jobs']);
  }

  onViewApplications(): void {
    // Check if user is authenticated and has company role
    const currentUser = this.authService.currentUser();
    console.log('Current user:', currentUser);
    console.log('User role:', currentUser?.role);
    console.log('Is authenticated:', this.authService.isAuthenticated());
    
    if (!this.authService.isAuthenticated()) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Authentication Required',
        detail: 'Please log in as a company admin to view applications.',
        life: 5000
      });
      // Optionally redirect to login
      // this.router.navigate(['/company/auth/login']);
      return;
    }
    
    if (!currentUser?.role || !['company_admin', 'hr_company', 'super_admin'].includes(currentUser.role)) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Access Denied',
        detail: 'You need to be logged in as a company admin to view applications.',
        life: 5000
      });
      return;
    }
    
    this.showApplications.set(true);
    this.loadApplications();
  }

  onHideApplications(): void {
    this.showApplications.set(false);
  }

  onViewWorkerProfile(workerId: number): void {
    this.router.navigate(['/company/workers/view', workerId]);
  }

  private loadApplications(): void {
    const jobId = this.route.snapshot.paramMap.get('id');
    if (!jobId) {
      return;
    }

    console.log('Loading applications for job ID:', jobId);
    this.isLoadingApplications.set(true);
    this.applicationService.getJobApplications(+jobId).subscribe({
      next: (response) => {
        console.log('Applications response:', response);
        if (response.success && response.data) {
          const applications = Array.isArray(response.data) 
            ? response.data 
            : response.data?.applications || [];
          this.applications.set(applications);
          console.log('Applications loaded:', applications);
        }
        this.isLoadingApplications.set(false);
      },
      error: (error) => {
        console.error('Error loading applications:', error);
        console.error('Error status:', error.status);
        console.error('Error message:', error.message);
        this.isLoadingApplications.set(false);
        
        let errorMessage = 'Failed to load applications. Please try again.';
        if (error.status === 401) {
          errorMessage = 'You are not authorized to view applications. Please log in as a company admin.';
        } else if (error.status === 403) {
          errorMessage = 'You do not have permission to view applications for this job.';
        } else if (error.status === 404) {
          errorMessage = 'No applications found for this job or the job does not exist.';
        } else if (error.status === 0) {
          errorMessage = 'Unable to connect to the server. Please check your internet connection.';
        }
        
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: errorMessage
        });
      }
    });
  }

  private markFormGroupTouched(): void {
    Object.keys(this.jobForm.controls).forEach(key => {
      const control = this.jobForm.get(key);
      control?.markAsTouched();
    });
  }

  // Helper methods
  getJobTypeLabel(value: string): string {
    const type = this.jobTypes.find(t => t.value === value);
    return type ? type.label : value;
  }

  getJobStatusLabel(value: string): string {
    const status = this.jobStatuses.find(s => s.value === value);
    return status ? status.label : value;
  }

  getJobStatusSeverity(value: string): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
    switch (value) {
      case JobStatus.ACTIVE: return 'success';
      case JobStatus.INACTIVE: return 'warning';
      case JobStatus.CLOSED: return 'danger';
      default: return 'secondary';
    }
  }

  formatSalary(min?: number, max?: number): string {
    if (!min && !max) return 'Not specified';
    if (!min) return `Up to $${max?.toLocaleString()}`;
    if (!max) return `From $${min?.toLocaleString()}`;
    return `$${min?.toLocaleString()} - $${max?.toLocaleString()}`;
  }

  formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  }

  getCountryLabel(value: string): string {
    const country = this.countries().find(c => c.value === value);
    return country ? country.label : value || 'Not specified';
  }

  // Form validation helpers
  isFieldInvalid(fieldName: string): boolean {
    const field = this.jobForm.get(fieldName);
    return !!(field && field.invalid && (field.dirty || field.touched));
  }

  getFieldError(fieldName: string): string {
    const field = this.jobForm.get(fieldName);
    if (field && field.errors) {
      if (field.errors['required']) return `${fieldName} is required`;
      if (field.errors['minlength']) return `${fieldName} is too short`;
      if (field.errors['min']) return `${fieldName} must be greater than 0`;
    }
    return '';
  }
}
