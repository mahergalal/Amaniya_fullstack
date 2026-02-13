import {
  Component,
  OnInit,
  inject,
  signal,
  AfterViewInit,
  ElementRef,
  ViewChild,
  OnDestroy,
  computed,
} from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup } from '@angular/forms';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
import { forkJoin, Subject, debounceTime, takeUntil } from 'rxjs';
import { TranslateModule, TranslateService } from '@ngx-translate/core';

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
import { ToastModule } from 'primeng/toast';
import { MessageService } from 'primeng/api';
import { DividerModule } from 'primeng/divider';
import { PanelModule } from 'primeng/panel';
import { ChipsModule } from 'primeng/chips';
import { PaginatorModule, PaginatorState } from 'primeng/paginator';
import { InputSwitchModule } from 'primeng/inputswitch';
import { TooltipModule } from 'primeng/tooltip';

// Components
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

// Services
import { WorkerProfileService } from '../../../core/services/worker-profile.service';
import { ThemeService } from '../../../core/services/theme.service';
import { SubscriptionPermissionService } from '../../../core/services/subscription-permission.service';
import { LanguageService } from '../../../core/services/language.service';

// Models
import { WorkerProfile, ApiResponse, getNationalityLabel } from '../../../core/models';
import { environment } from '../../../../environments/environment';

interface WorkerSearchParams {
  search?: string;
  boolean_search?: boolean;
  skills?: string;
  nationality?: string;
  location?: string;
  profession?: string;
  profession_type?: string;
  worker_type?: string;
  min_experience?: number;
  max_experience?: number;
  education?: string;
  category?: string;
  page?: number;
  per_page?: number;
  sort_by?: string;
  sort_direction?: string;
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
    ToastModule,
    InputSwitchModule,
    TooltipModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent,
  ],
  providers: [MessageService],
  templateUrl: './company-workers.component.html',
  styleUrl: './company-workers.component.scss',
})
export class CompanyWorkersComponent implements OnInit, AfterViewInit, OnDestroy {
  private workerProfileService = inject(WorkerProfileService);
  public themeService = inject(ThemeService);
  private subscriptionPermissionService = inject(SubscriptionPermissionService);
  private messageService = inject(MessageService);
  private fb = inject(FormBuilder);
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private translateService = inject(TranslateService);
  public languageService = inject(LanguageService);

  @ViewChild('filterCard', { static: false }) filterCard!: ElementRef;

  // For cleanup
  private destroy$ = new Subject<void>();
  private searchSubject$ = new Subject<void>();

  // Signals
  workers = signal<WorkerProfile[]>([]);
  isLoading = signal<boolean>(false);
  error = signal<string | null>(null);
  totalWorkers = signal<number>(0);
  canViewProfiles = signal<boolean>(true);
  workerPermissions = signal<Map<number, { canContact: boolean; canView: boolean }>>(new Map());

  // Pagination
  currentPage = signal<number>(1);
  pageSize = signal<number>(12);
  perPage = signal<number>(12);
  totalRecords = signal<number>(0);
  paginationInfo = signal<PaginationInfo | null>(null);

  // Form
  searchForm: FormGroup;
  showFilters = signal<boolean>(true); // Default to expanded for better UX

  // General search
  generalSearch = signal<string>('');
  booleanSearch = signal<boolean>(false);

  // Boolean search getter/setter for ngModel compatibility
  get booleanSearchEnabled(): boolean {
    return this.booleanSearch();
  }

  set booleanSearchEnabled(value: boolean) {
    this.booleanSearch.set(value);
  }

  // Filter options - computed for dynamic translation
  educationLevels = computed(() => [
    {
      label: this.translateService.instant('worker_profile.education_high_school'),
      value: 'High School',
    },
    {
      label: this.translateService.instant('worker_profile.education_associate'),
      value: 'Associate Degree',
    },
    {
      label: this.translateService.instant('worker_profile.education_bachelor'),
      value: "Bachelor's Degree",
    },
    {
      label: this.translateService.instant('worker_profile.education_master'),
      value: "Master's Degree",
    },
    { label: this.translateService.instant('worker_profile.education_phd'), value: 'PhD' },
    {
      label: this.translateService.instant('worker_profile.education_professional'),
      value: 'Professional Certification',
    },
  ]);

  // Search options from API
  nationalities: string[] = [];

  // Helper function for template
  getNationalityLabel = getNationalityLabel;
  locations: string[] = [];
  professions: string[] = [];

  // Popular options for quick filters
  popularLocations = [
    'United Arab Emirates',
    'Saudi Arabia',
    'Qatar',
    'Kuwait',
    'Oman',
    'Bahrain',
    'Egypt',
    'Jordan',
    'Lebanon',
    'Turkey',
    'India',
    'Pakistan',
  ];

  popularProfessions = [
    'Software Engineer',
    'Web Developer',
    'Data Scientist',
    'Project Manager',
    'Business Analyst',
    'Marketing Manager',
    'Sales Representative',
    'Accountant',
  ];

  // Worker type options - computed for dynamic translation
  workerTypes = computed(() => [
    { label: this.translateService.instant('worker_profile.worker_type_all'), value: '' },
    {
      label: this.translateService.instant('worker_profile.worker_type_employee'),
      value: 'employee',
    },
    {
      label: this.translateService.instant('worker_profile.worker_type_contractor'),
      value: 'contractor',
    },
    {
      label: this.translateService.instant('worker_profile.worker_type_freelancer'),
      value: 'freelancer',
    },
    {
      label: this.translateService.instant('worker_profile.worker_type_consultant'),
      value: 'consultant',
    },
    { label: this.translateService.instant('worker_profile.worker_type_intern'), value: 'intern' },
    {
      label: this.translateService.instant('worker_profile.worker_type_student'),
      value: 'student',
    },
  ]);

  // Active filters tracking
  activeFilters = signal<{ key: string; label: string; value: any }[]>([]);

