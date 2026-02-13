import {
  Component,
  OnInit,
  inject,
  signal,
  AfterViewInit,
  ElementRef,
  ViewChild,
  computed,
} from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup } from '@angular/forms';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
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
import { HeaderComponent } from '../../../../shared/components/header/header.component';
import { FooterComponent } from '../../../../shared/components/footer/footer.component';

// Services
import { WorkerProfileService } from '../../../../core/services/worker-profile.service';
import { ThemeService } from '../../../../core/services/theme.service';
import { SubscriptionPermissionService } from '../../../../core/services/subscription-permission.service';
import { EnumService, EnumOption } from '../../../../core/services/enum.service';
import { LanguageService } from '../../../../core/services/language.service';

// Models
import { WorkerProfile, ApiResponse, getNationalityLabel } from '../../../../core/models';

interface WorkerSearchParams {
  search?: string;
  boolean_search?: boolean;
  skills?: string;
  nationality?: string;
  location?: string;
  profession?: string;
  worker_type?: string;
  exclude_work_types?: string[];
  exclude_categories?: string[];
  exclude_profession_types?: string[];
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
  selector: 'app-professional-workers',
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
  templateUrl: './professional-workers.component.html',
  styleUrl: './professional-workers.component.scss',
})
export class ProfessionalWorkersComponent implements OnInit, AfterViewInit {
  private workerProfileService = inject(WorkerProfileService);
  public themeService = inject(ThemeService);
  private subscriptionPermissionService = inject(SubscriptionPermissionService);
  private messageService = inject(MessageService);
  private enumService = inject(EnumService);
  private fb = inject(FormBuilder);
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private translateService = inject(TranslateService);
  public languageService = inject(LanguageService);

  @ViewChild('filterCard', { static: false }) filterCard!: ElementRef;

  // Signals
  workers = signal<WorkerProfile[]>([]);
  isLoading = signal<boolean>(false);
  error = signal<string | null>(null);
  totalWorkers = signal<number>(0);
  canViewProfiles = signal<boolean>(true);

  // Pagination
  currentPage = signal<number>(1);
  pageSize = signal<number>(12);
  perPage = signal<number>(12);
  totalRecords = signal<number>(0);
  paginationInfo = signal<PaginationInfo | null>(null);

  // Form
  searchForm: FormGroup;
  showFilters = signal<boolean>(true);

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

  // Placeholder for search input
  get searchPlaceholder(): string {
    if (this.booleanSearch()) {
      return this.translateService.instant('tawteen.filter_boolean_placeholder');
    }
    return this.translateService.instant('professionals.filter_search_placeholder');
  }

  // Filter options
  educationLevels = [
    { label: 'High School', value: 'High School' },
    { label: 'Associate Degree', value: 'Associate Degree' },
    { label: "Bachelor's Degree", value: "Bachelor's Degree" },
    { label: "Master's Degree", value: "Master's Degree" },
    { label: 'PhD', value: 'PhD' },
    { label: 'Professional Certification', value: 'Professional Certification' },
  ];

  // Search options from API
  nationalities: string[] = [];

  // Helper function for template
  getNationalityLabel = getNationalityLabel;
  locations: string[] = [];
  professions: string[] = [];

  // Unskilled professions from enum
  unskilledProfessions: string[] = [];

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

  // Active filters tracking
  activeFilters = signal<{ key: string; label: string; value: any }[]>([]);

  jobCategories = [
    { label: 'All Categories', value: '' },
    { label: 'Housemaid', value: 'Housemaid' },
    { label: 'Driver', value: 'Driver' },
    { label: 'Security Guard', value: 'Security Guard' },
    { label: 'Nanny', value: 'Nanny' },
    { label: 'Cleaner', value: 'Cleaner' },
    { label: 'Cook', value: 'Cook' },
    { label: 'Gardener', value: 'Gardener' },
    { label: 'Electrician', value: 'Electrician' },
    { label: 'Plumber', value: 'Plumber' },
    { label: 'Other', value: 'Other' },
  ];

  constructor() {
    this.searchForm = this.fb.group({
      skills: [''],
      nationality: [''],
      location: [''],
      profession: [''], // No default profession filter - use backend filtering
      worker_type: [''], // Remove default worker_type filter
      min_experience: [null],
      max_experience: [null],
      education: [''],
      category: [''],
    });
  }

