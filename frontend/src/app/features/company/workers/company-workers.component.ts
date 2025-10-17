import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup } from '@angular/forms';
import { RouterModule } from '@angular/router';

// PrimeNG Modules
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { MultiSelectModule } from 'primeng/multiselect';
import { InputNumberModule } from 'primeng/inputnumber';
import { TagModule } from 'primeng/tag';
import { AvatarModule } from 'primeng/avatar';
import { ProgressSpinnerModule } from 'primeng/progressspinner';
import { MessageModule } from 'primeng/message';
import { DividerModule } from 'primeng/divider';
import { PanelModule } from 'primeng/panel';
import { ChipsModule } from 'primeng/chips';
import { PaginatorModule } from 'primeng/paginator';

// Components
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

// Services
import { WorkerProfileService } from '../../../core/services/worker-profile.service';
import { ThemeService } from '../../../core/services/theme.service';

// Models
import { WorkerProfile, ApiResponse } from '../../../core/models';

interface WorkerSearchParams {
  skills?: string;
  nationality?: string;
  min_experience?: number;
  max_experience?: number;
  education?: string;
  page?: number;
  per_page?: number;
}

interface PaginationInfo {
  current_page: number;
  per_page: number;
  total: number;
  last_page: number;
  from: number;
  to: number;
}

@Component({
  selector: 'app-company-workers',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    FormsModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    InputTextModule,
    DropdownModule,
    MultiSelectModule,
    InputNumberModule,
    TagModule,
    AvatarModule,
    ProgressSpinnerModule,
    MessageModule,
    DividerModule,
    PanelModule,
    ChipsModule,
    PaginatorModule,
    HeaderComponent,
    FooterComponent
  ],
  templateUrl: './company-workers.component.html',
  styleUrl: './company-workers.component.scss'
})
export class CompanyWorkersComponent implements OnInit {
  private workerProfileService = inject(WorkerProfileService);
  public themeService = inject(ThemeService);
  private fb = inject(FormBuilder);

  // Signals
  workers = signal<WorkerProfile[]>([]);
  isLoading = signal<boolean>(false);
  error = signal<string | null>(null);
  totalWorkers = signal<number>(0);

  // Pagination
  currentPage = signal<number>(1);
  pageSize = signal<number>(12);
  paginationInfo = signal<PaginationInfo | null>(null);

  // Form
  searchForm: FormGroup;
  showFilters = signal<boolean>(false);

  // Filter options
  educationLevels = [
    { label: 'High School', value: 'High School' },
    { label: 'Associate Degree', value: 'Associate Degree' },
    { label: "Bachelor's Degree", value: "Bachelor's Degree" },
    { label: "Master's Degree", value: "Master's Degree" },
    { label: 'PhD', value: 'PhD' },
    { label: 'Professional Certification', value: 'Professional Certification' }
  ];

  nationalities = [
    { label: 'American', value: 'American' },
    { label: 'British', value: 'British' },
    { label: 'Canadian', value: 'Canadian' },
    { label: 'German', value: 'German' },
    { label: 'French', value: 'French' },
    { label: 'Italian', value: 'Italian' },
    { label: 'Spanish', value: 'Spanish' },
    { label: 'Japanese', value: 'Japanese' },
    { label: 'Chinese', value: 'Chinese' },
    { label: 'Indian', value: 'Indian' },
    { label: 'Brazilian', value: 'Brazilian' },
    { label: 'Australian', value: 'Australian' },
    { label: 'Other', value: 'Other' }
  ];

  constructor() {
    this.searchForm = this.fb.group({
      skills: [''],
      nationality: [''],
      min_experience: [null],
      max_experience: [null],
      education: ['']
    });
  }

  ngOnInit(): void {
    this.loadWorkers();
  }