  jobCategories = computed(() => [
    { label: this.translateService.instant('tawteen.filter_category_all'), value: '' },
    { label: this.translateService.instant('tawteen.category_housemaid'), value: 'Housemaid' },
    { label: this.translateService.instant('tawteen.category_driver'), value: 'Driver' },
    { label: this.translateService.instant('tawteen.category_security'), value: 'Security Guard' },
    { label: this.translateService.instant('tawteen.category_nanny'), value: 'Nanny' },
    { label: this.translateService.instant('tawteen.category_cleaner'), value: 'Cleaner' },
    { label: this.translateService.instant('tawteen.category_cook'), value: 'Cook' },
    { label: this.translateService.instant('tawteen.category_gardener'), value: 'Gardener' },
    { label: this.translateService.instant('tawteen.category_electrician'), value: 'Electrician' },
    { label: this.translateService.instant('tawteen.category_plumber'), value: 'Plumber' },
    { label: this.translateService.instant('tawteen.category_other'), value: 'Other' },
  ]);

  constructor() {
    this.searchForm = this.fb.group({
      skills: [''],
      nationality: [''],
      location: [''],
      profession: [''],
      worker_type: [''],
      min_experience: [null],
      max_experience: [null],
      education: [''],
      category: [''],
    });
  }

  ngOnInit(): void {
    // Get initial query params and apply filters
    const params = this.route.snapshot.queryParams;

    if (params['skills']) {
      this.searchForm.patchValue({ skills: params['skills'] });
    }
    if (params['location']) {
      this.searchForm.patchValue({ location: params['location'] });
    }
    if (params['nationality']) {
      this.searchForm.patchValue({ nationality: params['nationality'] });
    }
    if (params['profession']) {
      this.searchForm.patchValue({ profession: params['profession'] });
    }
    if (params['worker_type']) {
      this.searchForm.patchValue({ worker_type: params['worker_type'] });
    }
    if (params['min_experience']) {
      this.searchForm.patchValue({ min_experience: parseInt(params['min_experience']) });
    }
    if (params['max_experience']) {
      this.searchForm.patchValue({ max_experience: parseInt(params['max_experience']) });
    }
    if (params['education']) {
      this.searchForm.patchValue({ education: params['education'] });
    }
    if (params['search']) {
      this.generalSearch.set(params['search']);
    }
    if (params['boolean_search']) {
      this.booleanSearch.set(
        params['boolean_search'] === 'true' || params['boolean_search'] === true,
      );
    }

    // Load data in parallel for better performance
    this.loadDataInParallel();

    // Setup debounced search
    this.searchSubject$.pipe(debounceTime(300), takeUntil(this.destroy$)).subscribe(() => {
      this.performSearch();
    });
  }

  ngOnDestroy(): void {
    this.destroy$.next();
    this.destroy$.complete();
  }

  /**
   * Load search options and workers in parallel for better performance
   */
  private loadDataInParallel(): void {
    this.isLoading.set(true);

    forkJoin({
      searchOptions: this.workerProfileService.getSearchOptions(),
      permissions: this.subscriptionPermissionService.canViewProfiles(),
      workers: this.workerProfileService.getWorkerProfiles(this.buildSearchParams()),
    })
      .pipe(takeUntil(this.destroy$))
      .subscribe({
        next: (results) => {
          // Handle search options
          if (results.searchOptions.success && results.searchOptions.data) {
            this.nationalities = results.searchOptions.data.nationalities;
            this.locations = results.searchOptions.data.locations;
            this.professions = results.searchOptions.data.professions;
          }

          // Handle permissions
          this.canViewProfiles.set(!!results.permissions);

          // Handle workers
          this.handleWorkersResponse(results.workers);
          this.isLoading.set(false);
        },
        error: (error) => {
          //console.error('Error loading data:', error);
          this.error.set('Failed to load data. Please try again.');
          this.isLoading.set(false);
        },
      });
  }

  /**
   * Build search parameters from form and current state
   */
  private buildSearchParams(): WorkerSearchParams {
    const formValue = this.searchForm.value;
    const params: WorkerSearchParams = {
      page: this.currentPage(),
      per_page: this.pageSize(),
      sort_by: 'updated_at',
      sort_direction: 'desc',
    };

    if (this.generalSearch()) {
      params.search = this.generalSearch();
    }
    if (this.booleanSearch()) {
      params.boolean_search = true;
    }
    if (formValue.skills?.trim()) {
      params.skills = formValue.skills.trim();
    }
    if (formValue.nationality?.trim()) {
      params.nationality = formValue.nationality.trim();
    }
    if (formValue.location?.trim()) {
      params.location = formValue.location.trim();
    }
    if (formValue.profession?.trim()) {
      params.profession = formValue.profession.trim();
    }
    if (formValue.worker_type?.trim()) {
      params.worker_type = formValue.worker_type.trim();
    }
    if (formValue.min_experience !== null && formValue.min_experience !== '') {
      params.min_experience = formValue.min_experience;
    }
    if (formValue.max_experience !== null && formValue.max_experience !== '') {
      params.max_experience = formValue.max_experience;
    }
    if (formValue.education?.trim()) {
      params.education = formValue.education.trim();
    }
    if (formValue.category) {
      params.category = formValue.category;
    }

    return params;
  }

  /**
   * Handle workers API response.
   * When there are no matches (e.g. boolean search returns empty), show "No Workers Found" instead of an error.
   */
  private handleWorkersResponse(response: any): void {
    const data = response?.data;
    if (Array.isArray(data)) {
      this.workers.set(data);
      this.error.set(null);

      if (response.pagination) {
        this.paginationInfo.set(response.pagination);
        this.totalWorkers.set(response.pagination.total);
        this.totalRecords.set(response.pagination.total);
      } else {
        this.totalWorkers.set(data.length);
        this.totalRecords.set(data.length);
      }
    } else {
      // Success response but no data array (e.g. no matches for boolean search) -> show "No Workers Found"
      this.workers.set([]);
      this.error.set(null);
      this.totalWorkers.set(0);
      this.totalRecords.set(0);
      this.paginationInfo.set({
        current_page: this.currentPage(),
        per_page: this.pageSize(),
        total: 0,
        last_page: 0,
        from: 0,
        to: 0,
      });
    }
  }

