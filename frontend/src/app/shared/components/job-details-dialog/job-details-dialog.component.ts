import { Component, Input, Output, EventEmitter, signal, inject, OnChanges } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule, AbstractControl, ValidationErrors } from '@angular/forms';
import { DialogModule } from 'primeng/dialog';
import { ButtonModule } from 'primeng/button';
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { DropdownModule } from 'primeng/dropdown';
import { InputNumberModule } from 'primeng/inputnumber';
import { TagModule } from 'primeng/tag';
import { CardModule } from 'primeng/card';
import { MessageService } from 'primeng/api';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { JobService } from '../../../core/services/job.service';
import { EnumService, EnumOption } from '../../../core/services/enum.service';
import { Job, JobType, JobStatus, JobCategory, JobCategoryOptions } from '../../../core/models';

@Component({
  selector: 'app-job-details-dialog',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    DialogModule,
    ButtonModule,
    InputTextModule,
    InputTextareaModule,
    DropdownModule,
    InputNumberModule,
    TagModule,
    CardModule,
    TranslateModule
  ],
  templateUrl: './job-details-dialog.component.html',
  styleUrl: './job-details-dialog.component.scss'
})
export class JobDetailsDialogComponent implements OnChanges {
  private fb = inject(FormBuilder);
  private jobService = inject(JobService);
  private enumService = inject(EnumService);
  private messageService = inject(MessageService);
  protected translateService = inject(TranslateService);

  @Input() visible: boolean = false;
  @Input() job: Job | null = null;
  @Output() visibleChange = new EventEmitter<boolean>();
  @Output() jobUpdated = new EventEmitter<Job>();

  // Signals
  isSaving = signal<boolean>(false);
  countries = signal<EnumOption[]>([]);

  // Form
  jobForm!: FormGroup;

  // Dropdown options
  jobTypes = signal([
    { label: 'Full Time', value: JobType.FULL_TIME },
    { label: 'Part Time', value: JobType.PART_TIME },
    { label: 'Contract', value: JobType.CONTRACT },
    { label: 'Freelance', value: JobType.FREELANCE },
    { label: 'Internship', value: JobType.INTERNSHIP }
  ]);

  jobStatuses = signal([
    { label: 'Active', value: JobStatus.ACTIVE },
    { label: 'Inactive', value: JobStatus.INACTIVE },
    { label: 'Closed', value: JobStatus.CLOSED }
  ]);

  jobLocationModes = signal([
    { label: 'Remote', value: 'Remote' },
    { label: 'On-Site', value: 'On-Site' },
    { label: 'Hybrid', value: 'Hybrid' }
  ]);

  jobCategories = [
    { label: 'Select Category', value: null },
    ...JobCategoryOptions
  ];

  constructor() {
    this.initializeForm();
    this.loadCountries();
    this.updateDropdownLabels();
    this.translateService.onLangChange.subscribe(() => {
      this.updateDropdownLabels();
    });
  }

  private updateDropdownLabels(): void {
    this.jobTypes.set([
      { label: this.translateService.instant('company_jobs.job_types.full_time'), value: JobType.FULL_TIME },
      { label: this.translateService.instant('company_jobs.job_types.part_time'), value: JobType.PART_TIME },
      { label: this.translateService.instant('company_jobs.job_types.contract'), value: JobType.CONTRACT },
      { label: this.translateService.instant('company_jobs.job_types.freelance'), value: JobType.FREELANCE },
      { label: this.translateService.instant('company_jobs.job_types.internship'), value: JobType.INTERNSHIP }
    ]);

    this.jobStatuses.set([
      { label: this.translateService.instant('company_jobs.job_statuses.active'), value: JobStatus.ACTIVE },
      { label: this.translateService.instant('company_jobs.job_statuses.inactive'), value: JobStatus.INACTIVE },
      { label: this.translateService.instant('company_jobs.job_statuses.closed'), value: JobStatus.CLOSED }
    ]);

    this.jobLocationModes.set([
      {
        label: this.translateService.instant('company_jobs.update_dialog.location_remote'),
        value: this.translateService.instant('company_jobs.update_dialog.location_remote')
      },
      {
        label: this.translateService.instant('company_jobs.update_dialog.location_onsite'),
        value: this.translateService.instant('company_jobs.update_dialog.location_onsite')
      },
      {
        label: this.translateService.instant('company_jobs.update_dialog.location_hybrid'),
        value: this.translateService.instant('company_jobs.update_dialog.location_hybrid')
      }
    ]);
  }

