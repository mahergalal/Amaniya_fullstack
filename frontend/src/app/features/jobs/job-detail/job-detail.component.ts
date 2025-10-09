import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule } from '@angular/forms';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { ChipModule } from 'primeng/chip';
import { DividerModule } from 'primeng/divider';
import { DialogModule } from 'primeng/dialog';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { MessageModule } from 'primeng/message';
import { SkeletonModule } from 'primeng/skeleton';
import { ToastModule } from 'primeng/toast';
import { MessageService } from 'primeng/api';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { JobService } from '../../../core/services/job.service';
import { ApplicationService } from '../../../core/services/application.service';
import { AuthService } from '../../../core/services/auth.service';
import { Job } from '../../../core/models';

@Component({
  selector: 'app-job-detail',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    TagModule,
    ChipModule,
    DividerModule,
    DialogModule,
    InputTextareaModule,
    MessageModule,
    SkeletonModule,
    ToastModule,
    HeaderComponent,
    FooterComponent
  ],
  providers: [MessageService],
  templateUrl: './job-detail.component.html',
  styleUrl: './job-detail.component.scss'
})
export class JobDetailComponent implements OnInit {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private fb = inject(FormBuilder);
  private jobService = inject(JobService);
  private applicationService = inject(ApplicationService);
  private authService = inject(AuthService);
  private messageService = inject(MessageService);

  job = signal<Job | null>(null);
  isLoading = signal<boolean>(false);
  isApplying = signal<boolean>(false);
  
  showApplyDialog = signal<boolean>(false);
  applyForm: FormGroup;

  user = this.authService.currentUser;
  isAuthenticated = this.authService.isAuthenticated;

  constructor() {
    this.applyForm = this.fb.group({
      cover_letter: ['', [Validators.required, Validators.minLength(50)]]
    });
  }

  ngOnInit(): void {
    this.route.params.subscribe(params => {
      const jobId = +params['id'];
      if (jobId) {
        this.loadJobDetail(jobId);
      }
    });
  }

  loadJobDetail(id: number): void {
    this.isLoading.set(true);
    this.jobService.getJob(id).subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.job.set(response.data);
        }
        this.isLoading.set(false);
      },
      error: () => {
        this.isLoading.set(false);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to load job details'
        });
      }
    });
  }

  onApplyClick(): void {
    if (!this.isAuthenticated()) {
      this.messageService.add({
        severity: 'warning',
        summary: 'Authentication Required',
        detail: 'Please login to apply for this job'
      });
      this.router.navigate(['/auth/login'], {
        queryParams: { returnUrl: this.router.url }
      });
      return;
    }

    const currentUser = this.user();
    if (currentUser && currentUser.role !== 'worker') {
      this.messageService.add({
        severity: 'warning',
        summary: 'Access Denied',
        detail: 'Only workers can apply for jobs'
      });
      return;
    }

    this.showApplyDialog.set(true);
  }

  onSubmitApplication(): void {
    if (this.applyForm.invalid) {
      this.applyForm.markAllAsTouched();
      return;
    }

    const currentJob = this.job();
    if (!currentJob) return;

    this.isApplying.set(true);
    this.applicationService.applyForJob(currentJob.id, this.applyForm.value).subscribe({
      next: (response) => {
        this.isApplying.set(false);
        this.showApplyDialog.set(false);
        this.applyForm.reset();
        
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Your application has been submitted successfully'
        });

        // Navigate to applications page
        setTimeout(() => {
          this.router.navigate(['/worker/applications']);
        }, 2000);
      },
      error: (error) => {
        this.isApplying.set(false);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: error.message || 'Failed to submit application'
        });
      }
    });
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

  goBack(): void {
    this.router.navigate(['/jobs']);
  }
}