  ngAfterViewInit(): void {
    // Fix dropdown icon positioning after view initialization
    this.fixDropdownIconPositions();
  }

  private fixDropdownIconPositions(): void {
    // Use MutationObserver to watch for dropdown panel creation
    const observer = new MutationObserver((mutations) => {
      mutations.forEach((mutation) => {
        if (mutation.type === 'childList') {
          mutation.addedNodes.forEach((node) => {
            if (node.nodeType === Node.ELEMENT_NODE) {
              const element = node as Element;

              // Check if it's a dropdown panel
              if (element.classList.contains('p-dropdown-panel')) {
                this.positionFilterIcons(element);
              }

              // Also check for nested dropdown panels
              const dropdownPanels = element.querySelectorAll('.p-dropdown-panel');
              dropdownPanels.forEach((panel) => this.positionFilterIcons(panel));
            }
          });
        }
      });
    });

    // Start observing
    observer.observe(document.body, {
      childList: true,
      subtree: true,
    });
  }

  private positionFilterIcons(panel: Element): void {
    // Find all filter containers in the panel
    const filterContainers = panel.querySelectorAll('.p-dropdown-filter-container');

    filterContainers.forEach((container) => {
      // Find the filter input
      const filterInput = container.querySelector('.p-dropdown-filter') as HTMLInputElement;
      if (filterInput) {
        // Set proper padding for the icon
        filterInput.style.paddingRight = '40px';

        // Find existing icons and position them
        const icons = container.querySelectorAll(
          'i[class*="pi-"], .p-input-icon, .p-dropdown-filter-icon',
        );
        icons.forEach((icon) => {
          const iconElement = icon as HTMLElement;
          iconElement.style.position = 'absolute';
          iconElement.style.right = '24px';
          iconElement.style.top = '50%';
          iconElement.style.transform = 'translateY(-50%)';
          iconElement.style.color = '#6B7280';
          iconElement.style.fontSize = '14px';
          iconElement.style.zIndex = '999';
          iconElement.style.opacity = '0.7';
          iconElement.style.pointerEvents = 'none';
          iconElement.style.transition = 'all 0.2s ease';
        });

        // Add focus event listener to change icon color
        filterInput.addEventListener('focus', () => {
          icons.forEach((icon) => {
            const iconElement = icon as HTMLElement;
            iconElement.style.color = '#C7A76E';
            iconElement.style.opacity = '1';
          });
        });

        filterInput.addEventListener('blur', () => {
          icons.forEach((icon) => {
            const iconElement = icon as HTMLElement;
            iconElement.style.color = '#6B7280';
            iconElement.style.opacity = '0.7';
          });
        });
      }
    });
  }

  loadWorkers(params?: WorkerSearchParams): void {
    this.isLoading.set(true);
    this.error.set(null);

    // Build search params, merging with provided params
    const searchParams: WorkerSearchParams = {
      ...this.buildSearchParams(),
      ...params,
    };

    this.workerProfileService
      .getWorkerProfiles(searchParams)
      .pipe(takeUntil(this.destroy$))
      .subscribe({
        next: (response: any) => {
          this.handleWorkersResponse(response);
          this.isLoading.set(false);
        },
        error: (error) => {
          const isServerUnavailable =
            error?.status === 502 ||
            error?.status === 503 ||
            error?.status === 504 ||
            (typeof error?.message === 'string' &&
              error.message.toLowerCase().includes('unavailable'));

          if (isServerUnavailable) {
            this.workers.set([]);
            this.error.set(null);
            this.totalWorkers.set(0);
            this.totalRecords.set(0);
            this.paginationInfo.set({
              current_page: this.currentPage(),
              per_page: this.pageSize(),
              total: 0,
              last_page: 0,
              from: 0,
              to: 0,
            });
          } else if (error.status === 401) {
            this.error.set('Authentication required. Please log in again.');
          } else if (error.status === 403) {
            this.error.set('Access denied. You need company permissions to view worker profiles.');
          } else if (error.status === 404) {
            this.error.set('Worker profiles endpoint not found. Please contact support.');
          } else {
            this.error.set(`Error loading worker profiles: ${error.message || 'Unknown error'}`);
          }
          this.isLoading.set(false);
        },
      });
  }

  onSearch(): void {
    // Reset to first page when searching
    this.currentPage.set(1);
    this.updateActiveFilters();

    // Use debounced search for better performance
    this.searchSubject$.next();

    // Update URL with search params
    const urlParams = { ...this.searchForm.value };
    if (this.generalSearch()) {
      urlParams['search'] = this.generalSearch();
    }
    if (this.booleanSearch()) {
      urlParams['boolean_search'] = true;
    }
    this.router.navigate([], {
      relativeTo: this.route,
      queryParams: urlParams,
      queryParamsHandling: 'merge',
    });
  }

  /**
   * Perform the actual search (called after debounce)
   */
  private performSearch(): void {
    this.loadWorkers();
  }

  onClearFilters(): void {
    this.searchForm.reset({
      skills: '',
      nationality: '',
      location: '',
      profession: '',
      worker_type: '',
      min_experience: null,
      max_experience: null,
      education: '',
      category: '',
    });
    this.generalSearch.set('');
    this.booleanSearch.set(false);
    this.activeFilters.set([]);
    this.currentPage.set(1);
    this.loadWorkers();

    // Clear URL params
    this.router.navigate([], {
      relativeTo: this.route,
      queryParams: {},
    });
  }

