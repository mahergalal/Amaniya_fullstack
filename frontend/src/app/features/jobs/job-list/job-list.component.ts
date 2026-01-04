import { Component, inject, OnInit, OnDestroy, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, FormsModule, Validators, AbstractControl, ValidationErrors } from '@angular/forms';
import { forkJoin, Subject, debounceTime, takeUntil, of } from 'rxjs';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { DropdownModule } from 'primeng/dropdown';
import { SliderModule } from 'primeng/slider';
import { CheckboxModule } from 'primeng/checkbox';
import { PaginatorModule, PaginatorState } from 'primeng/paginator';
import { SkeletonModule } from 'primeng/skeleton';
import { CardModule } from 'primeng/card';
import { TagModule } from 'primeng/tag';
import { DialogModule } from 'primeng/dialog';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { MessageModule } from 'primeng/message';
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
import { Job, JobType, JobsApiResponse, JobCategory, JobCategoryOptions, PopularJobCategories } from '../../../core/models';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { environment } from '../../../../environments/environment';

@Component({
  selector: 'app-job-list',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    FormsModule,
    InputTextModule,
    ButtonModule,
    DropdownModule,
    SliderModule,
    CheckboxModule,
    PaginatorModule,
    SkeletonModule,
    CardModule,
    TagModule,
    DialogModule,
    InputTextareaModule,
    MessageModule,
    ToastModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent
  ],
  providers: [MessageService],
  templateUrl: './job-list.component.html',
  styleUrl: './job-list.component.scss'
})
export class JobListComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private jobService = inject(JobService);
  private applicationService = inject(ApplicationService);
  private authService = inject(AuthService);
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private messageService = inject(MessageService);
  private translateService = inject(TranslateService);
  private languageService = inject(LanguageService);
  private seoService = inject(SeoService);
  private structuredDataService = inject(StructuredDataService);

  // For cleanup
  private destroy$ = new Subject<void>();
  private searchSubject$ = new Subject<void>();

  filterForm: FormGroup;
  jobs = signal<Job[]>([]);
  isLoading = signal<boolean>(false);
  appliedJobIds = signal<Set<number>>(new Set());
  
  totalRecords = signal<number>(0);
  currentPage = signal<number>(1);
  perPage = signal<number>(12);
  
  isAuthenticated = this.authService.isAuthenticated;

  jobTypes = computed(() => [
    { label: this.translateService.instant('jobs.all_types'), value: null },
    { label: this.translateService.instant('jobs.full_time'), value: JobType.FULL_TIME },
    { label: this.translateService.instant('jobs.part_time'), value: JobType.PART_TIME },
    { label: this.translateService.instant('jobs.contract'), value: JobType.CONTRACT },
    { label: this.translateService.instant('jobs.freelance'), value: JobType.FREELANCE },
    { label: this.translateService.instant('jobs.internship'), value: JobType.INTERNSHIP }
  ]);

  jobCategories = computed(() => [
    { label: this.translateService.instant('jobs.all_categories'), value: null },
    ...JobCategoryOptions
  ]);

  popularLocations = [
    'United Arab Emirates', 'Saudi Arabia', 'Qatar', 'Kuwait', 'Oman', 'Bahrain',
    'Egypt', 'Jordan', 'Lebanon', 'Iraq', 'Yemen', 'Libya'
  ];

  popularCategories = PopularJobCategories.map(category => ({
    label: JobCategoryOptions.find(opt => opt.value === category)?.label || category,
    value: category
  }));

  salaryRange = signal<number[]>([0, 200000]);
  activeFilters = signal<{key: string, label: string, value: any}[]>([]);
  
  showApplyDialog = signal<boolean>(false);
  selectedJob = signal<Job | null>(null);
  isApplying = signal<boolean>(false);
  applyForm: FormGroup;

  constructor() {
    this.filterForm = this.fb.group({
      keyword: [''],
      location: [''],
      type: [null],
      category: [null],
      salary_min: [0],
      salary_max: [200000]
    });

    this.applyForm = this.fb.group({
      cover_letter: ['', [this.customCoverLetterValidator]]
    });
  }

  ngOnInit(): void {
    // Setup SEO
    this.setupSEO();
    
    // Get query params and apply filters
    this.route.queryParams.pipe(
      takeUntil(this.destroy$)
    ).subscribe(params => {
      // Handle both 'q' and 'keyword' query parameters for backward compatibility
      const keyword = params['q'] || params['keyword'];
      if (keyword) {
        this.filterForm.patchValue({ keyword: keyword });
      }
      if (params['location']) {
        this.filterForm.patchValue({ location: params['location'] });
      }
      if (params['type']) {
        this.filterForm.patchValue({ type: params['type'] });
      }
      if (params['category']) {
        this.filterForm.patchValue({ category: params['category'] });
      }
      
      // Load data in parallel for better performance
      this.loadDataInParallel();
    });

    // Load data initially (without filters)
    this.loadDataInParallel();

    // Setup debounced search
    this.searchSubject$.pipe(
      debounceTime(300),
      takeUntil(this.destroy$)
    ).subscribe(() => {
      this.performSearch();
    });
  }

  ngOnDestroy(): void {
    this.destroy$.next();
    this.destroy$.complete();
  }

  /**
   * Load jobs and user applications in parallel for better performance
   */
  private loadDataInParallel(): void {
    this.isLoading.set(true);
    
    // Prepare parallel requests
    const requests: any = {
      jobs: this.jobService.searchJobs(this.buildSearchParams())
    };

    // Add applications request only if authenticated
    if (this.isAuthenticated()) {
      requests.applications = this.applicationService.getMyApplications();
    } else {
      requests.applications = of({ success: true, data: [] });
    }

    forkJoin(requests).pipe(
      takeUntil(this.destroy$)
    ).subscribe({
      next: (results: any) => {
        // Handle jobs
        this.handleJobsResponse(results.jobs);
        
        // Handle applications if authenticated
        if (this.isAuthenticated() && results.applications?.data) {
          this.handleApplicationsResponse(results.applications);
        }
        
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading data:', error);
        this.isLoading.set(false);
      }
    });
  }

  /**
   * Build search parameters from form and current state
   */
  private buildSearchParams(): any {
    const formValue = this.filterForm.value;
    const params = {
      search: formValue.keyword ? this.toTitleCase(formValue.keyword.trim()) : undefined,
      location: formValue.location ? formValue.location.trim() : undefined,
      type: formValue.type,
      category: formValue.category,
      salary_min: formValue.salary_min,
      salary_max: formValue.salary_max,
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
   * Setup SEO for job listings page
   */
  setupSEO(): void {
    const currentLang = this.languageService.getCurrentLanguage();
    const jobsUrl = `${environment.siteUrl}/${currentLang}/jobs`;
    
    this.seoService.updateSEO({
      title: currentLang === 'ar' ? 'البحث عن الوظائف' : 'Browse Jobs',
      description: currentLang === 'ar'
        ? 'تصفح آلاف الوظائف المتاحة في الإمارات والخليج. وظائف في دبي، أبوظبي، الرياض، الدوحة والمزيد. ابحث حسب الفئة، الموقع، النوع والراتب.'
        : 'Browse thousands of available jobs in UAE and GCC. Jobs in Dubai, Abu Dhabi, Riyadh, Doha and more. Search by category, location, type and salary.',
      keywords: currentLang === 'ar'
        ? 'وظائف، البحث عن وظيفة، دبي، أبوظبي، الإمارات، السعودية، قطر، الخليج، عمل'
        : 'jobs, job search, Dubai, Abu Dhabi, UAE, Saudi Arabia, Qatar, GCC, employment',
      url: jobsUrl,
      type: 'website',
      image: `${environment.siteUrl}/assets/images/og-jobs.jpg`,
      ogType: 'website',
      twitterCard: 'summary_large_image',
      locale: currentLang,
      alternateLocales: currentLang === 'en' ? ['ar'] : ['en']
    });
  }

  /**
   * Update SEO with job count
   */
  updateSEOWithJobCount(totalJobs: number): void {
    const currentLang = this.languageService.getCurrentLanguage();
    const jobsUrl = `${environment.siteUrl}/${currentLang}/jobs`;
    
    // Update description with job count
    const description = currentLang === 'ar'
      ? `تصفح ${totalJobs} وظيفة متاحة في الإمارات والخليج. وظائف في دبي، أبوظبي، الرياض، الدوحة والمزيد.`
      : `Browse ${totalJobs} available jobs in UAE and GCC. Jobs in Dubai, Abu Dhabi, Riyadh, Doha and more.`;
    
    this.seoService.updateSEO({
      description: description,
      url: jobsUrl
    });

    // Add structured data for job listing page
    const jobListingSchema = this.structuredDataService.generateJobListingPageSchema(totalJobs, this.currentPage(), this.perPage());
    this.seoService.updateSEO({
      structuredData: jobListingSchema
    });
  }

  /**
   * Handle jobs API response
   */
  private handleJobsResponse(response: any): void {
    if (response && response.data) {
      const jobsData = response.data.data || response.data;
      this.jobs.set(jobsData);
      
      // Update applied status for the loaded jobs
      this.updateJobsAppliedStatus();
      
      const meta = response.data.meta || response.meta;
      const pagination = response.pagination;
      
      let total = 0;
      if (pagination && pagination.total) {
        total = pagination.total;
        this.totalRecords.set(total);
      } else if (meta) {
        total = meta.total || meta.total_jobs || 0;
        this.totalRecords.set(total);
        this.currentPage.set(meta.current_page || 1);
      }
      
      // Update SEO with job count
      if (total > 0) {
        this.updateSEOWithJobCount(total);
      }
    }
  }

  /**
   * Handle applications API response
   */
  private handleApplicationsResponse(response: any): void {
    if (response && response.data) {
      const applications = Array.isArray(response.data) ? response.data : [];
      const jobIds = new Set<number>(applications.map((app: any) => app.job_id as number));
      this.appliedJobIds.set(jobIds);
      
      // Update jobs list to mark applied jobs
      this.updateJobsAppliedStatus();
    }
  }


  updateJobsAppliedStatus(): void {
    const currentJobs = this.jobs();
    const appliedIds = this.appliedJobIds();
    
    const updatedJobs = currentJobs.map(job => ({
      ...job,
      user_has_applied: appliedIds.has(job.id)
    }));
    
    this.jobs.set(updatedJobs);
  }

  loadJobs(): void {
    this.isLoading.set(true);

    this.jobService.searchJobs(this.buildSearchParams()).pipe(
      takeUntil(this.destroy$)
    ).subscribe({
      next: (response: any) => {
        this.handleJobsResponse(response);
        
        // If authenticated, also fetch applications to update applied status
        if (this.isAuthenticated()) {
          this.fetchUserApplications();
        }
        
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading jobs:', error);
        this.isLoading.set(false);
      }
    });
  }

  /**
   * Fetch user applications (called after jobs are loaded)
   */
  private fetchUserApplications(): void {
    this.applicationService.getMyApplications().pipe(
      takeUntil(this.destroy$)
    ).subscribe({
      next: (response: any) => {
        this.handleApplicationsResponse(response);
      },
      error: (error) => {
        console.error('Error fetching applications:', error);
        // Silently fail - user just won't see applied status
      }
    });
  }

  onSearch(): void {
    this.currentPage.set(1); // Reset to first page
    this.updateActiveFilters();
    
    // Use debounced search for better performance
    this.searchSubject$.next();
    
    // Update URL with search params
    this.router.navigate([], {
      relativeTo: this.route,
      queryParams: this.filterForm.value,
      queryParamsHandling: 'merge'
    });
  }

  /**
   * Perform the actual search (called after debounce)
   */
  private performSearch(): void {
    this.loadJobs();
  }

  onClearFilters(): void {
    this.filterForm.reset({
      keyword: '',
      location: '',
      type: null,
      salary_min: 0,
      salary_max: 200000
    });
    this.salaryRange.set([0, 200000]);
    this.activeFilters.set([]);
    this.onSearch();
  }

  onPageChange(event: PaginatorState): void {
    this.currentPage.set((event.page || 0) + 1);
    this.perPage.set(event.rows || 12);
    this.loadJobs();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  onSalaryRangeChange(event: any): void {
    const values = event.values || event;
    if (Array.isArray(values) && values.length === 2) {
      this.filterForm.patchValue({
        salary_min: values[0],
        salary_max: values[1]
      });
    }
  }

  formatSalary(min?: number, max?: number): string {
    if (!min && !max) return 'Salary not specified';
    if (min && max) {
      return `$${(min / 1000).toFixed(0)}k - $${(max / 1000).toFixed(0)}k`;
    }
    if (min) return `$${(min / 1000).toFixed(0)}k+`;
    if (max) return `Up to $${(max / 1000).toFixed(0)}k`;
    return 'Salary not specified';
  }

  formatJobType(type: JobType): string {
    const typeMap: { [key in JobType]: string } = {
      [JobType.FULL_TIME]: this.translateService.instant('jobs.full_time'),
      [JobType.PART_TIME]: this.translateService.instant('jobs.part_time'),
      [JobType.CONTRACT]: this.translateService.instant('jobs.contract'),
      [JobType.FREELANCE]: this.translateService.instant('jobs.freelance'),
      [JobType.INTERNSHIP]: this.translateService.instant('jobs.internship')
    };
    return typeMap[type] || 'Unknown';
  }

  getJobTypeColor(type: JobType): "success" | "info" | "warning" | "danger" | "secondary" | "contrast" {
    const colorMap: { [key in JobType]: "success" | "info" | "warning" | "danger" | "secondary" | "contrast" } = {
      [JobType.FULL_TIME]: 'success',
      [JobType.PART_TIME]: 'info',
      [JobType.CONTRACT]: 'warning',
      [JobType.FREELANCE]: 'contrast',
      [JobType.INTERNSHIP]: 'secondary'
    };
    return colorMap[type] || 'secondary';
  }

  onCardClick(job: Job, event: Event): void {
    // Check if the click came from a button or interactive element
    const target = event.target as HTMLElement;
    const isButton = target.closest('button') || target.closest('[role="button"]') || target.closest('.job-actions');
    
    // Debug logging
    console.log('Card click detected:', {
      target: target.tagName,
      className: target.className,
      isButton: !!isButton,
      jobId: job.id,
      isApplied: this.appliedJobIds().has(job.id),
      targetText: target.textContent?.trim(),
      parentElement: target.parentElement?.tagName,
      parentClassName: target.parentElement?.className
    });
    
    if (isButton) {
      // Don't navigate if clicking on buttons
      console.log('Click came from button, preventing navigation');
      return;
    }
    
    // Navigate to job details for card clicks
    console.log('Navigating to job details');
    this.onViewJob(job);
  }

  onAppliedButtonClick(job: Job, event: Event): void {
    console.log('Applied button clicked!', {
      jobId: job.id,
      event: event,
      target: event.target,
      currentTarget: event.currentTarget
    });
    
    // Stop all event propagation
    event.stopPropagation();
    event.preventDefault();
    
    // This should never happen since button is disabled, but just in case
    console.log('Applied button click blocked - job already applied');
    return;
  }

  onApplyJob(job: Job, event?: Event): void {
    if (event) {
      event.stopPropagation();
    }
    
    // Prevent any action if job is already applied
    if (this.appliedJobIds().has(job.id)) {
      console.log('Job already applied, ignoring click');
      return; // Already applied - button should be disabled but just in case
    }
    
    if (!this.isAuthenticated()) {
      this.router.navigate([this.languageService.getRouteWithLanguage('/auth/login')]);
      return;
    }
    
    // Set selected job and show dialog
    this.selectedJob.set(job);
    this.showApplyDialog.set(true);
    this.applyForm.reset();
  }

  onSubmitApplication(): void {
    if (this.applyForm.valid && this.selectedJob()) {
      const coverLetter = this.applyForm.get('cover_letter')?.value?.trim() || null;
      this.submitApplication(this.selectedJob()!.id, coverLetter);
    }
  }

  private submitApplication(jobId: number, coverLetter: string): void {
    this.isApplying.set(true);
    
    this.applicationService.applyForJob(jobId, coverLetter).subscribe({
      next: (response: any) => {
        console.log('Application submitted successfully:', response);
        
        // Add job to applied jobs set
        const currentAppliedIds = this.appliedJobIds();
        currentAppliedIds.add(jobId);
        this.appliedJobIds.set(new Set(currentAppliedIds));
        
        // Update the specific job in the jobs list
        const currentJobs = this.jobs();
        const updatedJobs = currentJobs.map(job => 
          job.id === jobId ? { ...job, user_has_applied: true } : job
        );
        this.jobs.set(updatedJobs);
        
        // Close dialog and show success message
        this.showApplyDialog.set(false);
        this.selectedJob.set(null);
        this.isApplying.set(false);
        
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Your application has been submitted successfully'
        });
      },
      error: (error: any) => {
        console.error('Error submitting application:', error);
        this.isApplying.set(false);
        
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: error.message || 'Failed to submit application'
        });
      }
    });
  }

  onViewDetailsClick(job: Job, event: Event): void {
    console.log('View Details button clicked!', {
      jobId: job.id,
      event: event,
      target: event.target,
      currentTarget: event.currentTarget
    });
    
    event.stopPropagation();
    this.router.navigate([this.languageService.getRouteWithLanguage(`/jobs/${job.id}`)]);
  }

  onViewJob(job: Job, event?: Event): void {
    console.log('onViewJob called!', {
      jobId: job.id,
      event: event,
      stackTrace: new Error().stack
    });
    
    if (event) {
      event.stopPropagation();
    }
    this.router.navigate([this.languageService.getRouteWithLanguage(`/jobs/${job.id}`)]);
  }

  updateActiveFilters(): void {
    const formValue = this.filterForm.value;
    const filters: {key: string, label: string, value: any}[] = [];

    if (formValue.keyword) {
      filters.push({
        key: 'keyword',
        label: 'Keywords',
        value: formValue.keyword
      });
    }

    if (formValue.location) {
      filters.push({
        key: 'location',
        label: 'Location',
        value: formValue.location
      });
    }

    if (formValue.type) {
      const jobType = this.jobTypes().find((t: any) => t.value === formValue.type);
      filters.push({
        key: 'type',
        label: this.translateService.instant('jobs.job_type'),
        value: jobType?.label || formValue.type
      });
    }

    if (formValue.salary_min > 0 || formValue.salary_max < 200000) {
      filters.push({
        key: 'salary',
        label: 'Salary',
        value: `${this.formatSalary(formValue.salary_min)} - ${this.formatSalary(formValue.salary_max)}`
      });
    }

    this.activeFilters.set(filters);
  }

  removeFilter(filterKey: string): void {
    if (filterKey === 'salary') {
      this.filterForm.patchValue({
        salary_min: 0,
        salary_max: 200000
      });
      this.salaryRange.set([0, 200000]);
    } else {
      this.filterForm.patchValue({ [filterKey]: filterKey === 'type' ? null : '' });
    }
    this.onSearch();
  }

  hasActiveFilters(): boolean {
    return this.activeFilters().length > 0;
  }

  selectLocation(location: string): void {
    this.filterForm.patchValue({ location });
    this.onSearch();
  }

  selectCategory(category: any): void {
    this.filterForm.patchValue({ category: category.value });
    this.onSearch();
  }

  private toTitleCase(str: string): string {
    return str.replace(/\w\S*/g, (txt) => {
      return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();
    });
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

