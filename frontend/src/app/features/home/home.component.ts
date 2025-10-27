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
import { HeaderComponent } from '../../shared/components/header/header.component';
import { FooterComponent } from '../../shared/components/footer/footer.component';
import { JobCardComponent } from '../../shared/components/job-card/job-card.component';
import { JobService } from '../../core/services/job.service';
import { CompanyService } from '../../core/services/company.service';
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

  searchForm: FormGroup;
  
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
    'Hotel Jobs in Dubai', 'Sales Jobs in Dubai', 'Civil Engineering Jobs in UAE',
    'Nurse Jobs in Abu Dhabi', 'Accountant Jobs in Saudi Arabia', 'Driver Jobs in Qatar',
    'Teacher Jobs in Kuwait', 'IT Jobs in Oman', 'Marketing Jobs in Bahrain'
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

  onApplyJob(job: Job): void {
    this.router.navigate(['/jobs', job.id]);
  }

  onViewJob(job: Job): void {
    this.router.navigate(['/jobs', job.id]);
  }
}