  toggleFilters(): void {
    this.showFilters.set(!this.showFilters());
  }

  getCategoryLabel(value: string | { label: string; value: string } | null): string {
    if (value == null) return '';
    // PrimeNG selectedItem may pass the full option object or the optionValue
    const valueKey =
      typeof value === 'object' && value !== null && 'value' in value
        ? (value as { label: string; value: string }).value
        : String(value);
    const category = this.jobCategories().find((cat) => cat.value === valueKey);
    if (category) return category.label;
    if (typeof value === 'object' && value !== null && 'label' in value)
      return (value as { label: string; value: string }).label;
    return valueKey;
  }

  onPageChange(event: PaginatorState): void {
    this.currentPage.set((event.page || 0) + 1); // PrimeNG paginator is 0-based
    this.pageSize.set(event.rows || 12);
    this.perPage.set(event.rows || 12);
    this.loadWorkers();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  getWorkerDisplayName(worker: WorkerProfile): string {
    if (worker.full_name) {
      return worker.full_name;
    }
    return `${worker.first_name || ''} ${worker.last_name || ''}`.trim() || 'Unknown';
  }

  getWorkerLocation(worker: WorkerProfile): string {
    return worker.country_of_residence || 'Location not specified';
  }

  getWorkerExperience(worker: WorkerProfile): number {
    return worker.experience || 0;
  }

  getWorkerLanguages(worker: WorkerProfile): string {
    // Handle languages as object with proficiency levels - extract only language names
    if (worker.languages && typeof worker.languages === 'object') {
      const languageEntries = Object.entries(worker.languages);
      if (languageEntries.length > 0) {
        return languageEntries
          .map(([language, proficiency]) => this.getLanguageDisplayName(language)) // Convert to display name
          .join(', ');
      }
    }

    // Handle languages as array (fallback)
    if (worker.languages && Array.isArray(worker.languages) && worker.languages.length > 0) {
      return worker.languages.map((lang) => this.getLanguageDisplayName(lang)).join(', ');
    }

    // Also check personal_information.languages
    if (worker.personal_information?.languages) {
      if (
        typeof worker.personal_information.languages === 'object' &&
        !Array.isArray(worker.personal_information.languages)
      ) {
        const languageEntries = Object.entries(worker.personal_information.languages);
        if (languageEntries.length > 0) {
          return languageEntries
            .map(([language, proficiency]) => this.getLanguageDisplayName(language)) // Convert to display name
            .join(', ');
        }
      } else if (
        Array.isArray(worker.personal_information.languages) &&
        worker.personal_information.languages.length > 0
      ) {
        return worker.personal_information.languages
          .map((lang) => this.getLanguageDisplayName(lang))
          .join(', ');
      }
    }

    return '';
  }

  /**
   * Convert language enum value or index to human-readable display name
   */
  private getLanguageDisplayName(language: string | number): string {
    // Language mapping based on the Language enum from the backend
    const languageMap: { [key: string]: string } = {
      // Enum values
      english: 'English',
      arabic: 'Arabic',
      french: 'French',
      german: 'German',
      spanish: 'Spanish',
      italian: 'Italian',
      portuguese: 'Portuguese',
      russian: 'Russian',
      chinese: 'Chinese (Mandarin)',
      japanese: 'Japanese',
      korean: 'Korean',
      hindi: 'Hindi',
      urdu: 'Urdu',
      bengali: 'Bengali',
      punjabi: 'Punjabi',
      tamil: 'Tamil',
      turkish: 'Turkish',
      dutch: 'Dutch',
      swedish: 'Swedish',
      norwegian: 'Norwegian',
      danish: 'Danish',
      finnish: 'Finnish',
      polish: 'Polish',
      czech: 'Czech',
      greek: 'Greek',
      hebrew: 'Hebrew',
      thai: 'Thai',
      vietnamese: 'Vietnamese',
      indonesian: 'Indonesian',
      malay: 'Malay',
      tagalog: 'Tagalog',
      swahili: 'Swahili',
      afrikaans: 'Afrikaans',

      // Numeric indices (0-based)
      '0': 'English',
      '1': 'Arabic',
      '2': 'French',
      '3': 'German',
      '4': 'Spanish',
      '5': 'Italian',
      '6': 'Portuguese',
      '7': 'Russian',
      '8': 'Chinese (Mandarin)',
      '9': 'Japanese',
      '10': 'Korean',
      '11': 'Hindi',
      '12': 'Urdu',
      '13': 'Bengali',
      '14': 'Punjabi',
      '15': 'Tamil',
      '16': 'Turkish',
      '17': 'Dutch',
      '18': 'Swedish',
      '19': 'Norwegian',
      '20': 'Danish',
      '21': 'Finnish',
      '22': 'Polish',
      '23': 'Czech',
      '24': 'Greek',
      '25': 'Hebrew',
      '26': 'Thai',
      '27': 'Vietnamese',
      '28': 'Indonesian',
      '29': 'Malay',
      '30': 'Tagalog',
      '31': 'Swahili',
      '32': 'Afrikaans',
    };

    const languageKey = String(language);
    return languageMap[languageKey] || languageKey;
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
    // Return a data URI for a simple default avatar
    return this.createDefaultAvatar(worker);
  }

  private createDefaultAvatar(worker: WorkerProfile): string {
    const name = this.getWorkerDisplayName(worker);
    const initials = this.getInitials(name);

    // Create a simple SVG data URI
    const svg = `
      <svg width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient id="grad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" style="stop-color:#C7A76E;stop-opacity:1" />
            <stop offset="100%" style="stop-color:#B8965A;stop-opacity:1" />
          </linearGradient>
        </defs>
        <circle cx="50" cy="50" r="50" fill="url(#grad)"/>
        <text x="50" y="50" text-anchor="middle" dy="0.35em" fill="white" font-family="Arial, sans-serif" font-size="32" font-weight="bold">${initials}</text>
      </svg>
    `;

    return 'data:image/svg+xml;base64,' + btoa(svg);
  }

  getExperienceLevel(experience: number): string {
    if (experience === 0) return 'Entry Level';
    if (experience < 2) return 'Junior';
    if (experience < 5) return 'Mid-Level';
    if (experience < 10) return 'Senior';
    return 'Expert';
  }

  getExperienceLevelColor(
    experience: number,
  ): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
    if (experience === 0) return 'info';
    if (experience < 2) return 'success';
    if (experience < 5) return 'warning';
    if (experience < 10) return 'danger';
    return 'secondary';
  }