  private initializeForm(): void {
    this.jobForm = this.fb.group({
      title: ['', [Validators.required, Validators.minLength(3)]],
      description: [''], // Optional - no validation at all
      requirements: [''], // Optional - no validation at all
      salary_min: [''], // Optional - no validation at all
      salary_max: [''], // Optional - no validation at all
      location: ['', [Validators.required, Validators.minLength(2)]],
      country: ['', [Validators.required]],
      city: ['', [Validators.required]],
      type: ['', [Validators.required]],
      category: [null], // Optional category
      status: ['', [Validators.required]]
    }, { validators: this.salaryRangeValidator });
  }

  // Custom validator to ensure salary_max >= salary_min (only when both are provided)
  private salaryRangeValidator(control: AbstractControl): ValidationErrors | null {
    const salaryMin = control.get('salary_min')?.value;
    const salaryMax = control.get('salary_max')?.value;
    
    // Only validate if both values are provided and not null/empty
    if (salaryMin !== null && salaryMin !== '' && salaryMax !== null && salaryMax !== '' && salaryMax < salaryMin) {
      return { salaryRange: true };
    }
    
    return null;
  }

  private loadCountries(): void {
    this.enumService.getCountries().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.countries.set(response.data);
        }
      },
      error: (error) => {
       // console.error('Error loading countries:', error);
      }
    });
  }

  ngOnChanges(): void {
    if (this.job && this.visible) {
      this.populateForm(this.job);
    }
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
      category: job.category,
      status: job.status
    });
  }

  onCancel(): void {
    // Reset form to original values and close dialog
    if (this.job) {
      this.populateForm(this.job);
    }
    this.onClose();
  }

  onSave(): void {
    if (this.jobForm.invalid) {
      this.markFormGroupTouched();
      return;
    }

    if (!this.job) {
      return;
    }
    this.isSaving.set(true);
    const formValue = this.jobForm.value;

    // Prepare the data in the format expected by the backend
    const jobData = {
      title: formValue.title,
      description: formValue.description || null,
      requirements: formValue.requirements || null,
      salary_min: formValue.salary_min && formValue.salary_min !== '' ? Number(formValue.salary_min) : 0,
      salary_max: formValue.salary_max && formValue.salary_max !== '' ? Number(formValue.salary_max) : 0,
      location: formValue.location,
      country: formValue.country,
      city: formValue.city,
      type: formValue.type,
      category: formValue.category,
      status: formValue.status
    };
    
    this.jobService.updateJob(this.job.id, jobData).subscribe({
      next: (response: any) => {
        if (response && response.data) {
          this.jobUpdated.emit(response.data);
          this.messageService.add({
            severity: 'success',
            summary: this.translateService.instant('common.success'),
            detail: this.translateService.instant('company_jobs.update_dialog.updated_success')
          });
          this.onClose();
        }
        this.isSaving.set(false);
      },
      error: (error) => {
        //console.error('Error updating job:', error);
        this.isSaving.set(false);
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('common.error'),
          detail: this.translateService.instant('company_jobs.update_dialog.update_error')
        });
      }
    });
  }

  onClose(): void {
    this.visibleChange.emit(false);
  }

  private markFormGroupTouched(): void {
    Object.keys(this.jobForm.controls).forEach(key => {
      const control = this.jobForm.get(key);
      control?.markAsTouched();
    });
  }

  // Helper methods
  getJobTypeLabel(value: string): string {
    const type = this.jobTypes().find((t: { label: string; value: JobType }) => t.value === value);
    return type ? type.label : value;
  }

  getJobStatusLabel(value: string): string {
    const status = this.jobStatuses().find((s: { label: string; value: JobStatus }) => s.value === value);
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
      if (field.errors['required']) {
        return this.translateService.instant('company_jobs.update_dialog.field_required', { field: fieldName });
      }
      if (field.errors['minlength']) {
        return this.translateService.instant('company_jobs.update_dialog.field_too_short', { field: fieldName });
      }
      if (field.errors['min']) {
        return `${fieldName} must be greater than 0`;
      }
    }
    
    // Check for form-level errors (like salaryRange)
    if (this.jobForm.errors && this.jobForm.errors['salaryRange']) {
      return this.translateService.instant('company_jobs.update_dialog.salary_range_error');
    }
    
    return '';
  }
}
