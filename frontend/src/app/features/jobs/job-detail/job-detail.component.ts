import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule, AbstractControl, ValidationErrors } from '@angular/forms';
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
import { LanguageService } from '../../../core/services/language.service';
import { SeoService } from '../../../core/services/seo.service';
import { StructuredDataService } from '../../../core/services/structured-data.service';
import { Job, JobType } from '../../../core/models';
import { FormattingUtil } from '../../../core/utils/formatting.util';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { environment } from '../../../../environments/environment';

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
    TranslateModule,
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
  private translateService = inject(TranslateService);
  private seoService = inject(SeoService);
  private structuredDataService = inject(StructuredDataService);
  protected languageService = inject(LanguageService);

  job = signal<Job | null>(null);
  isLoading = signal<boolean>(false);
  isApplying = signal<boolean>(false);
  hasApplied = signal<boolean>(false);
  
  showApplyDialog = signal<boolean>(false);
  applyForm: FormGroup;

  user = this.authService.currentUser;
  isAuthenticated = this.authService.isAuthenticated;

  constructor() {
    this.applyForm = this.fb.group({
      cover_letter: ['', [this.customCoverLetterValidator]]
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
      next: (response: any) => {
        console.log('Job Detail API Response:', response); // Debug log
        if (response && response.data) {
          const jobData = response.data;
          this.job.set(jobData);
          
          // Setup SEO after job is loaded
          this.setupSEO(jobData);
          
          // Check if user has applied by fetching their applications
          this.checkIfUserApplied(id);
          
          // Increment view count when job is viewed
          this.incrementViewCount(id);
        }
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading job details:', error); // Debug log
        this.isLoading.set(false);
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('job_detail.error'),
          detail: this.translateService.instant('job_detail.failed_load_job')
        });
      }
    });
  }

  setupSEO(job: Job): void {
    const currentLang = this.languageService.getCurrentLanguage();
    const jobUrl = `${environment.siteUrl}/${currentLang}/jobs/${job.id}`;
    const jobDescription = this.truncateDescription(job.description || '', 160);
    const jobTitle = job.title || 'Job Opportunity';
    const companyName = job.company?.name || 'Company';
    
    // Set SEO meta tags
    this.seoService.updateSEO({
      title: jobTitle,
      description: jobDescription,
      keywords: this.generateJobKeywords(job),
      url: jobUrl,
      type: 'article',
      image: job.company?.logo_url ? `${environment.siteUrl}${job.company.logo_url}` : (job.company?.logo_path ? `${environment.siteUrl}${job.company.logo_path}` : `${environment.siteUrl}/assets/images/og-job.jpg`),
      publishedTime: job.created_at || new Date().toISOString(),
      modifiedTime: job.updated_at || job.created_at || new Date().toISOString(),
      author: companyName,
      ogTitle: jobTitle,
      ogDescription: jobDescription,
      ogType: 'article',
      ogUrl: jobUrl,
      twitterCard: 'summary_large_image',
      twitterTitle: jobTitle,
      twitterDescription: jobDescription,
      locale: currentLang,
      alternateLocales: currentLang === 'en' ? ['ar'] : ['en']
    });

    // Generate structured data
    const jobPostingSchema = this.structuredDataService.generateJobPostingSchema(job, job.company);
    this.seoService.updateSEO({
      structuredData: jobPostingSchema
    });

    // Generate breadcrumb schema
    const breadcrumbSchema = this.structuredDataService.generateBreadcrumbSchema([
      { name: 'Home', url: `${environment.siteUrl}/${currentLang}` },
      { name: 'Jobs', url: `${environment.siteUrl}/${currentLang}/jobs` },
      { name: jobTitle, url: jobUrl }
    ]);
    setTimeout(() => {
      const script = document.createElement('script');
      script.type = 'application/ld+json';
      script.text = JSON.stringify(breadcrumbSchema);
      document.head.appendChild(script);
    }, 0);
  }

  private truncateDescription(description: string, maxLength: number): string {
    // Remove HTML tags
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = description;
    let text = tempDiv.textContent || tempDiv.innerText || '';
    text = text.replace(/\s+/g, ' ').trim();
    
    if (text.length <= maxLength) {
      return text;
    }
    return text.substring(0, maxLength - 3) + '...';
  }

  private generateJobKeywords(job: Job): string {
    const keywords: string[] = [];
    
    if (job.title) keywords.push(job.title);
    if (job.category) keywords.push(job.category);
    if (job.type) keywords.push(job.type);
    if (job.city) keywords.push(`jobs in ${job.city}`);
    if (job.country) keywords.push(`jobs in ${job.country}`);
    if (job.company?.name) keywords.push(job.company.name);
    
    keywords.push('jobs', 'employment', 'career', 'hiring');
    
    return keywords.join(', ');
  }

  checkIfUserApplied(jobId: number): void {
    // Only check if user is authenticated
    if (!this.isAuthenticated()) {
      this.hasApplied.set(false);
      return;
    }

    // Fetch user's applications and check if they've applied to this job
    this.applicationService.getMyApplications().subscribe({
      next: (response: any) => {
        console.log('My Applications Response:', response); // Debug log
        if (response && response.data) {
          // Check if any application matches the current job ID
          const applications = Array.isArray(response.data) ? response.data : [];
          const hasAppliedToJob = applications.some((app: any) => app.job_id === jobId);
          this.hasApplied.set(hasAppliedToJob);
          
          // Also update the job's user_has_applied field
          const currentJob = this.job();
          if (currentJob) {
            this.job.set({
              ...currentJob,
              user_has_applied: hasAppliedToJob
            });
          }
        }
      },
      error: (error) => {
        console.error('Error checking applications:', error);
        // Don't show error to user, just assume not applied
        this.hasApplied.set(false);
      }
    });
  }

  onApplyClick(): void {
    // Check if user has already applied
    if (this.job()?.user_has_applied) {
      this.messageService.add({
        severity: 'info',
        summary: 'Already Applied',
        detail: 'You have already applied to this job'
      });
      return;
    }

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
    // Send cover letter only if it's provided and not empty
    const coverLetter = this.applyForm.value.cover_letter?.trim() || null;
    this.applicationService.applyForJob(currentJob.id, coverLetter).subscribe({
      next: (response) => {
        this.isApplying.set(false);
        this.showApplyDialog.set(false);
        this.applyForm.reset();
        
        // Update both the hasApplied signal and job's user_has_applied flag
        this.hasApplied.set(true);
        if (currentJob) {
          this.job.set({
            ...currentJob,
            user_has_applied: true
          });
        }
        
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
    return FormattingUtil.formatSalary(min, max);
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
    const typeMap: { [key: string]: string } = {
      'full_time': this.translateService.instant('jobs.full_time'),
      'part_time': this.translateService.instant('jobs.part_time'),
      'contract': this.translateService.instant('jobs.contract'),
      'freelance': this.translateService.instant('jobs.freelance'),
      'internship': this.translateService.instant('jobs.internship')
    };
    return typeMap[type] || FormattingUtil.formatJobType(type);
  }

  formatCountry(country?: string): string {
    if (!country) return '';
    
    // Use the formatted_country if available, otherwise format the country code
    return country;
  }

  formatCity(city?: string): string {
    if (!city) return '';
    
    // Convert to Title Case
    return city
      .split(' ')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
      .join(' ');
  }

  formatLocation(job: any): string {
    const parts: string[] = [];
    
    if (job?.city) {
      parts.push(this.formatCity(job.city));
    }
    
    if (job?.country) {
      // Use formatted_country if available, otherwise use the country field
      const countryDisplay = job.formatted_country || job.country;
      parts.push(countryDisplay);
    }
    
    // If we have both city and country, return them
    if (parts.length > 0) {
      return parts.join(', ');
    }
    
    // Fallback to the general location field
    return job?.location || '';
  }

  goBack(): void {
    this.router.navigate([this.languageService.getRouteWithLanguage('/jobs')]);
  }

  /**
   * Get route with language prefix
   */
  getRouteWithLanguage(route: string): string {
    return this.languageService.getRouteWithLanguage(route);
  }

  /**
   * Get company detail route with language prefix
   */
  getCompanyDetailRoute(companyId: number | undefined): string {
    if (!companyId) return this.languageService.getRouteWithLanguage('/companies');
    return this.languageService.getRouteWithLanguage(`/companies/${companyId}`);
  }

  incrementViewCount(jobId: number): void {
    // Call the API to increment view count (silently, don't show errors to user)
    this.jobService.incrementJobView(jobId).subscribe({
      next: () => {
        console.log('View count incremented for job:', jobId);
      },
      error: (error) => {
        console.error('Failed to increment view count:', error);
        // Don't show error to user as this is not critical
      }
    });
  }

  formatIndustry(industry: string | undefined): string {
    return FormattingUtil.formatIndustry(industry);
  }

  // Custom validator for cover letter - only validates min length if content is provided
  customCoverLetterValidator(control: AbstractControl): ValidationErrors | null {
    const value = control.value;
    if (!value || value.trim().length === 0) {
      return null; // Valid - empty is allowed
    }
    if (value.trim().length < 50) {
      return { minlength: { requiredLength: 50, actualLength: value.trim().length } };
    }
    return null; // Valid
  }
}