  getWorkerJobTitle(worker: WorkerProfile): string {
    // Try to get job title from various possible fields
    if (worker.profession) {
      // Format profession value: replace underscores with spaces and capitalize
      // This shows the profession in a readable format without translation
      return this.formatProfessionValue(worker.profession);
    }
    if (worker.work_experiences && worker.work_experiences.length > 0) {
      return worker.work_experiences[0].job_title;
    }
    if (worker.work_experience && worker.work_experience.length > 0) {
      return worker.work_experience[0].job_title;
    }
    if (worker.skills && worker.skills.length > 0) {
      return worker.skills[0]; // Use first skill as job title fallback
    }
    return 'Professional Worker';
  }

  /**
   * Format profession value to be readable (replace underscores with spaces, capitalize)
   * but keep it the same in both Arabic and English (no translation)
   */
  formatProfessionValue(profession: string): string {
    if (!profession) return '';

    // Replace underscores with spaces and capitalize each word
    return profession
      .split('_')
      .map((word) => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
      .join(' ');
  }

  isFeaturedWorker(worker: WorkerProfile): boolean {
    // Mark some workers as featured (you can implement your own logic)
    // For now, let's mark workers with high experience or specific skills as featured
    return !!(worker.experience && worker.experience >= 5);
  }

  contactViaWhatsApp(worker: WorkerProfile, event: Event): void {
    event.stopPropagation();

    const workerId = worker.user_id || worker.id;
    if (!workerId) {
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('toasts.error'),
        detail: this.translateService.instant('toasts.worker_id_not_found'),
        life: 5000,
      });
      return;
    }

