import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule } from '@angular/forms';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { AutoCompleteModule } from 'primeng/autocomplete';
import { DropdownModule } from 'primeng/dropdown';
import { CardModule } from 'primeng/card';
import { SkeletonModule } from 'primeng/skeleton';
import { TranslateModule } from '@ngx-translate/core';
import { HeaderComponent } from '../../shared/components/header/header.component';
import { FooterComponent } from '../../shared/components/footer/footer.component';
import { JobCardComponent } from '../../shared/components/job-card/job-card.component';
import { JobService } from '../../core/services/job.service';
import { CompanyService } from '../../core/services/company.service';
import { LanguageService } from '../../core/services/language.service';
import { Job, Company, JobType, JobCategory, JobCategoryOptions, PopularJobCategories } from '../../core/models';

@Component({
  selector: 'app-home',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    InputTextModule,
    ButtonModule,
    AutoCompleteModule,
    DropdownModule,
    CardModule,
    SkeletonModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent,
  ],
  templateUrl: './home.component.html',
  styleUrl: './home.component.scss'
})
export class HomeComponent implements OnInit {
  private fb = inject(FormBuilder);
  private jobService = inject(JobService);
  private companyService = inject(CompanyService);
  private router = inject(Router);
  languageService = inject(LanguageService);

  searchForm: FormGroup;
  totalJobCount = 92003; // This could be dynamic from an API
  
  recentJobs = signal<Job[]>([]);
  featuredCompanies = signal<Company[]>([]);
  isLoadingJobs = signal<boolean>(false);
  isLoadingCompanies = signal<boolean>(false);

  jobTypes = [
    { label: 'Full Time', value: JobType.FULL_TIME },
    { label: 'Part Time', value: JobType.PART_TIME },
    { label: 'Contract', value: JobType.CONTRACT },
    { label: 'Freelance', value: JobType.FREELANCE },
    { label: 'Internship', value: JobType.INTERNSHIP }
  ];

  jobCategories = [
    { label: 'All Categories', value: null },
    ...JobCategoryOptions
  ];

  topSkills = [
    'JavaScript', 'TypeScript', 'Angular', 'React', 'Vue.js',
    'Node.js', 'Python', 'Java', 'PHP', 'Laravel',
    'DevOps', 'AWS', 'Docker', 'Kubernetes', 'SQL'
  ];

  popularLocations = [
    'UAE', 'Saudi Arabia', 'Qatar', 'Kuwait', 'Oman', 'Bahrain',
    'Abu Dhabi', 'Dubai', 'Sharjah', 'Riyadh', 'Doha', 'Kuwait City'
  ];

  popularCategories = PopularJobCategories.map(category => ({
    label: JobCategoryOptions.find(opt => opt.value === category)?.label || category,
    value: category
  }));

  topEmployers = [
    { name: 'UBS' }, { name: 'NMC' }, { name: 'APPAREL GROUP' }, { name: 'THUMBAY' },
    { name: 'TARRAD' }, { name: 'KBC' }, { name: 'MAANDAG' }, { name: 'ARCHIRODON' },
    { name: 'WIPRO' }, { name: 'REPORTAGE PROPERTIES' }, { name: 'SAFEEN GROUP' },
    { name: 'RAQMIYAT' }, { name: 'SHARAF GROUP' }, { name: 'MPH' }, { name: 'DUNCAN & ROSS' },
    { name: 'BINGHATTI' }, { name: 'TELEPERFORMANCE' }, { name: 'SUNDUS' }, { name: 'ALMARAI' },
    { name: 'ZULEKHA HOSPITAL' }, { name: 'EKTIFA' }, { name: 'INNOVO' }, { name: 'ABC' },
    { name: 'INNOVATIONS' }, { name: 'SALAM' }, { name: 'ROBT STONE' }, { name: 'TROJAN' },
    { name: 'IMTIAZ' }, { name: 'AIR PRODUCTS' }
  ];

  careerReads = [
    {
      title: 'How to Write a Perfect Resume',
      description: 'Learn the essential tips and tricks to create a resume that stands out.',
      views: '1.2K',
      date: '2 days ago'
    },
    {
      title: 'Interview Preparation Guide',
      description: 'Complete guide to ace your next job interview with confidence.',
      views: '856',
      date: '5 days ago'
    },
    {
      title: 'Career Growth Strategies',
      description: 'Discover proven strategies to advance your career and achieve success.',
      views: '2.1K',
      date: '1 week ago'
    }
  ];

  trendingSearches = [
    { key: 'trending_jobs.hotel_dubai', value: 'Hotel Jobs in Dubai' },
    { key: 'trending_jobs.sales_dubai', value: 'Sales Jobs in Dubai' },
    { key: 'trending_jobs.civil_uae', value: 'Civil Engineering Jobs in UAE' },
    { key: 'trending_jobs.nurse_abu_dhabi', value: 'Nurse Jobs in Abu Dhabi' },
    { key: 'trending_jobs.accountant_saudi', value: 'Accountant Jobs in Saudi Arabia' },
    { key: 'trending_jobs.driver_qatar', value: 'Driver Jobs in Qatar' },
    { key: 'trending_jobs.teacher_kuwait', value: 'Teacher Jobs in Kuwait' },
    { key: 'trending_jobs.it_oman', value: 'IT Jobs in Oman' },
    { key: 'trending_jobs.marketing_bahrain', value: 'Marketing Jobs in Bahrain' }
  ];

  constructor() {
    this.searchForm = this.fb.group({
      keyword: [''],
      location: [''],
      jobType: [null],
      category: [null]
    });
  }

  ngOnInit(): void {
    this.loadRecentJobs();
    this.loadFeaturedCompanies();
  }

  loadRecentJobs(): void {
    this.isLoadingJobs.set(true);
    this.jobService.getRecentJobs().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.recentJobs.set(response.data.slice(0, 6)); // Get first 6 jobs
        }
        this.isLoadingJobs.set(false);
      },
      error: () => {
        this.isLoadingJobs.set(false);
      }
    });
  }

  loadFeaturedCompanies(): void {
    this.isLoadingCompanies.set(true);
    this.companyService.getCompanies({ per_page: 6 }).subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.featuredCompanies.set(response.data);
        }
        this.isLoadingCompanies.set(false);
      },
      error: () => {
        this.isLoadingCompanies.set(false);
      }
    });
  }

  onSearch(): void {
    const searchParams = {
      ...this.searchForm.value,
      // Convert jobType from object to string if needed
      type: this.searchForm.value.jobType?.value || this.searchForm.value.jobType,
      // Convert category from object to string if needed
      category: this.searchForm.value.category?.value || this.searchForm.value.category,
      // Map keyword to search parameter for backend
      search: this.searchForm.value.keyword ? this.searchForm.value.keyword.trim() : undefined
    };
    
    // Remove empty values
    Object.keys(searchParams).forEach(key => {
      if (!searchParams[key]) {
        delete searchParams[key];
      }
    });

    this.router.navigate(['/jobs'], { queryParams: searchParams });
  }

  onSkillClick(skill: string): void {
    this.router.navigate(['/jobs'], { queryParams: { keyword: skill } });
  }

  onCategoryClick(category: any): void {
    this.router.navigate(['/jobs'], { queryParams: { category: category.value } });
  }

  onTrendingSearchClick(searchValue: string): void {
    this.searchForm.patchValue({ keyword: searchValue });
    this.onSearch();
  }

  onApplyJob(job: Job): void {
    this.router.navigate(['/jobs', job.id]);
  }

  onViewJob(job: Job): void {
    this.router.navigate(['/jobs', job.id]);
  }
}