  loadWorkers(params?: WorkerSearchParams): void {
    this.isLoading.set(true);
    this.error.set(null);

    // Add pagination parameters
    const searchParams: WorkerSearchParams = {
      ...params,
      page: this.currentPage(),
      per_page: this.pageSize()
    };

    console.log('Loading workers with params:', searchParams);
    console.log('API endpoint: /worker-profiles');

    this.workerProfileService.getWorkerProfiles(searchParams).subscribe({
      next: (response: any) => {
        console.log('API Response:', response);
        
        // Check if we have data in the response
        if (response.data && Array.isArray(response.data)) {
          const workerData = response.data;
          this.workers.set(workerData);
          
          // Handle pagination info if available
          if (response.meta) {
            this.paginationInfo.set(response.meta);
            this.totalWorkers.set(response.meta.total);
          } else {
            this.totalWorkers.set(workerData.length);
          }
          
          console.log('Workers set:', workerData);
          console.log('Total workers:', this.totalWorkers());
        } else {
          console.error('API returned no data or invalid data format');
          this.error.set(response.message || 'Failed to load worker profiles');
        }
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('API Error:', error);
        console.error('Error status:', error.status);
        console.error('Error message:', error.message);
        console.error('Error details:', error.error);
        
        if (error.status === 401) {
          this.error.set('Authentication required. Please log in again.');
        } else if (error.status === 403) {
          this.error.set('Access denied. You need company permissions to view worker profiles.');
        } else if (error.status === 404) {
          this.error.set('Worker profiles endpoint not found. Please contact support.');
        } else {
          this.error.set(`Error loading worker profiles: ${error.message || 'Unknown error'}`);
        }
        this.isLoading.set(false);
      }
    });
  }

  onSearch(): void {
    const formValue = this.searchForm.value;
    const params: WorkerSearchParams = {};

    // Only include non-empty values
    if (formValue.skills?.trim()) {
      params.skills = formValue.skills.trim();
    }
    if (formValue.nationality) {
      params.nationality = formValue.nationality;
    }
    if (formValue.min_experience !== null && formValue.min_experience !== '') {
      params.min_experience = formValue.min_experience;
    }
    if (formValue.max_experience !== null && formValue.max_experience !== '') {
      params.max_experience = formValue.max_experience;
    }
    if (formValue.education) {
      params.education = formValue.education;
    }

    this.loadWorkers(params);
  }

  onClearFilters(): void {
    this.searchForm.reset();
    this.currentPage.set(1);
    this.loadWorkers();
  }

  onPageChange(event: any): void {
    this.currentPage.set(event.page + 1); // PrimeNG paginator is 0-based
    this.pageSize.set(event.rows);
    this.loadWorkers();
  }

  toggleFilters(): void {
    this.showFilters.set(!this.showFilters());
  }

  getWorkerDisplayName(worker: WorkerProfile): string {
    if (worker.full_name) {
      return worker.full_name;
    }
    return `${worker.first_name || ''} ${worker.last_name || ''}`.trim() || 'Unknown';
  }

  getWorkerLocation(worker: WorkerProfile): string {
    const currentCountry = worker.current_country || worker.country_of_residence;
    return currentCountry || 'Location not specified';
  }

  getWorkerLanguages(worker: WorkerProfile): string[] {
    if (worker.languages && worker.languages.length > 0) {
      return worker.languages;
    }
    if (worker.personal_information?.languages && worker.personal_information.languages.length > 0) {
      return worker.personal_information.languages;
    }
    return [];
  }

  getWorkerExperience(worker: WorkerProfile): number {
    return worker.experience || 0;
  }

  getWorkerSkills(worker: WorkerProfile): string[] {
    if (worker.skills && worker.skills.length > 0) {
      return worker.skills.slice(0, 5); // Show max 5 skills
    }
    if (worker.keyskills && worker.keyskills.length > 0) {
      return worker.keyskills.slice(0, 5);
    }
    return [];
  }

  getProfilePhotoUrl(worker: WorkerProfile): string {
    if (worker.profile_photo_url) {
      return worker.profile_photo_url;
    }
    return '/assets/images/default-avatar.png'; // Fallback image
  }

  getExperienceLevel(experience: number): string {
    if (experience === 0) return 'Entry Level';
    if (experience < 2) return 'Junior';
    if (experience < 5) return 'Mid-Level';
    if (experience < 10) return 'Senior';
    return 'Expert';
  }

  getExperienceLevelColor(experience: number): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
    if (experience === 0) return 'info';
    if (experience < 2) return 'success';
    if (experience < 5) return 'warning';
    if (experience < 10) return 'danger';
    return 'secondary';
  }
}