    // Check permission to contact this worker
    this.subscriptionPermissionService.canContactWorker(workerId).subscribe({
      next: (canContact) => {
        if (!canContact) {
          this.messageService.add({
            severity: 'warn',
            summary: this.translateService.instant('toasts.subscription_required'),
            detail: this.translateService.instant('toasts.subscription_required_detail'),
            life: 5000,
          });
          return;
        }

        // Permission granted, proceed with WhatsApp contact
        this.openWhatsAppContact(worker, event);
      },
      error: () => {
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('toasts.error'),
          detail: this.translateService.instant('toasts.failed_check_permissions'),
          life: 5000,
        });
      },
    });
  }

  private openWhatsAppContact(worker: WorkerProfile, event: Event): void {
    // Get worker's phone number with country code
    const countryCode = worker.phone_country_code || '';
    const phoneNumber = worker.phone_number || '';

    // Combine country code and phone number for WhatsApp
    let fullNumber = '';
    if (countryCode && phoneNumber) {
      // Remove any existing + from country code
      const cleanCountryCode = countryCode.replace(/^\+/, '');
      fullNumber = `+${cleanCountryCode}${phoneNumber}`;
    } else if (phoneNumber) {
      fullNumber = phoneNumber;
    } else {
      // Show error if no phone number
      this.showContactError(
        "Sorry, this worker's phone number is not available for WhatsApp contact.",
      );
      return;
    }

    // Remove all non-digit characters except + for WhatsApp URL
    const cleanNumber = fullNumber.replace(/[^\d+]/g, '');

    // Validate phone number
    if (!cleanNumber || cleanNumber.length < 10) {
      this.showContactError(
        "Sorry, this worker's phone number is not available for WhatsApp contact.",
      );
      return;
    }

    // Show confirmation dialog
    this.showContactConfirmation(worker, cleanNumber, event);
  }

  private showContactConfirmation(
    worker: WorkerProfile,
    cleanPhoneNumber: string,
    event: Event,
  ): void {
    // Create confirmation dialog
    const dialog = document.createElement('div');
    dialog.className = 'whatsapp-confirmation-dialog';
    dialog.innerHTML = `
      <div class="dialog-content">
        <div class="dialog-header">
          <i class="pi pi-whatsapp"></i>
          <h3>Contact via WhatsApp</h3>
        </div>
        <div class="dialog-body">
          <p>Would you like to contact <strong>${this.getWorkerDisplayName(worker)}</strong> via WhatsApp?</p>
          <p class="phone-number">Phone: ${this.formatPhoneNumber(worker)}</p>
        </div>
        <div class="dialog-actions">
          <button class="btn-cancel">Cancel</button>
          <button class="btn-confirm">Yes, Contact Now</button>
        </div>
      </div>
    `;

    // Add to page first to ensure styles are applied
    document.body.appendChild(dialog);

    // Position dialog in center of screen for better visibility
    dialog.style.position = 'fixed';
    dialog.style.top = '50%';
    dialog.style.left = '50%';
    dialog.style.transform = 'translate(-50%, -50%)';
    dialog.style.zIndex = '9999';
    dialog.style.width = '100vw';
    dialog.style.height = '100vh';
    dialog.style.background = 'rgba(0, 0, 0, 0.5)';
    dialog.style.display = 'flex';
    dialog.style.alignItems = 'center';
    dialog.style.justifyContent = 'center';

    // Add inline styles to ensure basic styling
    const dialogContent = dialog.querySelector('.dialog-content') as HTMLElement;
    if (dialogContent) {
      dialogContent.style.background = 'white';
      dialogContent.style.borderRadius = '20px';
      dialogContent.style.boxShadow = '0 25px 50px rgba(0, 0, 0, 0.2)';
      dialogContent.style.maxWidth = '400px';
      dialogContent.style.width = '90%';
      dialogContent.style.overflow = 'hidden';
    }

    const dialogHeader = dialog.querySelector('.dialog-header') as HTMLElement;
    if (dialogHeader) {
      dialogHeader.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
      dialogHeader.style.color = 'white';
      dialogHeader.style.padding = '1.5rem';
      dialogHeader.style.display = 'flex';
      dialogHeader.style.alignItems = 'center';
      dialogHeader.style.gap = '0.75rem';
    }

    const dialogBody = dialog.querySelector('.dialog-body') as HTMLElement;
    if (dialogBody) {
      dialogBody.style.padding = '1.5rem';
    }

    const phoneNumberElement = dialog.querySelector('.phone-number') as HTMLElement;
    if (phoneNumberElement) {
      phoneNumberElement.style.background = 'rgba(16, 185, 129, 0.1)';
      phoneNumberElement.style.padding = '0.75rem';
      phoneNumberElement.style.borderRadius = '12px';
      phoneNumberElement.style.fontFamily = 'Courier New, monospace';
      phoneNumberElement.style.fontWeight = '600';
      phoneNumberElement.style.color = '#059669';
      phoneNumberElement.style.border = '1px solid rgba(16, 185, 129, 0.2)';
    }

    const dialogActions = dialog.querySelector('.dialog-actions') as HTMLElement;
    if (dialogActions) {
      dialogActions.style.padding = '1rem 1.5rem 1.5rem';
      dialogActions.style.display = 'flex';
      dialogActions.style.gap = '0.75rem';
      dialogActions.style.justifyContent = 'flex-end';
    }

    const cancelBtn = dialog.querySelector('.btn-cancel') as HTMLElement;
    if (cancelBtn) {
      cancelBtn.style.padding = '0.75rem 1.5rem';
      cancelBtn.style.borderRadius = '12px';
      cancelBtn.style.border = '1px solid rgba(199, 167, 110, 0.2)';
      cancelBtn.style.background = 'rgba(199, 167, 110, 0.1)';
      cancelBtn.style.color = '#4A4A4A';
      cancelBtn.style.fontWeight = '600';
      cancelBtn.style.cursor = 'pointer';
      cancelBtn.style.transition = 'all 0.3s ease';

      // Add hover effect
      cancelBtn.addEventListener('mouseenter', () => {
        cancelBtn.style.background = 'rgba(199, 167, 110, 0.2)';
      });
      cancelBtn.addEventListener('mouseleave', () => {
        cancelBtn.style.background = 'rgba(199, 167, 110, 0.1)';
      });
    }

    const confirmBtn = dialog.querySelector('.btn-confirm') as HTMLElement;
    if (confirmBtn) {
      confirmBtn.style.padding = '0.75rem 1.5rem';
      confirmBtn.style.borderRadius = '12px';
      confirmBtn.style.border = 'none';
      confirmBtn.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
      confirmBtn.style.color = 'white';
      confirmBtn.style.fontWeight = '600';
      confirmBtn.style.cursor = 'pointer';
      confirmBtn.style.boxShadow = '0 8px 25px rgba(16, 185, 129, 0.3)';
      confirmBtn.style.transition = 'all 0.3s ease';

      // Add hover effect
      confirmBtn.addEventListener('mouseenter', () => {
        confirmBtn.style.transform = 'translateY(-2px)';
        confirmBtn.style.boxShadow = '0 12px 35px rgba(16, 185, 129, 0.4)';
      });
      confirmBtn.addEventListener('mouseleave', () => {
        confirmBtn.style.transform = 'translateY(0)';
        confirmBtn.style.boxShadow = '0 8px 25px rgba(16, 185, 129, 0.3)';
      });
    }

    // Handle button clicks
    const cancelBtnElement = dialog.querySelector('.btn-cancel');
    const confirmBtnElement = dialog.querySelector('.btn-confirm');

    const removeDialog = () => {
      document.body.removeChild(dialog);
    };

    cancelBtnElement?.addEventListener('click', removeDialog);
    confirmBtnElement?.addEventListener('click', () => {
      removeDialog();
      this.proceedWithWhatsApp(worker, cleanPhoneNumber);
    });

    // Close on outside click
    dialog.addEventListener('click', (e) => {
      if (e.target === dialog) {
        removeDialog();
      }
    });

    // Close on escape key
    const handleEscape = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        removeDialog();
        document.removeEventListener('keydown', handleEscape);
      }
    };
    document.addEventListener('keydown', handleEscape);
  }

  private proceedWithWhatsApp(worker: WorkerProfile, phoneNumber: string): void {
    const message = `Hello ${this.getWorkerDisplayName(worker)}, I'm interested in your services. Could we discuss further?`;

    // Create WhatsApp URL
    const whatsappUrl = `https://wa.me/${phoneNumber.replace(/\D/g, '')}?text=${encodeURIComponent(message)}`;

    // Try to open WhatsApp
    try {
      // Open WhatsApp in a new tab
      const newWindow = window.open(whatsappUrl, '_blank');

      // Check if popup was blocked
      if (!newWindow || newWindow.closed || typeof newWindow.closed == 'undefined') {
        // console.warn('Popup blocked, trying alternative method');
        // Alternative: redirect in same window
        window.location.href = whatsappUrl;
      }
    } catch (error) {
      //console.error('Error opening WhatsApp:', error);
      // Fallback: redirect in same window
      window.location.href = whatsappUrl;
    }
  }

  private showContactError(message: string): void {
    // Create error dialog
    const dialog = document.createElement('div');
    dialog.className = 'whatsapp-error-dialog';
    dialog.innerHTML = `
      <div class="dialog-content">
        <div class="dialog-header error">
          <i class="pi pi-exclamation-triangle"></i>
          <h3>Contact Not Available</h3>
        </div>
        <div class="dialog-body">
          <p>${message}</p>
        </div>
        <div class="dialog-actions">
          <button class="btn-ok">OK</button>
        </div>
      </div>
    `;

    // Position dialog in center
    dialog.style.position = 'fixed';
    dialog.style.top = '50%';
    dialog.style.left = '50%';
    dialog.style.transform = 'translate(-50%, -50%)';
    dialog.style.zIndex = '9999';

    // Add to page
    document.body.appendChild(dialog);

    // Handle button click
    const okBtn = dialog.querySelector('.btn-ok');
    okBtn?.addEventListener('click', () => {
      document.body.removeChild(dialog);
    });

    // Close on outside click
    dialog.addEventListener('click', (e) => {
      if (e.target === dialog) {
        document.body.removeChild(dialog);
      }
    });
  }

  loadMoreWorkers(): void {
    // Load more workers by going to next page
    const nextPage = this.currentPage() + 1;
    this.currentPage.set(nextPage);

    // Get current search parameters
    const formValue = this.searchForm.value;
    const params: WorkerSearchParams = {};

    // Include current search filters
    if (formValue.skills?.trim()) {
      params.skills = formValue.skills.trim();
    }
    if (formValue.nationality?.trim()) {
      params.nationality = formValue.nationality.trim();
    }
    if (formValue.location?.trim()) {
      params.location = formValue.location.trim();
    }
    if (formValue.profession?.trim()) {
      params.profession = formValue.profession.trim();
    }
    if (formValue.worker_type?.trim()) {
      params.worker_type = formValue.worker_type.trim();
    }
    if (formValue.min_experience !== null && formValue.min_experience !== '') {
      params.min_experience = formValue.min_experience;
    }
    if (formValue.max_experience !== null && formValue.max_experience !== '') {
      params.max_experience = formValue.max_experience;
    }
    if (formValue.education?.trim()) {
      params.education = formValue.education.trim();
    }
    if (formValue.category) {
      params.category = formValue.category;
    }

    this.loadWorkers(params);
  }

  goToPage(page: number): void {
    if (page < 1 || page > this.getLastPage() || page === this.getCurrentPage()) {
      return;
    }

    this.currentPage.set(page);

    // Get current search parameters
    const formValue = this.searchForm.value;
    const params: WorkerSearchParams = {};

    // Include current search filters
    if (formValue.skills?.trim()) {
      params.skills = formValue.skills.trim();
    }
    if (formValue.nationality?.trim()) {
      params.nationality = formValue.nationality.trim();
    }
    if (formValue.location?.trim()) {
      params.location = formValue.location.trim();
    }
    if (formValue.profession?.trim()) {
      params.profession = formValue.profession.trim();
    }
    if (formValue.worker_type?.trim()) {
      params.worker_type = formValue.worker_type.trim();
    }
    if (formValue.min_experience !== null && formValue.min_experience !== '') {
      params.min_experience = formValue.min_experience;
    }
    if (formValue.max_experience !== null && formValue.max_experience !== '') {
      params.max_experience = formValue.max_experience;
    }
    if (formValue.education?.trim()) {
      params.education = formValue.education.trim();
    }
    if (formValue.category) {
      params.category = formValue.category;
    }
    if (this.generalSearch()) {
      params.search = this.generalSearch();
    }

    // Load workers for the specified page
    this.loadWorkers(params);
  }

  getPageNumbers(): number[] {
    const current = this.getCurrentPage();
    const last = this.getLastPage();
    const pages: number[] = [];

    // Show up to 5 page numbers
    const start = Math.max(1, current - 2);
    const end = Math.min(last, start + 4);

    for (let i = start; i <= end; i++) {
      pages.push(i);
    }

    return pages;
  }

  // Test method for WhatsApp functionality
  testWhatsApp(): void {
    const testNumber = '1234567890'; // Replace with a real test number
    const message = 'Hello, this is a test message from the worker platform.';
    const whatsappUrl = `https://wa.me/${testNumber}?text=${encodeURIComponent(message)}`;

    window.open(whatsappUrl, '_blank');
  }

  // Navigate to worker profile view
  viewProfile(worker: WorkerProfile): void {
    const workerId = worker.user_id || worker.id;
    if (!workerId) {
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('toasts.error'),
        detail: this.translateService.instant('toasts.worker_id_not_found'),
        life: 5000,
      });
      return;
    }

    // Check permission to view this specific worker profile
    this.subscriptionPermissionService.canViewWorkerProfile(workerId).subscribe({
      next: (canView) => {
        if (!canView) {
          this.messageService.add({
            severity: 'warn',
            summary: this.translateService.instant('toasts.subscription_required'),
            detail: this.translateService.instant('toasts.subscription_required_detail'),
            life: 5000,
          });
          return;
        }

        // Permission granted, navigate to profile
        this.navigateToProfile(worker);
      },
      error: (error) => {
        //console.error('Permission check error:', error);
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('toasts.error'),
          detail: this.translateService.instant('toasts.failed_check_permissions'),
          life: 5000,
        });
      },
    });
  }

  private navigateToProfile(worker: WorkerProfile): void {
    // Use profile ID (worker.id) for navigation, not user_id
    // The backend route expects a profile ID, not a user ID
    const profileId = worker.id;
    if (profileId) {
      const route = this.languageService.getRouteWithLanguage(`/company/allcvs/view/${profileId}`);
      this.router.navigate([route]);
    } else {
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('common.error'),
        detail: this.translateService.instant('common.error'),
        life: 5000,
      });
    }
  }

  // Test method to force toast notification (for debugging)
  testToastNotification(): void {
    this.messageService.add({
      severity: 'warn',
      summary: 'Test Toast',
      detail: 'This is a test toast notification',
      life: 5000,
    });
  }

  // Test method for API connection
  testApiConnection(): void {
    // Test with a simple fetch
    fetch(`${environment.apiUrl}/worker-profiles`)
      .then((response) => {
        return response.json();
      })
      .then((data) => {})
      .catch((error) => {
        // console.error('Fetch error:', error);
        // console.error('API connection failed!');
      });
  }

  onImageError(event: any): void {
    // Create a default avatar using initials
    const img = event.target;
    const workerName = img.alt || 'Worker';
    const initials = this.getInitials(workerName);

    // Create a data URI for a simple avatar with initials
    const canvas = document.createElement('canvas');
    canvas.width = 100;
    canvas.height = 100;
    const ctx = canvas.getContext('2d');

    if (ctx) {
      // Background gradient
      const gradient = ctx.createLinearGradient(0, 0, 100, 100);
      gradient.addColorStop(0, '#C7A76E');
      gradient.addColorStop(1, '#B8965A');

      ctx.fillStyle = gradient;
      ctx.fillRect(0, 0, 100, 100);

      // Add initials
      ctx.fillStyle = 'white';
      ctx.font = 'bold 32px Arial, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(initials, 50, 50);

      // Set the canvas as the image source
      img.src = canvas.toDataURL();
    }
  }

  private getInitials(name: string): string {
    const words = name.trim().split(' ');
    if (words.length >= 2) {
      return (words[0][0] + words[1][0]).toUpperCase();
    } else if (words.length === 1) {
      return words[0].substring(0, 2).toUpperCase();
    }
    return 'W';
  }

  // Helper methods for pagination template
  getCurrentPage(): number {
    return this.paginationInfo()?.current_page || 1;
  }

  getLastPage(): number {
    return this.paginationInfo()?.last_page || 1;
  }

  hasMorePages(): boolean {
    const pagination = this.paginationInfo();
    if (!pagination) return true; // If no pagination info, assume there might be more
    return pagination.current_page < pagination.last_page;
  }

  isLastPage(): boolean {
    const pagination = this.paginationInfo();
    if (!pagination) return false;
    return pagination.current_page >= pagination.last_page;
  }

  formatPhoneNumber(worker: WorkerProfile): string {
    if (!worker.phone_number) return '';

    // Get country code and phone number
    const countryCode = worker.phone_country_code || '';
    const phoneNumber = worker.phone_number || '';

    // Combine country code and phone number
    let fullNumber = '';
    if (countryCode) {
      // Remove any existing + from country code
      const cleanCountryCode = countryCode.replace(/^\+/, '');
      fullNumber = `+${cleanCountryCode}${phoneNumber}`;
    } else {
      fullNumber = phoneNumber;
    }

    // Remove all non-digit characters except +
    const cleaned = fullNumber.replace(/[^\d+]/g, '');

    // Format based on length (keeping + for international numbers)
    if (cleaned.startsWith('+') && cleaned.length >= 11) {
      // International format: +XX XXX XXX XXXX
      const withoutPlus = cleaned.substring(1);
      if (withoutPlus.length >= 10) {
        return `+${withoutPlus.substring(0, 2)} ${withoutPlus.substring(2, 5)} ${withoutPlus.substring(5, 8)} ${withoutPlus.substring(8, 12)}`;
      }
    } else if (cleaned.length >= 10) {
      // Local format: XXX-XXX-XXXX
      return cleaned.replace(/(\d{3})(\d{3})(\d{4})/, '$1-$2-$3');
    }

    return fullNumber; // Return combined number if can't format
  }

  // Quick filter methods
  selectLocation(location: string): void {
    this.searchForm.patchValue({ location });
    this.onSearch();
  }

  selectProfession(profession: string): void {
    this.searchForm.patchValue({ profession });
    this.onSearch();
  }

  // Update active filters
  updateActiveFilters(): void {
    const formValue = this.searchForm.value;
    const filters: { key: string; label: string; value: any }[] = [];

    if (formValue.skills) {
      filters.push({
        key: 'skills',
        label: this.translateService.instant('company_workers.filter_label_skills'),
        value: formValue.skills,
      });
    }

    if (formValue.location) {
      filters.push({
        key: 'location',
        label: this.translateService.instant('company_workers.filter_label_location'),
        value: formValue.location,
      });
    }

    if (formValue.nationality) {
      filters.push({
        key: 'nationality',
        label: this.translateService.instant('company_workers.filter_label_nationality'),
        value: formValue.nationality,
      });
    }

    if (formValue.profession) {
      filters.push({
        key: 'profession',
        label: this.translateService.instant('company_workers.filter_label_profession'),
        value: formValue.profession,
      });
    }

    if (formValue.worker_type) {
      filters.push({
        key: 'worker_type',
        label: this.translateService.instant('company_workers.filter_label_worker_type'),
        value: formValue.worker_type,
      });
    }

    if (formValue.min_experience || formValue.max_experience) {
      const minExp = formValue.min_experience || 0;
      const maxExp = formValue.max_experience || '∞';
      filters.push({
        key: 'experience',
        label: this.translateService.instant('company_workers.filter_label_experience'),
        value: `${minExp}-${maxExp} ${this.translateService.instant('company_workers.worker_years')}`,
      });
    }

    if (formValue.education) {
      filters.push({
        key: 'education',
        label: this.translateService.instant('company_workers.filter_label_education'),
        value: formValue.education,
      });
    }

    this.activeFilters.set(filters);
  }

  // Remove individual filter
  removeFilter(filterKey: string): void {
    this.searchForm.patchValue({ [filterKey]: '' });
    this.onSearch();
  }

  // Check if there are active filters
  hasActiveFilters(): boolean {
    const formValue = this.searchForm.value;
    return !!(
      formValue.skills ||
      formValue.location ||
      formValue.nationality ||
      formValue.profession ||
      formValue.worker_type ||
      formValue.min_experience ||
      formValue.max_experience ||
      formValue.education ||
      formValue.category
    );
  }
}