  ngOnInit(): void {
    this.subscriptionPermissionService
      .canViewProfiles()
      .subscribe((can) => this.canViewProfiles.set(!!can));
    this.loadSearchOptions();
    this.loadUnskilledProfessions();

    // Get initial query params and apply filters
    const params = this.route.snapshot.queryParams;
    let hasInitialParams = false;

    if (params['skills']) {
      this.searchForm.patchValue({ skills: params['skills'] });
      hasInitialParams = true;
    }
    if (params['location']) {
      this.searchForm.patchValue({ location: params['location'] });
      hasInitialParams = true;
    }
    if (params['nationality']) {
      this.searchForm.patchValue({ nationality: params['nationality'] });
      hasInitialParams = true;
    }
    if (params['profession']) {
      this.searchForm.patchValue({ profession: params['profession'] });
      hasInitialParams = true;
    }
    if (params['min_experience']) {
      this.searchForm.patchValue({ min_experience: parseInt(params['min_experience']) });
      hasInitialParams = true;
    }
    if (params['max_experience']) {
      this.searchForm.patchValue({ max_experience: parseInt(params['max_experience']) });
      hasInitialParams = true;
    }
    if (params['education']) {
      this.searchForm.patchValue({ education: params['education'] });
      hasInitialParams = true;
    }
    if (params['search']) {
      this.generalSearch.set(params['search']);
      hasInitialParams = true;
    }
    if (params['boolean_search']) {
      this.booleanSearch.set(
        params['boolean_search'] === 'true' || params['boolean_search'] === true,
      );
    }

    // Load professional workers after a short delay to ensure unskilled professions are loaded
    setTimeout(() => {
      this.loadWorkers();
    }, 100);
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

  loadSearchOptions(): void {
    this.workerProfileService.getSearchOptions().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.nationalities = response.data.nationalities;
          this.locations = response.data.locations;
          this.professions = response.data.professions;
        }
      },
      error: (error) => {
        //  console.error('Failed to load search options:', error);
      },
    });
  }

  loadUnskilledProfessions(): void {
    this.enumService.getUnskilledWorkers().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          // Extract profession values from the enum options
          this.unskilledProfessions = response.data.map((option) => option.value);
        }
      },
      error: (error) => {
        // console.error('Failed to load unskilled professions:', error);
        // Fallback to hardcoded list if API fails
        this.unskilledProfessions = [
          'Mining Labourer',
          'Fish Filleter',
          'Wheel And Balancing Mechanic',
          'Plastic Injection Machine Operator',
          'Confectioner Supervisor',
          'Tree And Shrub Crop Grower',
          'Housemaid',
          'Driver',
          'Security Guard',
          'Nanny',
          'Cleaner',
          'Cook',
          'Gardener',
          'Construction Worker',
          'Factory Worker',
          'Warehouse Worker',
          'Janitor',
          'Maintenance Worker',
          'Laborer',
          'Helper',
          'Assistant',
          'Receptionist',
          'Cashier',
          'Sales Assistant',
          'Delivery Driver',
          'Taxi Driver',
          'Bus Driver',
          'Truck Driver',
        ];
      },
    });
  }

  /**
   * Filter workers to show only skilled professionals
   * This method ensures that unskilled professions are excluded
   */
  private filterSkilledProfessionals(workers: WorkerProfile[]): WorkerProfile[] {
    // Define professions that should be considered SKILLED (even if they're in the unskilled enum)
    const skilledProfessions: string[] = [
      // Currently no professions are classified as skilled - all will be excluded
      'government_minister',
      'senior_government_official',
      'undersecretary',
      'assistant_undersecretary',
      'chairman_of_the_board',
      'vice_chairman',
      'chairman',
      'chief_executive',
      'chief_executive_officer',
      'managing_director',
      'director',
      'executive_director',
      'airport_director',
      'finance_director',
      'industrial_affairs_director',
      'air_transport_director',
      'road_transport_director',
      'sea_transport_director',
      'railway_station_director',
      'telecommunication_director',
      'health_affairs_director',
      'veterinarian_hospital_director',
      'electricity_director',
      'institute_director',
      'information_director',
      'hospital_director',
      'education_affairs_director',
      'nursery_director',
      'kindergarten_director',
      'administration_director',
      'cultural_information_director',
      'historic_monuments_director',
      'seaport_director',
      'water_and_sewage_system_director',
      'social_services_director',
      'central_service_director',
      'diplomatic_corp_director',
      'municipal_director',
      'finance_manager',
      'internal_auditing_manager',
      'accounts_manager',
      'human_resource_manager',
      'human_resource_coordinator',
      'customer_service_manager',
      'industrial_relations_manager',
      'policy_and_planning_manager',
      'administration_manager',
      'office_manager',
      'head_of_section',
      'purchasing_manager',
      'contracts_and_service_manager',
      'area_manager',
      'business_service_manager',
      'quality_control_manager',
      'project_manager',
      'security_manager',
      'marketing_manager',
      'sales_manager',
      'commercial_manager',
      'public_relations_manager',
      'promotions_manager',
      'research_and_development_manager',
      'research_studies_manager',
      'development_manager',
      'agricultural_manager',
      'agricultural_supervisor',
      'farm_manager',
      'livestock_farm_manager',
      'poultry_farm_manager',
      'aquaculture_production_manager',
      'pisciculturist',
      'production_manager',
      'manufacturing_manager',
      'operations_manager',
      'follow_up_manager',
      'plant_manager',
      'factory_manager',
      'oil_and_gas_production_manager',
      'construction_manager',
      'contracts_manager',
      'contracts_officer',
      'supply_and_distribution_manager',
      'warehouse_manager',
      'transportation_manager',
      'transportation_supervisor',
      'supply_chain_manager',
      'computer_systems_manager',
      'it_manager',
      'ict_service_manager',
      'child_care_services_manager',
      'health_services_manager',
      'clinic_manager',
      'aged_care_services_manager',
      'social_welfare_manager',
      'school_principal',
      'university_president',
      'university_vice_president',
      'college_dean',
      'training_manager',
      'school_deputy_principal',
      'chief_of_teachers',
      'school_department_head',
      'secondary_education_supervisor',
      'primary_education_supervisor',
      'kindergarten_education_supervisor',
      'banking_operations_manager',
      'banking_consultant',
      'credit_manager',
      'credit_supervisor',
      'insurance_manager',
      'claims_department_manager',
      'car_insurance_manager',
      'health_insurance_manager',
      'life_insurance_manager',
      'life_claims_manager',
      'investment_manager',
      'chief_fire_officer',
      'hotel_manager',
      'restaurant_manager',
      'food_and_beverage_manager',
      'coffee_shop_manager',
      'catering_manager',
      'catering_supervisor',
      'wholesale_manager',
      'retail_store_manager',
      'general_manager',
      'assistant_general_manager',
      'service_station_manager',
      'club_manager',
      'stadium_official',
      'library_manager',
      'youth_sport_manager',
      'cinema_manager',
      'travel_agency_manager',
      'tourist_information_manager',
      'tourist_supervisor',
      'nuclear_physicist',
      'physicist',
      'sound_physicist',
      'astronomer',
      'meteorologist',
      'weather_forecaster',
      'chemist',
      'organic_chemist',
      'inorganic_chemist',
      'industrial_chemist',
      'water_chemist',
      'nutritional_chemist',
      'chemical_analyst',
      'geologist',
      'petroleum_geologist',
      'mathematician',
      'statistician',
      'biologist',
      'biochemist',
      'botanist',
      'zoologist',
      'cytologist',
      'pharmacologist',
      'environmental_protection_officer',
      'industrial_engineer',
      'production_engineer',
      'mechanical_production_engineer',
      'manufacturing_engineer',
      'supply_chain_analyst',
      'civil_engineer',
      'metal_construction_engineer',
      'dam_engineer',
      'highway_engineer',
      'airport_engineer',
      'railways_engineer',
      'irrigation_engineer',
      'factory_planning_engineer',
      'ports_engineer',
      'building_engineer',
      'project_engineer',
      'survey_engineer',
      'consultant_engineer',
      'environment_engineer',
      'mechanical_engineer',
      'mechanical_maintenance_engineer',
      'mechanical_machinery_engineer',
      'mechanical_equipment_engineer',
      'marine_engineer',
      'chemical_engineer',
      'mining_engineer',
      'petroleum_engineer',
      'well_drilling_engineer',
      'material_engineer',
      'construction_material_engineer',
      'development_and_specification_engineer',
      'agriculture_engineer',
      'nuclear_power_engineer',
      'quality_engineer',
      'quality_control_engineer',
      'health_and_safety_engineer',
      'quantity_surveyor',
      'quantities_and_calculation_engineer',
      'electrical_engineer',
      'electrical_monitor_engineer',
      'electrical_medical_engineer',
      'power_distribution_engineer',
      'electrical_precision_engineer',
      'electrical_transmission_engineer',
      'electronic_engineer',
      'computer_engineer',
      'telecommunication_engineer',
      'building_architect',
      'landscape_architect',
      'landscape_designer',
      'fashion_designer',
      'model_maker',
      'urban_planner',
      'traffic_planner',
      'surveyor',
      'land_surveyor',
      'highway_and_road_surveyor',
      'accident_surveyor',
      'publication_designer',
      'cinematographer',
      'graphic_and_multimedia_designer',
      'graphic_artist',
      'technical_manager',
      'design_manager',
      'technical_advisor',
      'general_medical_practitioner',
      'anaesthetist',
      'cardiologist',
      'surgeon',
      'dermatologist',
      'gynaecologist',
      'neurologist',
      'pathologist',
      'radiologist',
      'specialist_physician',
      'consulting_physician',
      'paediatrician',
      'pulmonologist',
      'rheumatologist',
      'gastroenterologist',
      'nephrologist',
      'obstetrician',
      'ophthalmologist',
      'otolaryngologist',
      'venereologist',
      'nosologist',
      'orthopaedic',
      'urologist',
      'proctologist',
      'phlebologist',
      'haematologist',
      'endocrinologist',
      'allergist',
      'occupational_physician',
      'tropical_medicine_doctor',
      'plastic_surgeon',
      'nurse',
      'male_nurse',
      'emergency_nurse',
      'clinic_nurse',
      'school_health_nurse',
      'private_nurse',
      'midwife',
      'paramedic',
      'veterinarian',
      'dentist',
      'dental_surgeon',
      'pharmacist',
      'occupational_health_advisor',
      'physiotherapist',
      'physiotherapy_specialist',
      'orthopaedic_physiotherapist',
      'dietician',
      'speech_therapist',
      'optometrist',
      'chiropractor',
      'university_professor',
      'assistant_professor',
      'anthropology_professor',
      'botany_professor',
      'chemical_engineering_professor',
      'chemistry_professor',
      'computer_science_professor',
      'dentistry_professor',
      'economic_sciences_professor',
      'electrical_engineer_professor',
      'electronic_engineer_professor',
      'environmental_engineer_professor',
      'finance_commerce_professor',
      'geology_professor',
      'history_professor',
      'information_systems_professor',
      'languages_professor',
      'mathematics_professor',
      'mechanical_engineer_professor',
      'medical_sciences_professor',
      'music_professor',
      'pathology_professor',
      'physical_education_professor',
      'physics_professor',
      'plastic_arts_professor',
      'political_sciences_professor',
      'psychology_professor',
      'religious_sciences_professor',
      'statistics_professor',
      'geography_professor',
      'architecture_professor',
      'drama_professor',
      'navigation_professor',
      'archaeology_professor',
      'astronomy_professor',
      'civil_engineer_professor',
      'industrial_engineer_professor',
      'law_professor',
      'meteorology_professor',
      'pharmacology_professor',
      'sociology_professor',
      'veterinary_professor',
      'zoology_professor',
      'agriculture_professor',
      'horticulture_professor',
      'science_professor',
      'vocational_teacher',
      'vocational_industry_teacher',
      'vocational_agriculture_teacher',
      'vocational_commerce_teacher',
      'vocational_hotels_teacher',
      'vocational_nursing_teacher',
      'vocational_trainer',
      'air_navigation_trainer',
      'industry_trainer',
      'commerce_trainer',
      'hotelier_trainer',
      'nursing_trainer',
      'secondary_education_teacher',
      'accounting_teacher',
      'arts_teacher',
      'biology_teacher',
      'chemistry_teacher',
      'commerce_teacher',
      'computer_teacher',
      'domestic_science_teacher',
      'drama_teacher',
      'economics_teacher',
      'geography_teacher',
      'geology_teacher',
      'history_teacher',
      'languages_teacher',
      'management_teacher',
      'mathematics_teacher',
      'physical_education_teacher',
      'physics_teacher',
      'projects_and_technology_teacher',
      'psychology_teacher',
      'religious_education_teacher',
      'sociology_teacher',
      'primary_school_teacher',
      'arabic_primary_teacher',
      'arts_primary_teacher',
      'mathematics_primary_teacher',
      'physical_education_primary_teacher',
      'religious_primary_teacher',
      'sciences_primary_teacher',
      'social_primary_teacher',
      'kindergarten_teacher',
      'education_expert',
      'education_methods_specialist',
      'educational_means_specialist',
      'special_education_needs_teacher',
      'arabic_language_teacher',
      'foreign_language_teacher',
      'english_language_teacher',
      'music_instructor',
      'ict_trainer',
      'student_affairs_supervisor',
      'private_teacher',
      'accountant',
      'cost_accountant',
      'financial_controller',
      'financial_auditor',
      'tax_advisor',
      'financial_advisor',
      'financial_officer',
      'investor',
      'financial_analyst',
      'credit_analyst',
      'management_consultant',
      'political_advisor',
      'administrative_officer',
      'personnel_officer',
      'personnel_affairs_supervisor',
      'advertising_representative',
      'commercial_advertising_specialist',
      'publicity_advertising_agent',
      'marketing_specialist',
      'advertising_designer',
      'public_relations_officer',
      'medical_sales_representative',
      'medical_instruments_sales_representative',
      'ict_sales_representative',
      'systems_analyst',
      'information_technology_consultant',
      'software_developer',
      'web_developer',
      'multimedia_developer',
      'computer_programmer',
      'database_designer',
      'system_administrator',
      'computer_network_analyst',
      'ict_security_specialist',
      'lawyer',
      'legal_advisor',
      'legal_director',
      'judge',
      'notary',
      'archivist',
      'museum_curator',
      'librarian',
      'economist',
      'economic_analyst',
      'geographer',
      'sociologist',
      'archaeologist',
      'anthropologist',
      'political_scientist',
      'psychologist',
      'psychoanalyst',
      'social_worker',
      'social_services_specialist',
      'holly_quran_reader',
      'muezzin',
      'iman',
      'priest',
      'literary_writer',
      'poet',
      'journalist',
      'editor_in_chief',
      'press_editor',
      'advertising_editor',
      'critic',
      'art_critic',
      'music_critic',
      'interpreter',
      'linguist',
      'translator',
      'cartoonist',
      'sculptor',
      'artistic_painter',
      'painting_restorer',
      'composer',
      'instrumentalist',
      'musician',
      'singer',
      'choreographer',
      'dancer',
      'television_director',
      'theatre_director',
      'movie_producer',
      'broadcasting_director',
      'actor',
      'media_presenter',
      'sports_commentator',
      'news_presenter',
      'puppet_artist',
      'circus_performer',
      'clown',
      'magician',
      'geology_technician',
      'geology_laboratory_technician',
      'chemical_technician',
      'chemical_laboratory_technician',
      'petroleum_technician',
      'pesticides_technician',
      'painting_industries_technician',
      'physics_technician',
      'physics_laboratory_technician',
      'nuclear_technician',
      'radiation_protection_technician',
      'civil_engineer_technician',
      'road_maintenance_technician',
      'building_control_surveyor',
      'construction_safety_officer',
      'electrical_engineer_technician',
      'transmission_engineer_technician',
      'power_plant_technician',
      'electrical_controller',
      'electronics_engineer_technician',
      'mechanical_engineer_technician',
      'transmission_engineer',
      'mechanical_production_technician',
      'industrial_maintenance_supervisor',
      'mechanical_maintenance_supervisor',
      'machinery_maintenance_supervisor',
      'chemical_engineer_technician',
      'mining_technician',
      'mechanical_draftsperson',
      'electrical_draftsperson',
      'electronic_draftsperson',
      'architecture_draftsperson',
      'building_draftsperson',
      'roads_draftsperson',
      'fire_investigator',
      'quarry_supervisor',
      'manufacturing_supervisor',
      'production_supervisor',
      'construction_supervisor',
      'site_supervisor',
      'building_construction_supervisor',
      'highway_construction_supervisor',
      'sewage_supervisor',
      'turbine_operator',
      'turbine_operation_supervisor',
      'hydraulic_turbine_operator',
      'steam_turbine_operator',
      'gas_turbine_operator',
      'power_production_plant_operator',
      'nuclear_reactor_operator',
      'water_treatment_plant_operator',
      'desulphurisation_unit_operator',
      'water_plant_technician',
      'chemical_processing_plant_controller',
      'petroleum_and_natural_gas_refining_plant_operator',
      'refinery_operator',
      'control_room_operator',
      'metal_furnace_operator',
      'aluminium_furnace_operator',
      'smelting_furnace_operator',
      'metal_production_process_controller',
      'life_science_technician',
      'scientific_laboratory_technician',
      'agricultural_technician',
      'horticulture_technician',
      'irrigation_technician',
      'forestry_technician',
      'ship_engineer',
      'ship_mechanical_engineer',
      'boat_mechanic',
      'ship_captain',
      'cruise_ship_captain',
      'tanker_captain',
      'ferryboat_captain',
      'cargo_ship_captain',
      'pilot_captain',
      'deck_officer',
      'ship_captain_assistant',
      'aircraft_pilot',
      'test_pilot',
      'commercial_pilot',
      'flight_instructor',
      'helicopter_pilot',
      'air_traffic_controller',
      'marine_traffic_controller',
      'air_traffic_safety_electronics_technician',
      'medical_imaging_technician',
      'radiographer',
      'x_ray_technician',
      'medical_laboratory_technician',
      'anaesthesia_technician',
      'science_technician',
      'school_laboratory_technician',
      'operating_theatre_technician',
      'medical_laboratory_assistant',
      'laboratory_technician_assistant',
      'pharmacist_assistant',
      'pharmacist_technician',
      'dental_technician',
      'prosthesis_technician',
      'dental_prosthesis_technician',
      'nurse_assistant',
      'assistant_midwife',
      'complementary_medicine_associate',
      'acupuncture_technician',
      'veterinary_technician',
      'veterinary_nurse',
      'dental_assistant',
      'medical_records_clerk',
      'optician',
      'medical_assistant',
      'healthcare_technician',
      'occupational_health_and_safety_inspector',
      'occupation_health_and_safety_technician',
      'emergency_ambulance_driver',
      'stock_broker',
      'foreign_currency_trader',
      'credit_officer',
      'bank_officer',
      'assistant_accountant',
      'cost_account_clerk',
      'tax_account_clerk',
      'bookkeeper',
      'statistical_assistant',
      'valuer_and_loss_assessor',
      'property_appraiser',
      'insurance_agent',
      'insurance_specialist',
      'reinsurance_specialist',
      'hazard_insurance_specialist',
      'cargo_insurance_agent',
      'vehicle_insurance_agent',
      'factory_insurance_agent',
      'real_estate_insurance_agent',
      'life_insurance_agent',
      'commercial_sales_representative',
      'commercial_agents',
      'marines_tool_salesperson',
      'building_materials_salesperson',
      'air_conditioning_supply_salesperson',
      'industrial_equipment_salesperson',
      'agriculture_salesperson',
      'sanitary_salesperson',
      'food_supplies_salesperson',
      'dairy_products_salesperson',
      'textiles_salesperson',
      'metal_salesperson',
      'plastic_materials_salesperson',
      'electrical_supplies_salesperson',
      'office_equipment_salesperson',
      'wood_supplies_salesperson',
      'gas_salesperson',
      'construction_supplies_salesperson',
      'sales_supervisor',
      'automotive_sales_representative',
      'purchasing_representative',
      'purchasing_supervisor',
      'commodity_broker',
      'commercial_broker',
      'shipping_agent',
      'cargo_agent',
      'cargo_supervisor',
      'customs_clearance_agent',
      'freight_forwarder',
      'exhibition_designer',
      'conference_supervisor',
      'event_planner',
      'employment_agent',
      'real_estate_agent',
      'real_estate_broker',
      'real_estate_property_manager',
      'auctioneer',
      'office_supervisor',
      'data_processing_supervisor',
      'administrative_supervisor',
      'legal_secretary',
      'civil_registrar',
      'executive_secretary',
      'private_representative',
      'medical_secretary',
      'custom_and_border_inspector',
      'government_tax_official',
      'social_security_clerk',
      'government_licensing_official',
      'police_inspector',
      'police_detective',
      'court_clerk',
      'legal_assistant',
      'lawyer_clerk',
      'legal_researcher',
      'disabled_care_specialist',
      'private_coach',
      'sports_referee',
      'sports_trainer',
      'personal_trainer',
      'photographer',
      'decorator',
      'interior_designer',
      'head_chef',
      'sous_chef',
      'henna_applicator',
      'lighting_technician',
      'ict_operations_technician',
      'ict_user_support_technician',
      'computer_network_and_systems_technician',
      'computer_networking_supervisor',
      'web_technician',
      'sound_technician',
      'projectionist',
      'broadcasting_technician',
      'telecommunications_engineering_technician',
      'office_clerk',
      'identity_documents_clerk',
      'documentation_authentication_clerk',
      'real_estate_registration_clerk',
      'administration_clerk',
      'school_attendance_clerk',
      'student_affairs_clerk',
      'public_relations_clerk',
      'secretary',
      'typist',
      'data_entry_clerk',
      'bank_teller',
      'counting_clerk',
      'debt_collector',
      'travel_agent',
      'tourist_agent',
      'reservation_clerk',
      'travel_tickets_clerk',
      'passenger_service_clerk',
      'tourist_information_clerk',
      'airport_check_in_agent',
      'telephone_switchboard_operator',
      'telecommunications_clerk',
      'hotel_receptionist',
      'information_clerk',
      'correspondence_clerk',
      'customer_service_clerk',
      'happiness_consultant',
      'receptionist',
      'survey_and_market_research_interviewer',
      'sample_collector',
      'hospital_admissions_clerk',
      'hotel_concierge',
      'accounting_clerk',
      'auditing_clerk',
      'brokerage_clerk',
      'insurance_claims_clerk',
      'wages_clerk',
      'stock_clerk',
      'goods_receiving_and_delivery_clerk',
      'weighting_clerk',
      'production_clerk',
      'follow_up_clerk',
      'shipping_services_clerk',
      'air_freight_clerk',
      'transport_clerk',
      'library_clerk',
      'mailing_clerk',
      'postman',
      'filing_clerk',
      'archive_clerk',
      'staff_clerk',
      'personal_affairs_clerk',
      'employment_services_clerk',
      'flight_attendant',
      'steward_stewardess',
      'ticket_conductor',
      'tour_guide',
      'museum_guide',
      'religious_guide',
      'visitors_guide',
      'arabic_food_cook',
      'foreign_food_cook',
      'fish_cook',
      'cook',
      'waiter',
      'head_waiter',
      'bartender',
      'hairstylist',
      'hairdresser',
      'barber',
      'beautician',
      'make_up_artist',
      'manicurist',
      'masseur',
      'cleaning_supervisor',
      'housekeeping_supervisor',
      'housekeeper',
      'building_caretaker',
      'personal_companion',
      'corpse_washer',
      'grave_digger',
      'undertaker',
      'horse_trainer',
      'stable_groom',
      'hunting_dogs_trainer',
      'falconist',
      'jockey',
      'tamer',
      'driving_examiner',
      'driving_instructor',
      'stall_and_market_salesperson',
      'gifts_and_curious_sales',
      'grocer',
      'storekeeper',
      'supermarket_supervisor',
      'shop_supervisor',
      'shop_assistant',
      'vegetable_and_fruit_assistant',
      'meat_counter_sales_assistant',
      'chemist_sales_assistant',
      'retail_sales_assistant',
      'perfume_and_cosmetic_sales_assistant',
      'rugs_and_carpets_sales_assistant',
      'paint_and_decorating_sales_assistant',
      'clothes_sales_assistant',
      'footwear_sales_assistant',
      'bags_and_accessories_sales_assistant',
      'furniture_sales_assistant',
      'electrical_products_sales_assistant',
      'household_sales_assistant',
      'jewellery_sales_assistant',
      'toys_sales_assistant',
      'electronic_sales_assistant',
      'books_sales_assistant',
      'sports_equipment_sales_assistant',
      'hardware_sales_assistant',
      'automotive_parts_sales_assistant',
      'building_materials_sales_assistant',
      'garden_sales_assistant',
      'water_salesperson',
      'pet_shop_salesperson',
      'musical_equipment_salesperson',
      'bakery_sales_assistant',
      'pastries_sales_assistant',
      'cashier',
      'cash_desk_clerk',
      'service_station_cashier',
      'fashion_model',
      'sales_demonstrator',
      'commercial_promoter',
      'gas_station_attendant',
      'marina_attendant',
      'aircraft_deport_operator',
      'food_service_counter_attendant',
      'food_service_supervisor',
      'vehicle_rental_agent',
      'babysitter',
      'nanny',
      'nursery_supervisor',
      'assistant_teacher',
      'health_care_assistant',
      'hospital_porter',
      'fire_fighter',
      'fire_fighter_instructor',
      'police_officer',
      'prison_guard',
      'security_guard',
      'doorman',
      'life_guard',
    ];

    // Complete list of ALL unskilled professions from the backend enum
    const allUnskilledProfessions = [
      // Agriculture & Farming
      'field_crop_and_vegetable_grower',
      'tree_and_shrub_crop_grower',
      'palm_farmer',
      'florist',
      'horticulturist',
      'mixed_crop_grower',
      'livestock_and_dairy_farmer',
      'shepherd',
      'poultry_producer',
      'beekeeper',
      'silkworm_farmer',
      'bird_breeder',
      'crop_and_animal_farmer',
      'skilled_forester',
      'aquaculture_worker',
      'inland_fisher',
      'sea_fisher',
      'boatmaster',
      'hunter',

      // Construction & Building
      'house_builder',
      'bricklayer',
      'brick_mason',
      'stonemason',
      'stone_worker',
      'stone_sorter',
      'stone_carver',
      'stone_decorator',
      'marble_stone_cutter',
      'concrete_mason',
      'concrete_structure_mason',
      'joiner',
      'woodworker',
      'decorative_woodworker',
      'furniture_woodworker',
      'wood_carver',
      'kitchen_fitter',
      'carpenter',
      'construction_carpenter',
      'shipwright',
      'carpentry_work_supervisor',
      'woodworker_supervisor',
      'scaffolder',
      'scaffolder_supervisor',
      'asphalt_roofer',
      'ceiling_fixer',
      'carpet_layer',
      'tile_layer',
      'mosaic_fitter',
      'plasterer',
      'insulation_worker',
      'building_insulation_worker',
      'pipe_insulation_worker',
      'electric_insulation_worker',
      'boiler_insulation_worker',
      'glazier',
      'vehicle_glass_installer',
      'gas_fitter',
      'pipe_fitter',
      'gas_turbine_fitter',
      'plumber',
      'sewage_pipelayer',
      'air_conditioning_mechanic',
      'automotive_air_conditioning_mechanic',
      'central_air_cooling_mechanic',
      'refrigeration_mechanic',
      'painter',
      'building_painter',
      'wood_painter',
      'ship_painter',
      'spray_painter',
      'automotive_spray_painter',
      'metal_spray_painter',
      'metal_spray_painter_supervisor',
      'chimney_sweeper',
      'building_exterior_cleaner',

      // Manufacturing & Metal Work
      'moulder_and_coremaker',
      'welder',
      'arc_welder',
      'oxygen_welder',
      'tig_welder',
      'mig_welder',
      'welding_supervisor',
      'welding_inspector',
      'sheet_metal_worker',
      'tinsmith',
      'coppersmith',
      'metal_structure_maker',
      'metal_doors_maker',
      'aluminium_fabricator',
      'aluminium_fitter',
      'aluminium_doors_maker',
      'steel_fixer',
      'metal_structure_installation_worker',
      'rigger',
      'blacksmith',
      'gunsmith',
      'locksmith',
      'die_maker',
      'turner',
      'milling_machine_operator',
      'engine_cylinders_turner',
      'turning_work_supervisor',
      'machine_tool_operator',
      'machine_operator_supervisor',
      'casting_machine_operator',
      'tool_grinder_and_sharpener',
      'grinding_worker',

      // Vehicle Mechanics
      'vehicle_mechanic',
      'heavy_vehicle_mechanic',
      'brakes_mechanic',
      'injection_pump_mechanic',
      'exhaust_system_mechanic',
      'wheel_and_balancing_mechanic',
      'radiator_mechanic',
      'suspension_mechanic',
      'auto_body_repairer',
      'tyre_repairer',
      'vehicle_maintenance_supervisor',
      'airframe_mechanic',
      'aircraft_engine_mechanic',
      'turbine_engine_mechanic',
      'agricultural_mechanic',
      'turbine_mechanic',
      'hydraulic_turbine_mechanic',
      'steam_turbine_mechanic',
      'industrial_maintenance_mechanic',
      'industrial_equipment_mechanic',
      'compressor_mechanic',
      'train_fitter',
      'bicycle_mechanic',
      'precision_instrument_maker',
      'measuring_instruments_mechanic',
      'watchmaker',
      'watch_repairer',
      'musical_instrument_maker',
      'jeweller',
      'goldsmith',
      'potter',
      'glass_maker',
      'glass_blower',
      'glass_carver',
      'glass_polisher',
      'lens_maker',
      'decorative_painter',
      'ceramic_painter',
      'engraver',
      'metal_etcher',
      'ceramic_carver',
      'stamp_carver',
      'weaver',
      'handicraft_knitter',
      'fishing_net_maker',
      'typesetter',
      'plate_printing_maker',
      'printing_press_machine_operator',
      'reprographics_machine_operator',
      'printing_silk_machine_operator',
      'printer',
      'printer_work_supervisor',
      'block_printer',
      'bookbinder',
      'manual_book_embosser',
      'bookbinding_machine_operator',

      // Electrical Work
      'electrician',
      'elevator_electrician',
      'appliance_electrician',
      'industrial_electrician',
      'distribution_electrician',
      'power_plant_electrician',
      'control_panel_electrician',
      'auto_electrician',
      'ship_electrician',
      'aircraft_electrician',
      'electrical_mechanic',
      'electrical_equipment_mechanic',
      'electrical_powerline_installer',
      'electronics_mechanic',
      'electronic_equipment_mechanic',
      'avionics_technician',
      'telecommunication_line_installer',
      'telecommunications_equipment_repairer',
      'telecommunication_technician',

      // Food Processing
      'slaughterer',
      'butcher',
      'fish_filleter',
      'fishmonger',
      'fish_processing_worker',
      'baker',
      'dough_kneader',
      'bread_and_pastry_worker',
      'biscuit_maker',
      'pastry_maker',
      'confectioner',
      'confectioner_supervisor',
      'dairy_products_maker',
      'fruit_and_vegetable_preserver',
      'product_quality_controller',
      'tobacco_products_maker',
      'wood_treater',
      'cane_furniture_maker',
      'wood_turner',

      // Textile & Clothing
      'tailor',
      'curtain_tailor',
      'tent_maker',
      'dressmaker',
      'garment_and_pattern_cutter',
      'embroider',
      'embroidering_machine_operator',
      'seamstress',
      'upholsterer',
      'furniture_upholster',
      'vehicle_upholster',
      'mattress_upholster',
      'tanner',
      'shoemaker',
      'saddler',

      // Specialized Work
      'underwater_diver',
      'blaster',
      'explosive_technician',
      'pesticides_controller',
      'artificial_flower_maker',
      'miner',
      'stone_processing_plant_operator',
      'stone_crushing_machine_operator',
      'drill_operator',
      'drilling_and_boring_machine_operator',
      'water_well_driller',
      'stone_driller',
      'drilling_supervisor',
      'pipeline_pump_operator',
      'concrete_machine_operator',
      'concrete_mixing_operator',
      'concrete_pump_operator',
      'cement_compressor_operator',
      'cement_kiln_operator',
      'stone_polishing_machine_operator',
      'marble_burnish_machine_operator',
      'metal_machine_processing_operator',
      'metal_plates_roller_operator',
      'tin_cutting_machine_operator',
      'torsion_machine_operator',
      'metal_plating_operator',
      'chemical_products_machine_operator',
      'cosmetic_manufacturing_operator',
      'pharmaceutical_machine_operator',
      'photographic_product_machine_operator',
      'rubber_products_machine_operator',
      'plastic_products_machine_operator',
      'plastic_injection_machine_operator',
      'plastic_moulding_press_operator',
      'plastic_extruder_operator',
      'plastic_cutting_machine_operator',
      'synthetic_fibre_machine_operator',
      'fibreglass_machine_operator',
      'paper_products_machine_operator',
      'paper_cutter_machine_operator',
      'folding_machine_operator',
      'fibre_machine_operator',
      'knitting_machine_operator',
      'loom_machine_operator',
      'sewing_machine_operator',
      'yarn_dyeing_machine_operator',
      'colour_press_operator',
      'leather_preparing_machine_operator',
      'shoemaking_machine_operator',
      'bag_machine_operator',
      'steam_press_machine_operator',
      'laundry_machine_operator',
      'textile_machine_operator',
      'food_products_machine_operator',
      'paper_pulp_machine_operator',
      'paper_mixing_operator',
      'wood_processing_plant_operator',
      'laminated_wood_manufacturing_operator',
      'wood_sewing_machine_operator',
      'wood_smoothing_machine_operator',
      'glass_and_ceramic_plant_operator',
      'glass_cutter_operator',
      'glass_grinder_operator',
      'brick_kiln_operator',
      'boiler_operator',
      'packaging_machine_operator',
      'cable_and_rope_splicing_machine_operator',

      // Assembly Work
      'machine_assembler',
      'household_appliance_assembler',
      'milling_machine_assembler',
      'land_surveying_equipment_assembler',
      'printing_press_assembler',
      'vehicle_assembler',
      'electrical_equipment_assembler',
      'transformer_assembler',
      'electrical_switch_assembler',
      'power_distribution_board_assembler',
      'circuit_breaker_assembler',
      'electronic_equipment_assembler',
      'telephone_assembler',
      'computer_assembler',
      'surveillance_equipment_assembler',
      'bicycle_assembler',

      // Transportation
      'train_driver',
      'signal_operator',
      'motorcyclist',
      'taxi_driver',
      'light_vehicle_driver',
      'all_vehicles_driver',
      'private_driver',
      'bus_driver',
      'bus_supervisor',
      'heavy_truck_driver',
      'garbage_truck_driver',
      'aircraft_fuelling_operator',
      'farm_vehicle_driver',
      'tractor_driver',
      'harvesting_machine_driver',
      'bulldozer_driver',
      'asphalt_spreader_driver',
      'trench_digger_operator',
      'steam_roller_driver',
      'shovel_operation_driver',
      'dredger_driver',
      'crane_operator',
      'cantilever_crane_operator',
      'forklift_driver',
      'seaman',
      'sailor',

      // Cleaning & Maintenance
      'housemaid',
      'domestic_worker',
      'cleaner',
      'hospital_cleaner',
      'hotel_cleaner',
      'office_cleaner',
      'launderer',
      'hand_presser',
      'vehicle_cleaner',
      'window_cleaner',
      'tile_polisher',
      'sewerage_cleaner',

      // General Labor
      'agriculture_worker',
      'livestock_farm_worker',
      'farm_worker',
      'garden_worker',
      'forestry_worker',
      'fishery_worker',
      'mining_labourer',
      'civil_engineer_labourer',
      'metal_structure_assistant',
      'road_maintenance_labourer',
      'road_sign_installer',
      'traffic_control_assistant',
      'asphalt_mixer',
      'crane_operator_assistant',
      'bricklayer_assistant',
      'cement_mixer',
      'building_labourer',
      'tent_installation_worker',
      'carpenter_assistant',
      'reinforcing_fitter_assistant',
      'demolition_labourer',
      'electrician_assistant',
      'elevator_electrician_assistant',
      'powerplant_electrician_assistant',
      'ship_electrician_assistant',
      'electrical_network_assistant',
      'plumber_assistant',
      'central_heating_assistant',
      'painter_assistant',
      'building_painter_assistant',
      'vehicle_painlein_assistant',
      'metal_painter_assistant',
      'wood_painter_assistant',
      'tile_layer_assistant',
      'packer',
      'vegetable_and_fruit_packer',
      'factory_worker',
      'moulding_maker_assistant',
      'furnace_assistant',
      'turner_assistant',
      'sheet_metal_worker_assistant',
      'milling_machine_assistant',
      'freight_handler',
      'stevedore',
      'stock_filler',

      // Food Service
      'arabic_coffee_maker',
      'fast_food_maker',
      'grilled_meat_maker',
      'grilled_fish_maker',
      'grilled_chicken_maker',
      'shawarma_maker',
      'falafel_maker',
      'sandwich_maker',
      'beverage_maker',
      'juice_maker',
      'kitchen_helper',
      'fruit_and_vegetable_preparer',
      'dish_washer',
      'restaurant_worker',
      'shoe_polisher',
      'street_vendor',
      'refuse_collector',
      'scrap_merchant',
      'street_sweeper',
      'porter',
      'messenger',
      'meter_reader',
      'ticket_collector',
      'air_conditioning_assistant',
      'central_cooling_mechanic_assistant',
      'vehicles_mechanic_assistant',
      'heavy_vehicle_mechanic_assistant',
      'car_electrician_assistant',
      'welder_assistant',
      'mechanic_assistant',
      'maintenance_mechanic_assistant',
      'hydraulic_mechanic_assistant',
      'telecommunication_assistant',
      'network_cable_installer',
      'upholsterer_assistant',
      'elevator_operator',
    ];

    // Combine with API-loaded unskilled professions and normalize
    const combinedUnskilledProfessions = [
      ...this.unskilledProfessions, // From API
      ...allUnskilledProfessions, // Complete enum list
    ];

    // Remove duplicates and normalize (convert to display names for matching)
    const uniqueUnskilledProfessions = [
      ...new Set(
        combinedUnskilledProfessions.map((p) => {
          // Convert enum values to display names (e.g., 'mining_labourer' -> 'Mining Labourer')
          const displayName = p.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
          return displayName.toLowerCase().trim();
        }),
      ),
    ];

    // Filter out workers with unskilled professions
    const filteredWorkers = workers.filter((worker) => {
      if (!worker.profession) {
        return false; // Exclude workers without profession
      }

      // Use profession_type field if available (preferred method)
      if (worker.profession_type) {
        const isSkilled = worker.profession_type === 'skilled';
        return isSkilled;
      }

      // Fallback: Check if the profession is in the unskilled list (case insensitive)
      // This is for backward compatibility with profiles that don't have profession_type set yet
      const profession = worker.profession?.toLowerCase().trim() || '';
      const normalizedProfession = profession.replace(/\s+/g, ' ').trim();

      // First, check if this is a skilled profession (even if it's in the unskilled enum)
      const isSkilledProfession = skilledProfessions.some(
        (skilled) => normalizedProfession === skilled || normalizedProfession.includes(skilled),
      );

      if (isSkilledProfession) {
        return true;
      }

      // Check for exact match or very close match with unskilled professions
      const isUnskilled = uniqueUnskilledProfessions.some((unskilled) => {
        if (normalizedProfession === unskilled) {
          return true;
        }
        if (normalizedProfession.includes(unskilled)) {
          return true;
        }
        return false;
      });

      if (isUnskilled) {
        return false;
      }

      // Default to including if we can't determine (assume skilled)
      return true;
    });

    // If filtering is too aggressive (less than 10% of workers remain), show a warning
    if (filteredWorkers.length < workers.length * 0.1 && workers.length > 0) {
      //console.warn(`⚠️ WARNING: Filtering might be too aggressive! Only ${filteredWorkers.length} out of ${workers.length} workers remain.`);
      //console.warn('Consider checking the filtering logic to ensure skilled workers are not being incorrectly excluded.');
    }

    return filteredWorkers;
  }

  loadWorkers(params?: WorkerSearchParams): void {
    this.isLoading.set(true);
    this.error.set(null);

    // Use backend filtering instead of frontend filtering
    const searchParams: WorkerSearchParams = {
      ...params,
      page: this.currentPage(),
      per_page: this.pageSize(),
      // Use backend filtering to exclude unskilled workers
      exclude_profession_types: ['unskilled'],
      // Exclude unskilled worker categories
      exclude_categories: [
        'Housemaid',
        'Driver',
        'Security Guard',
        'Nanny',
        'Cleaner',
        'Cook',
        'Gardener',
      ],
      // Exclude freelancers if needed
      // exclude_work_types: ['freelancer']
      sort_by: 'updated_at',
      sort_direction: 'desc',
    };

    // Add general search if not already provided in params
    if (!searchParams.search && this.generalSearch()) {
      searchParams.search = this.generalSearch();
    }
    // Add boolean search if not already provided in params
    if (!searchParams.boolean_search && this.booleanSearch()) {
      searchParams.boolean_search = true;
    }

    this.workerProfileService.getWorkerProfiles(searchParams).subscribe({
      next: (response: any) => {
        // Check if we have data in the response
        const data = response?.data;
        if (Array.isArray(data)) {
          this.workers.set(data);
          this.error.set(null);

          if (response.pagination) {
            this.paginationInfo.set({
              current_page: response.pagination.current_page,
              last_page: response.pagination.last_page,
              per_page: response.pagination.per_page,
              total: response.pagination.total,
              from: response.pagination.from,
              to: response.pagination.to,
            });
            this.totalWorkers.set(response.pagination.total);
            this.totalRecords.set(response.pagination.total);
          } else {
            this.paginationInfo.set({
              current_page: this.currentPage(),
              last_page: 1,
              per_page: this.pageSize(),
              total: data.length,
              from: data.length > 0 ? 1 : 0,
              to: data.length,
            });
            this.totalWorkers.set(data.length);
            this.totalRecords.set(data.length);
          }
        } else {
          // No matches (e.g. boolean search) -> show "No Workers Found"
          this.workers.set([]);
          this.error.set(null);
          this.totalWorkers.set(0);
          this.totalRecords.set(0);
          this.paginationInfo.set({
            current_page: this.currentPage(),
            last_page: 1,
            per_page: this.pageSize(),
            total: 0,
            from: 0,
            to: 0,
          });
        }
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
            last_page: 1,
            per_page: this.pageSize(),
            total: 0,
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
          this.error.set(
            `Error loading professional profiles: ${error.message || 'Unknown error'}`,
          );
        }
        this.isLoading.set(false);
      },
    });
  }

  onSearch(): void {
    const formValue = this.searchForm.value;
    const params: WorkerSearchParams = {};

    // Add general search if provided
    if (this.generalSearch()?.trim()) {
      params.search = this.generalSearch().trim();
    }
    if (this.booleanSearch()) {
      params.boolean_search = true;
    }

    // Use backend filtering to exclude unskilled workers
    params.exclude_profession_types = ['unskilled'];
    // Always exclude unskilled worker categories
    params.exclude_categories = [
      'Housemaid',
      'Driver',
      'Security Guard',
      'Nanny',
      'Cleaner',
      'Cook',
      'Gardener',
    ];
    // Exclude freelancers if needed
    // params.exclude_work_types = ['freelancer'];

    // Only include non-empty values
    if (formValue.skills?.trim()) {
      params.skills = formValue.skills.trim();
    }
    if (formValue.nationality?.trim()) {
      params.nationality = formValue.nationality.trim();
    }
    if (formValue.location?.trim()) {
      params.location = formValue.location.trim();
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

    // Reset to first page when searching
    this.currentPage.set(1);
    this.updateActiveFilters();
    this.loadWorkers(params);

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

  onClearFilters(): void {
    this.searchForm.reset({
      skills: '',
      nationality: '',
      location: '',
      profession: '', // Clear profession filter
      worker_type: '', // Remove worker_type filter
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
    const valueKey =
      typeof value === 'object' && value !== null && 'value' in value
        ? (value as { label: string; value: string }).value
        : String(value);
    const category = this.jobCategories.find((cat) => cat.value === valueKey);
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
      return worker.profession;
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
    return 'Professional';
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
      });
      return;
    }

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

        this.openWhatsAppContact(worker, event);
      },
      error: () => {
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('toasts.error'),
          detail: this.translateService.instant('toasts.failed_check_permissions'),
        });
      },
    });
  }

  private openWhatsAppContact(worker: WorkerProfile, event: Event): void {
    const countryCode = worker.phone_country_code || '';
    const phoneNumber = worker.phone_number || '';

    let fullNumber = '';
    if (countryCode && phoneNumber) {
      const cleanCountryCode = countryCode.replace(/^\+/, '');
      fullNumber = `+${cleanCountryCode}${phoneNumber}`;
    } else if (phoneNumber) {
      fullNumber = phoneNumber;
    } else {
      this.showContactError(
        "Sorry, this worker's phone number is not available for WhatsApp contact.",
      );
      return;
    }

    const cleanNumber = fullNumber.replace(/[^\d+]/g, '');

    if (!cleanNumber || cleanNumber.length < 10) {
      this.showContactError(
        "Sorry, this worker's phone number is not available for WhatsApp contact.",
      );
      return;
    }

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
          <p>Would you like to contact <strong>${this.getWorkerDisplayName(
            worker,
          )}</strong> via WhatsApp?</p>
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
    const message = `Hello ${this.getWorkerDisplayName(
      worker,
    )}, I'm interested in your professional services. Could we discuss further?`;

    // Create WhatsApp URL
    const whatsappUrl = `https://wa.me/${phoneNumber.replace(/\D/g, '')}?text=${encodeURIComponent(
      message,
    )}`;

    // Try to open WhatsApp
    try {
      // Open WhatsApp in a new tab
      const newWindow = window.open(whatsappUrl, '_blank');

      // Check if popup was blocked
      if (!newWindow || newWindow.closed || typeof newWindow.closed == 'undefined') {
        //  console.warn('Popup blocked, trying alternative method');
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

  // Navigate to worker profile view
  viewProfile(worker: WorkerProfile): void {
    const workerId = worker.user_id || worker.id;
    if (!workerId) {
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('toasts.error'),
        detail: this.translateService.instant('toasts.worker_id_not_found'),
      });
      return;
    }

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

        // Use profile ID (worker.id) for navigation, not user_id
        // The backend route expects a profile ID, not a user ID
        const profileId = worker.id;
        if (profileId) {
          const route = this.languageService.getRouteWithLanguage(
            `/company/allcvs/view/${profileId}`,
          );
          this.router.navigate([route]);
        }
      },
      error: () => {
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('toasts.error'),
          detail: this.translateService.instant('toasts.failed_check_permissions'),
        });
      },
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
    return 'P';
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
        return `+${withoutPlus.substring(0, 2)} ${withoutPlus.substring(
          2,
          5,
        )} ${withoutPlus.substring(5, 8)} ${withoutPlus.substring(8, 12)}`;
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
        label: 'Skills',
        value: formValue.skills,
      });
    }

    if (formValue.location) {
      filters.push({
        key: 'location',
        label: 'Location',
        value: formValue.location,
      });
    }

    if (formValue.nationality) {
      filters.push({
        key: 'nationality',
        label: 'Nationality',
        value: formValue.nationality,
      });
    }

    if (formValue.profession) {
      filters.push({
        key: 'profession',
        label: 'Profession',
        value: formValue.profession,
      });
    }

    if (formValue.min_experience || formValue.max_experience) {
      const minExp = formValue.min_experience || 0;
      const maxExp = formValue.max_experience || '∞';
      filters.push({
        key: 'experience',
        label: 'Experience',
        value: `${minExp}-${maxExp} years`,
      });
    }

    if (formValue.education) {
      filters.push({
        key: 'education',
        label: 'Education',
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
      formValue.min_experience ||
      formValue.max_experience ||
      formValue.education ||
      formValue.category
    );
  }

  goToPage(page: number): void {
    if (page < 1 || page > this.getLastPage() || page === this.getCurrentPage()) {
      return;
    }

    this.currentPage.set(page);

    // Get current search parameters
    const formValue = this.searchForm.value;
    const params: WorkerSearchParams = {};

    // Use backend filtering to exclude unskilled workers
    params.exclude_profession_types = ['unskilled'];
    // Always exclude unskilled worker categories
    params.exclude_categories = [
      'Housemaid',
      'Driver',
      'Security Guard',
      'Nanny',
      'Cleaner',
      'Cook',
      'Gardener',
    ];
    // Exclude freelancers if needed
    // params.exclude_work_types = ['freelancer'];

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

  // Professional Statistics Methods
  getUniqueProfessions(): number {
    const professions = new Set(this.workers().map((worker) => worker.profession));
    return professions.size;
  }

  getAverageExperience(): number {
    const workersWithExperience = this.workers().filter(
      (worker) => worker.experience && worker.experience > 0,
    );
    if (workersWithExperience.length === 0) return 0;

    const totalExperience = workersWithExperience.reduce(
      (sum: number, worker: WorkerProfile) => sum + (worker.experience || 0),
      0,
    );
    return Math.round(totalExperience / workersWithExperience.length);
  }

  getCountriesCount(): number {
    const countries = new Set(
      this.workers()
        .map((worker: WorkerProfile) => worker.country_of_residence)
        .filter(Boolean),
    );
    return countries.size;
  }
}
