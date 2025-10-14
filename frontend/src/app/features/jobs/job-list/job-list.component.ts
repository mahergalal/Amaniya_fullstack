import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, FormsModule } from '@angular/forms';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { DropdownModule } from 'primeng/dropdown';
import { SliderModule } from 'primeng/slider';
import { CheckboxModule } from 'primeng/checkbox';
import { PaginatorModule, PaginatorState } from 'primeng/paginator';
import { SkeletonModule } from 'primeng/skeleton';
import { CardModule } from 'primeng/card';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { JobCardComponent } from '../../../shared/components/job-card/job-card.component';
import { JobService } from '../../../core/services/job.service';
import { ApplicationService } from '../../../core/services/application.service';
import { AuthService } from '../../../core/services/auth.service';
import { Job, JobType, JobsApiResponse } from '../../../core/models';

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
    HeaderComponent,
    FooterComponent,
    JobCardComponent
  ],
  templateUrl: './job-list.component.html',
  styleUrl: './job-list.component.scss'
})
export class JobListComponent implements OnInit {
  private fb = inject(FormBuilder);
  private jobService = inject(JobService);
  private applicationService = inject(ApplicationService);
  private authService = inject(AuthService);
  private route = inject(ActivatedRoute);
  private router = inject(Router);

  filterForm: FormGroup;
  jobs = signal<Job[]>([]);
  isLoading = signal<boolean>(false);
  appliedJobIds = signal<Set<number>>(new Set());
  
  totalRecords = signal<number>(0);
  currentPage = signal<number>(1);
  perPage = signal<number>(12);
  
  isAuthenticated = this.authService.isAuthenticated;

  jobTypes = [
    { label: 'All Types', value: null },
    { label: 'Full Time', value: JobType.FULL_TIME },
    { label: 'Part Time', value: JobType.PART_TIME },
    { label: 'Contract', value: JobType.CONTRACT },
    { label: 'Freelance', value: JobType.FREELANCE },
    { label: 'Internship', value: JobType.INTERNSHIP }
  ];

  popularLocations = [
    'UAE', 'Saudi Arabia', 'Qatar', 'Kuwait', 'Oman', 'Bahrain',
    'Abu Dhabi', 'Dubai', 'Sharjah', 'Riyadh', 'Doha', 'Kuwait City'
  ];

  popularCategories = [
    'Top Management', 'Accounts / Tax', 'Banking / Financial Services',
    'Construction', 'HR / Industrial Relations', 'IT / Software',
    'Sales / Business Development', 'Marketing', 'Healthcare',
    'Education', 'Engineering', 'Customer Service'
  ];

  salaryRange = signal<number[]>([0, 200000]);
  activeFilters = signal<{key: string, label: string, value: any}[]>([]);

  constructor() {
    this.filterForm = this.fb.group({
      keyword: [''],
      location: [''],
      type: [null],
      salary_min: [0],
      salary_max: [200000]
    });
  }

  ngOnInit(): void {
    // Fetch user's applications first if authenticated
    if (this.isAuthenticated()) {
      this.fetchUserApplications();
    }

    // Get query params and apply filters
    this.route.queryParams.subscribe(params => {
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
      
      this.loadJobs();
    });

    // Load jobs initially (without filters)
    this.loadJobs();

    // Watch for filter changes
    this.filterForm.valueChanges.subscribe(() => {
      // Don't auto-search, wait for button click
    });
  }

  fetchUserApplications(): void {
    this.applicationService.getMyApplications().subscribe({
      next: (response: any) => {
        console.log('User Applications:', response); // Debug log
        if (response && response.data) {
          const applications = Array.isArray(response.data) ? response.data : [];
          const jobIds = new Set<number>(applications.map((app: any) => app.job_id as number));
          this.appliedJobIds.set(jobIds);
          
          // Update jobs list to mark applied jobs
          this.updateJobsAppliedStatus();
        }
      },
      error: (error) => {
        console.error('Error fetching applications:', error);
        // Silently fail - user just won't see applied status
      }
    });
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
    
    const formValue = this.filterForm.value;
    const params = {
      // Map keyword to search parameter (API expects 'search', not 'keyword')
      // Convert to title case for better backend search compatibility
      search: formValue.keyword ? this.toTitleCase(formValue.keyword.trim()) : undefined,
      location: formValue.location ? formValue.location.trim() : undefined,
      type: formValue.type,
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

    console.log('Loading jobs with params:', params); // Debug log
    console.log('Original form values:', formValue); // Debug log

    this.jobService.searchJobs(params).subscribe({
      next: (response: any) => {
        console.log('API Response:', response); // Debug log
        console.log('Response data:', response?.data); // Debug log
        if (response && response.data) {
          // Handle nested data structure from API
          const jobsData = response.data.data || response.data;
          this.jobs.set(jobsData);
          
          // Update applied status for the loaded jobs
          this.updateJobsAppliedStatus();
          
          // Handle pagination metadata - check multiple possible locations
          const meta = response.data.meta || response.meta;
          const pagination = response.pagination;
          
          // Prioritize pagination.total as it contains the actual total record count
          if (pagination && pagination.total) {
            this.totalRecords.set(pagination.total);
            console.log('Setting total records from pagination:', pagination.total); // Debug log
          } else if (meta) {
            // Fallback to meta-based pagination
            this.totalRecords.set(meta.total || meta.total_jobs || 0);
            this.currentPage.set(meta.current_page || 1);
          }
        }
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading jobs:', error); // Debug log
        this.isLoading.set(false);
      }
    });
  }

  onSearch(): void {
    this.currentPage.set(1); // Reset to first page
    this.updateActiveFilters();
    this.loadJobs();
    
    // Update URL with search params
    this.router.navigate([], {
      relativeTo: this.route,
      queryParams: this.filterForm.value,
      queryParamsHandling: 'merge'
    });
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

  formatSalary(value: number): string {
    return '$' + (value / 1000) + 'k';
  }

  onApplyJob(job: Job): void {
    this.router.navigate(['/jobs', job.id]);
  }

  onViewJob(job: Job): void {
    this.router.navigate(['/jobs', job.id]);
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
      const jobType = this.jobTypes.find(t => t.value === formValue.type);
      filters.push({
        key: 'type',
        label: 'Job Type',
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

  selectCategory(category: string): void {
    this.filterForm.patchValue({ keyword: category });
    this.onSearch();
  }

  private toTitleCase(str: string): string {
    return str.replace(/\w\S*/g, (txt) => {
      return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();
    });
  }
}

