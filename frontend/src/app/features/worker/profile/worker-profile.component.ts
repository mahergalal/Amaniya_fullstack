import {
  Component,
  OnInit,
  AfterViewInit,
  inject,
  signal,
  computed,
  ChangeDetectorRef,
  ViewChild,
  ElementRef,
} from '@angular/core';
import { CommonModule } from '@angular/common';
import {
  FormsModule,
  ReactiveFormsModule,
  FormBuilder,
  FormGroup,
  Validators,
  FormArray,
} from '@angular/forms';
import { RouterModule, Router } from '@angular/router';

// PrimeNG Modules
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { DropdownModule } from 'primeng/dropdown';
import { ChipsModule } from 'primeng/chips';
import { MultiSelectModule } from 'primeng/multiselect';
import { CalendarModule } from 'primeng/calendar';
import { InputNumberModule } from 'primeng/inputnumber';
import { CheckboxModule } from 'primeng/checkbox';
import { FileUploadModule } from 'primeng/fileupload';
import { ProgressBarModule } from 'primeng/progressbar';
import { TagModule } from 'primeng/tag';
import { DividerModule } from 'primeng/divider';
import { DialogModule } from 'primeng/dialog';
import { MessageModule } from 'primeng/message';
import { ToastModule } from 'primeng/toast';
import { TabViewModule } from 'primeng/tabview';
import { AvatarModule } from 'primeng/avatar';
import { BadgeModule } from 'primeng/badge';
import { TooltipModule } from 'primeng/tooltip';

import { TranslateModule } from '@ngx-translate/core';
import { TranslateService } from '@ngx-translate/core';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { WorkerProfileService } from '../../../core/services/worker-profile.service';
import { AuthService } from '../../../core/services/auth.service';
import { EnumService } from '../../../core/services/enum.service';
import { CVParseService, ParsedCVData } from '../../../core/services/cv-parse.service';
import {
  WorkerProfile,
  EducationRecord,
  WorkExperience,
  WorkerType,
  NATIONALITY_OPTIONS,
  getNationalityLabel,
} from '../../../core/models';
import { MessageService } from 'primeng/api';
import { calculateProfileCompletionPercentage } from '../../../core/utils/profile-completion.util';

@Component({
  selector: 'app-worker-profile',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    ReactiveFormsModule,
    RouterModule,
    CardModule,
    ButtonModule,
    InputTextModule,
    InputTextareaModule,
    DropdownModule,
    ChipsModule,
    MultiSelectModule,
    CalendarModule,
    InputNumberModule,
    CheckboxModule,
    FileUploadModule,
    ProgressBarModule,
    TagModule,
    DividerModule,
    DialogModule,
    MessageModule,
    ToastModule,
    TabViewModule,
    AvatarModule,
    BadgeModule,
    TooltipModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent,
  ],
  providers: [MessageService],
  templateUrl: './worker-profile.component.html',
  styleUrl: './worker-profile.component.scss',
})
export class WorkerProfileComponent implements OnInit, AfterViewInit {
  private workerProfileService = inject(WorkerProfileService);
  private authService = inject(AuthService);
  private enumService = inject(EnumService);
  private cvParseService = inject(CVParseService);
  private fb = inject(FormBuilder);
  private messageService = inject(MessageService);
  private cdr = inject(ChangeDetectorRef);
  private router = inject(Router);
  private translateService = inject(TranslateService);

  // Signals for reactive state
  profile = this.workerProfileService.profile; // Use service's profile signal
  isLoading = this.workerProfileService.isLoading; // Use service's loading signal
  isEditing = signal<boolean>(false);
  showEmployerView = signal<boolean>(false);
  showCVConfirmationDialog = signal<boolean>(false);
  selectedCVFile: File | null = null;

  // Form groups for different sections
  personalInfoForm!: FormGroup;
  educationForm!: FormGroup;
  workExperienceForm!: FormGroup;
  jobPreferencesForm!: FormGroup;
  profileSummaryForm!: FormGroup;
  personalInformationForm!: FormGroup;

  // Edit states for different sections
  editingSection = signal<string | null>(null);

  // Track if form has been modified
  private originalFormData: any = {};
  hasFormChanged = signal<boolean>(false);

  // Cache profile completion percentage to prevent change detection errors
  private _profileCompletionPercentage = signal<number>(0);
  private _isInitialized = signal<boolean>(false);

  // Cache summary views to prevent change detection errors
  private _summaryViews = signal<number>(0);

  // File upload
  cvFile: File | null = null;
  profilePhotoFile: File | null = null;

  // ViewChild for file input
  @ViewChild('photoInput', { static: false }) photoInput!: ElementRef<HTMLInputElement>;
  @ViewChild('cvInput', { static: false }) cvInput!: ElementRef<HTMLInputElement>;

  // Dropdown options
  genders = computed(() => [
    { label: this.translateService.instant('worker_profile.gender_male'), value: 'male' },
    { label: this.translateService.instant('worker_profile.gender_female'), value: 'female' },
    { label: this.translateService.instant('worker_profile.gender_other'), value: 'other' },
  ]);

  workerTypes = computed(() => [
    { label: this.translateService.instant('worker_profile.worker_type_employee'), value: 'employee' },
    { label: this.translateService.instant('worker_profile.worker_type_contractor'), value: 'contractor' },
    { label: this.translateService.instant('worker_profile.worker_type_freelancer'), value: 'freelancer' },
    { label: this.translateService.instant('worker_profile.worker_type_consultant'), value: 'consultant' },
    { label: this.translateService.instant('worker_profile.worker_type_intern'), value: 'intern' },
    { label: this.translateService.instant('worker_profile.worker_type_student'), value: 'student' },
  ]);

  educationLevels = [
    { label: 'High School', value: 'high_school' },
    { label: 'Diploma', value: 'diploma' },
    { label: "Bachelor's Degree", value: 'bachelor' },
    { label: "Master's Degree", value: 'masters' },
    { label: 'Doctorate', value: 'doctorate' },
  ];

  // Today's date for calendar max date validation
  today: Date = new Date();

  // Nationality options (proper nationalities, not countries)
  nationalityOptions = NATIONALITY_OPTIONS;

  // Helper function for template
  getNationalityLabel = getNationalityLabel;

  // Major/Field of Study options
  majorOptions = [
    // Computer Science & IT
    { label: 'Computer Science', value: 'Computer Science' },
    { label: 'Information Technology', value: 'Information Technology' },
    { label: 'Software Engineering', value: 'Software Engineering' },
    { label: 'Computer Engineering', value: 'Computer Engineering' },
    { label: 'Information Systems', value: 'Information Systems' },
    { label: 'Cybersecurity', value: 'Cybersecurity' },
    { label: 'Data Science', value: 'Data Science' },
    { label: 'Artificial Intelligence', value: 'Artificial Intelligence' },

    // Engineering
    { label: 'Electrical Engineering', value: 'Electrical Engineering' },
    { label: 'Mechanical Engineering', value: 'Mechanical Engineering' },
    { label: 'Civil Engineering', value: 'Civil Engineering' },
    { label: 'Chemical Engineering', value: 'Chemical Engineering' },
    { label: 'Industrial Engineering', value: 'Industrial Engineering' },
    { label: 'Aerospace Engineering', value: 'Aerospace Engineering' },
    { label: 'Biomedical Engineering', value: 'Biomedical Engineering' },

    // Business & Management
    { label: 'Business Administration', value: 'Business Administration' },
    { label: 'Management', value: 'Management' },
    { label: 'Marketing', value: 'Marketing' },
    { label: 'Finance', value: 'Finance' },
    { label: 'Accounting', value: 'Accounting' },
    { label: 'Human Resources', value: 'Human Resources' },
    { label: 'International Business', value: 'International Business' },
    { label: 'Economics', value: 'Economics' },

    // Science
    { label: 'Mathematics', value: 'Mathematics' },
    { label: 'Physics', value: 'Physics' },
    { label: 'Chemistry', value: 'Chemistry' },
    { label: 'Biology', value: 'Biology' },
    { label: 'Statistics', value: 'Statistics' },

    // Medicine & Healthcare
    { label: 'Medicine', value: 'Medicine' },
    { label: 'Nursing', value: 'Nursing' },
    { label: 'Pharmacy', value: 'Pharmacy' },
    { label: 'Dentistry', value: 'Dentistry' },
    { label: 'Public Health', value: 'Public Health' },

    // Arts & Humanities
    { label: 'English Literature', value: 'English Literature' },
    { label: 'Psychology', value: 'Psychology' },
    { label: 'Sociology', value: 'Sociology' },
    { label: 'History', value: 'History' },
    { label: 'Political Science', value: 'Political Science' },
    { label: 'Communication', value: 'Communication' },

    // Other
    { label: 'Architecture', value: 'Architecture' },
    { label: 'Law', value: 'Law' },
    { label: 'Education', value: 'Education' },
    { label: 'Graphic Design', value: 'Graphic Design' },
    { label: 'Other', value: 'Other' },
  ];

  professionalLevels = [
    { label: 'Entry Level', value: 'entry' },
    { label: 'Junior', value: 'junior' },
    { label: 'Mid Level', value: 'mid_level' },
    { label: 'Senior', value: 'senior' },
    { label: 'Lead', value: 'lead' },
    { label: 'Executive', value: 'executive' },
  ];

  workTypes = computed(() => [
    { label: this.translateService.instant('worker_profile.work_type_full_time'), value: 'full_time' },
    { label: this.translateService.instant('worker_profile.work_type_part_time'), value: 'part_time' },
    { label: this.translateService.instant('worker_profile.work_type_contract'), value: 'contract' },
    { label: this.translateService.instant('worker_profile.work_type_freelance'), value: 'freelance' },
    { label: this.translateService.instant('worker_profile.work_type_internship'), value: 'internship' },
    { label: this.translateService.instant('worker_profile.work_type_remote'), value: 'remote' },
  ]);

  genderOptions = computed(() => [
    { label: this.translateService.instant('worker_profile.gender_male'), value: 'male' },
    { label: this.translateService.instant('worker_profile.gender_female'), value: 'female' },
    { label: this.translateService.instant('worker_profile.gender_other'), value: 'other' },
    { label: this.translateService.instant('worker_profile.gender_prefer_not_to_say'), value: 'prefer_not_to_say' },
  ]);

  driverLicenseOptions = [
    { label: 'Yes', value: true },
    { label: 'No', value: false },
  ];

  // Job titles options based on backend enum
  jobTitles = [
    // Information Technology & Software Development
    { label: 'Software Engineer', value: 'software_engineer' },
    { label: 'Senior Software Engineer', value: 'senior_software_engineer' },
    { label: 'Lead Software Engineer', value: 'lead_software_engineer' },
    { label: 'Principal Software Engineer', value: 'principal_software_engineer' },
    { label: 'Software Architect', value: 'software_architect' },
    { label: 'Full Stack Developer', value: 'full_stack_developer' },
    { label: 'Frontend Developer', value: 'frontend_developer' },
    { label: 'Backend Developer', value: 'backend_developer' },
    { label: 'Mobile Developer', value: 'mobile_developer' },
    { label: 'iOS Developer', value: 'ios_developer' },
    { label: 'Android Developer', value: 'android_developer' },
    { label: 'React Developer', value: 'react_developer' },
    { label: 'Angular Developer', value: 'angular_developer' },
    { label: 'Vue Developer', value: 'vue_developer' },
    { label: 'Node Developer', value: 'node_developer' },
    { label: 'Python Developer', value: 'python_developer' },
    { label: 'Java Developer', value: 'java_developer' },
    { label: 'PHP Developer', value: 'php_developer' },
    { label: '.NET Developer', value: 'dotnet_developer' },
    { label: 'Ruby Developer', value: 'ruby_developer' },
    { label: 'Go Developer', value: 'go_developer' },
    { label: 'Rust Developer', value: 'rust_developer' },

    // DevOps & Cloud
    { label: 'DevOps Engineer', value: 'devops_engineer' },
    { label: 'Senior DevOps Engineer', value: 'senior_devops_engineer' },
    { label: 'Cloud Engineer', value: 'cloud_engineer' },
    { label: 'AWS Engineer', value: 'aws_engineer' },
    { label: 'Azure Engineer', value: 'azure_engineer' },
    { label: 'GCP Engineer', value: 'gcp_engineer' },
    { label: 'Kubernetes Engineer', value: 'kubernetes_engineer' },
    { label: 'Docker Engineer', value: 'docker_engineer' },
    { label: 'Infrastructure Engineer', value: 'infrastructure_engineer' },
    { label: 'Site Reliability Engineer', value: 'site_reliability_engineer' },
    { label: 'Platform Engineer', value: 'platform_engineer' },

    // Data & AI
    { label: 'Data Scientist', value: 'data_scientist' },
    { label: 'Senior Data Scientist', value: 'senior_data_scientist' },
    { label: 'Lead Data Scientist', value: 'lead_data_scientist' },
    { label: 'Data Analyst', value: 'data_analyst' },
    { label: 'Senior Data Analyst', value: 'senior_data_analyst' },
    { label: 'Machine Learning Engineer', value: 'machine_learning_engineer' },
    { label: 'AI Engineer', value: 'ai_engineer' },
    { label: 'ML Engineer', value: 'ml_engineer' },
    { label: 'Data Engineer', value: 'data_engineer' },
    { label: 'Big Data Engineer', value: 'big_data_engineer' },
    { label: 'BI Analyst', value: 'bi_analyst' },
    { label: 'Data Architect', value: 'data_architect' },

    // Product & Project Management
    { label: 'Product Manager', value: 'product_manager' },
    { label: 'Senior Product Manager', value: 'senior_product_manager' },
    { label: 'Lead Product Manager', value: 'lead_product_manager' },
    { label: 'Product Owner', value: 'product_owner' },
    { label: 'Project Manager', value: 'project_manager' },
    { label: 'Senior Project Manager', value: 'senior_project_manager' },
    { label: 'Program Manager', value: 'program_manager' },
    { label: 'Scrum Master', value: 'scrum_master' },
    { label: 'Agile Coach', value: 'agile_coach' },
    { label: 'Technical Product Manager', value: 'technical_product_manager' },

    // Sales & Marketing
    { label: 'Sales Manager', value: 'sales_manager' },
    { label: 'Senior Sales Manager', value: 'senior_sales_manager' },
    { label: 'Sales Director', value: 'sales_director' },
    { label: 'Account Manager', value: 'account_manager' },
    { label: 'Business Development Manager', value: 'business_development_manager' },
    { label: 'Sales Representative', value: 'sales_representative' },
    { label: 'Key Account Manager', value: 'key_account_manager' },
    { label: 'Channel Manager', value: 'channel_manager' },
    { label: 'Marketing Manager', value: 'marketing_manager' },
    { label: 'Digital Marketing Manager', value: 'digital_marketing_manager' },
    { label: 'Content Marketing Manager', value: 'content_marketing_manager' },
    { label: 'Brand Manager', value: 'brand_manager' },
    { label: 'SEO Specialist', value: 'seo_specialist' },
    { label: 'PPC Specialist', value: 'ppc_specialist' },

    // Finance & Accounting
    { label: 'Financial Analyst', value: 'financial_analyst' },
    { label: 'Senior Financial Analyst', value: 'senior_financial_analyst' },
    { label: 'Finance Manager', value: 'finance_manager' },
    { label: 'Senior Finance Manager', value: 'senior_finance_manager' },
    { label: 'CFO', value: 'cfo' },
    { label: 'Accountant', value: 'accountant' },
    { label: 'Senior Accountant', value: 'senior_accountant' },
    { label: 'Tax Specialist', value: 'tax_specialist' },
    { label: 'Auditor', value: 'auditor' },
    { label: 'Senior Auditor', value: 'senior_auditor' },
    { label: 'Treasury Analyst', value: 'treasury_analyst' },
    { label: 'Investment Analyst', value: 'investment_analyst' },

    // Human Resources
    { label: 'HR Manager', value: 'hr_manager' },
    { label: 'Senior HR Manager', value: 'senior_hr_manager' },
    { label: 'HR Director', value: 'hr_director' },
    { label: 'HR Specialist', value: 'hr_specialist' },
    { label: 'Recruiter', value: 'recruiter' },
    { label: 'Senior Recruiter', value: 'senior_recruiter' },
    { label: 'Talent Acquisition Specialist', value: 'talent_acquisition_specialist' },
    { label: 'Compensation Specialist', value: 'compensation_specialist' },
    { label: 'Learning and Development Specialist', value: 'learning_and_development_specialist' },

    // Operations & Management
    { label: 'Operations Manager', value: 'operations_manager' },
    { label: 'Senior Operations Manager', value: 'senior_operations_manager' },
    { label: 'Operations Director', value: 'operations_director' },
    { label: 'General Manager', value: 'general_manager' },
    { label: 'CEO', value: 'ceo' },
    { label: 'COO', value: 'coo' },
    { label: 'CTO', value: 'cto' },
    { label: 'CMO', value: 'cmo' },
    { label: 'VP Engineering', value: 'vp_engineering' },
    { label: 'VP Sales', value: 'vp_sales' },
    { label: 'VP Marketing', value: 'vp_marketing' },

    // Engineering
    { label: 'Civil Engineer', value: 'civil_engineer' },
    { label: 'Senior Civil Engineer', value: 'senior_civil_engineer' },
    { label: 'Mechanical Engineer', value: 'mechanical_engineer' },
    { label: 'Senior Mechanical Engineer', value: 'senior_mechanical_engineer' },
    { label: 'Electrical Engineer', value: 'electrical_engineer' },
    { label: 'Senior Electrical Engineer', value: 'senior_electrical_engineer' },
    { label: 'Chemical Engineer', value: 'chemical_engineer' },
    { label: 'Senior Chemical Engineer', value: 'senior_chemical_engineer' },
    { label: 'Aerospace Engineer', value: 'aerospace_engineer' },
    { label: 'Biomedical Engineer', value: 'biomedical_engineer' },
    { label: 'Environmental Engineer', value: 'environmental_engineer' },
    { label: 'Industrial Engineer', value: 'industrial_engineer' },
    { label: 'Petroleum Engineer', value: 'petroleum_engineer' },

    // Healthcare & Medical
    { label: 'Doctor', value: 'doctor' },
    { label: 'Nurse', value: 'nurse' },
    { label: 'Senior Nurse', value: 'senior_nurse' },
    { label: 'Nurse Manager', value: 'nurse_manager' },
    { label: 'Pharmacist', value: 'pharmacist' },
    { label: 'Dentist', value: 'dentist' },
    { label: 'Physiotherapist', value: 'physiotherapist' },
    { label: 'Psychologist', value: 'psychologist' },
    { label: 'Medical Technician', value: 'medical_technician' },
    { label: 'Radiologist', value: 'radiologist' },
    { label: 'Surgeon', value: 'surgeon' },
    { label: 'Pediatrician', value: 'pediatrician' },
    { label: 'Cardiologist', value: 'cardiologist' },
    { label: 'Neurologist', value: 'neurologist' },

    // Education & Training
    { label: 'Teacher', value: 'teacher' },
    { label: 'Senior Teacher', value: 'senior_teacher' },
    { label: 'Head Teacher', value: 'head_teacher' },
    { label: 'Professor', value: 'professor' },
    { label: 'Associate Professor', value: 'associate_professor' },
    { label: 'Assistant Professor', value: 'assistant_professor' },
    { label: 'Principal', value: 'principal' },
    { label: 'Vice Principal', value: 'vice_principal' },
    { label: 'Education Coordinator', value: 'education_coordinator' },
    { label: 'Curriculum Developer', value: 'curriculum_developer' },
    { label: 'Trainer', value: 'trainer' },
    { label: 'Senior Trainer', value: 'senior_trainer' },
    { label: 'Instructor', value: 'instructor' },

    // Legal & Compliance
    { label: 'Lawyer', value: 'lawyer' },
    { label: 'Senior Lawyer', value: 'senior_lawyer' },
    { label: 'Partner', value: 'partner' },
    { label: 'Paralegal', value: 'paralegal' },
    { label: 'Judge', value: 'judge' },
    { label: 'Prosecutor', value: 'prosecutor' },
    { label: 'Legal Advisor', value: 'legal_advisor' },
    { label: 'Compliance Officer', value: 'compliance_officer' },
    { label: 'Compliance Manager', value: 'compliance_manager' },

    // Design & Creative
    { label: 'Graphic Designer', value: 'graphic_designer' },
    { label: 'Senior Graphic Designer', value: 'senior_graphic_designer' },
    { label: 'UI/UX Designer', value: 'ui_ux_designer' },
    { label: 'Senior UI/UX Designer', value: 'senior_ui_ux_designer' },
    { label: 'Web Designer', value: 'web_designer' },
    { label: 'Visual Designer', value: 'visual_designer' },
    { label: 'Creative Director', value: 'creative_director' },
    { label: 'Art Director', value: 'art_director' },
    { label: 'Brand Designer', value: 'brand_designer' },
    { label: 'Motion Graphics Designer', value: 'motion_graphics_designer' },
    { label: 'Illustrator', value: 'illustrator' },

    // Customer Service & Support
    { label: 'Customer Service Manager', value: 'customer_service_manager' },
    { label: 'Customer Service Representative', value: 'customer_service_representative' },
    {
      label: 'Senior Customer Service Representative',
      value: 'senior_customer_service_representative',
    },
    { label: 'Customer Success Manager', value: 'customer_success_manager' },
    { label: 'Technical Support Specialist', value: 'technical_support_specialist' },
    { label: 'Senior Technical Support Specialist', value: 'senior_technical_support_specialist' },
    { label: 'Help Desk Analyst', value: 'help_desk_analyst' },

    // Supply Chain & Logistics
    { label: 'Logistics Manager', value: 'logistics_manager' },
    { label: 'Senior Logistics Manager', value: 'senior_logistics_manager' },
    { label: 'Supply Chain Manager', value: 'supply_chain_manager' },
    { label: 'Procurement Manager', value: 'procurement_manager' },
    { label: 'Inventory Manager', value: 'inventory_manager' },
    { label: 'Warehouse Manager', value: 'warehouse_manager' },
    { label: 'Purchasing Manager', value: 'purchasing_manager' },

    // Hospitality & Tourism
    { label: 'Hotel Manager', value: 'hotel_manager' },
    { label: 'Restaurant Manager', value: 'restaurant_manager' },
    { label: 'Senior Restaurant Manager', value: 'senior_restaurant_manager' },
    { label: 'Chef', value: 'chef' },
    { label: 'Sous Chef', value: 'sous_chef' },
    { label: 'Event Coordinator', value: 'event_coordinator' },
    { label: 'Travel Agent', value: 'travel_agent' },
    { label: 'Tour Guide', value: 'tour_guide' },

    // Real Estate & Construction
    { label: 'Real Estate Agent', value: 'real_estate_agent' },
    { label: 'Real Estate Broker', value: 'real_estate_broker' },
    { label: 'Property Manager', value: 'property_manager' },
    { label: 'Architect', value: 'architect' },
    { label: 'Senior Architect', value: 'senior_architect' },
    { label: 'Construction Manager', value: 'construction_manager' },
    { label: 'Project Coordinator', value: 'project_coordinator' },
    { label: 'Site Engineer', value: 'site_engineer' },

    // Retail & Sales
    { label: 'Retail Manager', value: 'retail_manager' },
    { label: 'Store Supervisor', value: 'store_supervisor' },
    { label: 'Sales Associate', value: 'sales_associate' },
    { label: 'Merchandiser', value: 'merchandiser' },
    { label: 'Buyer', value: 'buyer' },
    { label: 'Visual Merchandiser', value: 'visual_merchandiser' },

    // Manufacturing & Production
    { label: 'Production Manager', value: 'production_manager' },
    { label: 'Senior Production Manager', value: 'senior_production_manager' },
    { label: 'Quality Control Manager', value: 'quality_control_manager' },
    { label: 'Manufacturing Engineer', value: 'manufacturing_engineer' },
    { label: 'Maintenance Manager', value: 'maintenance_manager' },
    { label: 'Plant Manager', value: 'plant_manager' },

    // Transportation & Logistics
    { label: 'Pilot', value: 'pilot' },
    { label: 'Flight Attendant', value: 'flight_attendant' },
    { label: 'Truck Driver', value: 'truck_driver' },
    { label: 'Delivery Driver', value: 'delivery_driver' },
    { label: 'Ship Captain', value: 'ship_captain' },
    { label: 'Marine Engineer', value: 'marine_engineer' },

    // Government & Public Service
    { label: 'Government Official', value: 'government_official' },
    { label: 'Policy Analyst', value: 'policy_analyst' },
    { label: 'Public Administrator', value: 'public_administrator' },
    { label: 'Diplomat', value: 'diplomat' },
    { label: 'Police Officer', value: 'police_officer' },
    { label: 'Firefighter', value: 'firefighter' },
    { label: 'Emergency Medical Technician', value: 'emergency_medical_technician' },

    // Other Professional Services
    { label: 'Consultant', value: 'consultant' },
    { label: 'Senior Consultant', value: 'senior_consultant' },
    { label: 'Managing Consultant', value: 'managing_consultant' },
    { label: 'Freelancer', value: 'freelancer' },
    { label: 'Entrepreneur', value: 'entrepreneur' },
    { label: 'Investor', value: 'investor' },
    { label: 'Insurance Agent', value: 'insurance_agent' },
    { label: 'Bank Teller', value: 'bank_teller' },
    { label: 'Financial Planner', value: 'financial_planner' },
    { label: 'Social Worker', value: 'social_worker' },
    { label: 'Counselor', value: 'counselor' },
    { label: 'Therapist', value: 'therapist' },
  ];

  // Industries options for work experience
  industries = [
    { label: 'Technology', value: 'technology' },
    { label: 'Software Development', value: 'software_development' },
    { label: 'Information Technology', value: 'information_technology' },
    { label: 'Financial Services', value: 'financial_services' },
    { label: 'Banking', value: 'banking' },
    { label: 'Insurance', value: 'insurance' },
    { label: 'Healthcare', value: 'healthcare' },
    { label: 'Pharmaceuticals', value: 'pharmaceuticals' },
    { label: 'Manufacturing', value: 'manufacturing' },
    { label: 'Automotive', value: 'automotive' },
    { label: 'Aerospace', value: 'aerospace' },
    { label: 'Construction', value: 'construction' },
    { label: 'Real Estate', value: 'real_estate' },
    { label: 'Retail', value: 'retail' },
    { label: 'E-commerce', value: 'ecommerce' },
    { label: 'Telecommunications', value: 'telecommunications' },
    { label: 'Media & Entertainment', value: 'media_entertainment' },
    { label: 'Education', value: 'education' },
    { label: 'Government', value: 'government' },
    { label: 'Non-profit', value: 'nonprofit' },
    { label: 'Consulting', value: 'consulting' },
    { label: 'Legal Services', value: 'legal_services' },
    { label: 'Marketing & Advertising', value: 'marketing_advertising' },
    { label: 'Energy & Utilities', value: 'energy_utilities' },
    { label: 'Oil & Gas', value: 'oil_gas' },
    { label: 'Transportation & Logistics', value: 'transportation_logistics' },
    { label: 'Hospitality & Tourism', value: 'hospitality_tourism' },
    { label: 'Food & Beverage', value: 'food_beverage' },
    { label: 'Agriculture', value: 'agriculture' },
    { label: 'Mining', value: 'mining' },
    { label: 'Textiles', value: 'textiles' },
    { label: 'Fashion', value: 'fashion' },
    { label: 'Sports & Recreation', value: 'sports_recreation' },
    { label: 'Other', value: 'other' },
  ];

  // Cities options for work experience
  cities = [
    // UAE Cities
    { label: 'Dubai', value: 'dubai' },
    { label: 'Abu Dhabi', value: 'abu_dhabi' },
    { label: 'Sharjah', value: 'sharjah' },
    { label: 'Ajman', value: 'ajman' },
    { label: 'Ras Al Khaimah', value: 'ras_al_khaimah' },
    { label: 'Fujairah', value: 'fujairah' },
    { label: 'Umm Al Quwain', value: 'umm_al_quwain' },

    // Saudi Arabia Cities
    { label: 'Riyadh', value: 'riyadh' },
    { label: 'Jeddah', value: 'jeddah' },
    { label: 'Mecca', value: 'mecca' },
    { label: 'Medina', value: 'medina' },
    { label: 'Dammam', value: 'dammam' },
    { label: 'Khobar', value: 'khobar' },
    { label: 'Dhahran', value: 'dhahran' },
    { label: 'Taif', value: 'taif' },
    { label: 'Buraidah', value: 'buraidah' },
    { label: 'Tabuk', value: 'tabuk' },

    // Qatar Cities
    { label: 'Doha', value: 'doha' },
    { label: 'Al Rayyan', value: 'al_rayyan' },
    { label: 'Al Wakrah', value: 'al_wakrah' },
    { label: 'Al Khor', value: 'al_khor' },

    // Kuwait Cities
    { label: 'Kuwait City', value: 'kuwait_city' },
    { label: 'Hawalli', value: 'hawalli' },
    { label: 'Farwaniya', value: 'farwaniya' },
    { label: 'Ahmadi', value: 'ahmadi' },
    { label: 'Jahra', value: 'jahra' },
    { label: 'Mubarak Al-Kabeer', value: 'mubarak_al_kabeer' },

    // Bahrain Cities
    { label: 'Manama', value: 'manama' },
    { label: 'Riffa', value: 'riffa' },
    { label: 'Muharraq', value: 'muharraq' },
    { label: 'Hamad Town', value: 'hamad_town' },
    { label: "A'ali", value: 'aali' },

    // Oman Cities
    { label: 'Muscat', value: 'muscat' },
    { label: 'Salalah', value: 'salalah' },
    { label: 'Sohar', value: 'sohar' },
    { label: 'Nizwa', value: 'nizwa' },
    { label: 'Sur', value: 'sur' },
    { label: 'Ibri', value: 'ibri' },

    // Egypt Cities
    { label: 'Cairo', value: 'cairo' },
    { label: 'Alexandria', value: 'alexandria' },
    { label: 'Giza', value: 'giza' },
    { label: 'Shubra El Kheima', value: 'shubra_el_kheima' },
    { label: 'Port Said', value: 'port_said' },
    { label: 'Suez', value: 'suez' },
    { label: 'Luxor', value: 'luxor' },
    { label: 'Aswan', value: 'aswan' },

    // Jordan Cities
    { label: 'Amman', value: 'amman' },
    { label: 'Zarqa', value: 'zarqa' },
    { label: 'Irbid', value: 'irbid' },
    { label: 'Russeifa', value: 'russeifa' },
    { label: 'Wadi as-Sir', value: 'wadi_as_sir' },

    // Lebanon Cities
    { label: 'Beirut', value: 'beirut' },
    { label: 'Tripoli', value: 'tripoli' },
    { label: 'Sidon', value: 'sidon' },
    { label: 'Tyre', value: 'tyre' },
    { label: 'Zahle', value: 'zahle' },

    // Turkey Cities
    { label: 'Istanbul', value: 'istanbul' },
    { label: 'Ankara', value: 'ankara' },
    { label: 'Izmir', value: 'izmir' },
    { label: 'Bursa', value: 'bursa' },
    { label: 'Antalya', value: 'antalya' },
    { label: 'Adana', value: 'adana' },
    { label: 'Konya', value: 'konya' },
    { label: 'Gaziantep', value: 'gaziantep' },

    // India Cities
    { label: 'Mumbai', value: 'mumbai' },
    { label: 'Delhi', value: 'delhi' },
    { label: 'Bangalore', value: 'bangalore' },
    { label: 'Hyderabad', value: 'hyderabad' },
    { label: 'Chennai', value: 'chennai' },
    { label: 'Kolkata', value: 'kolkata' },
    { label: 'Pune', value: 'pune' },
    { label: 'Ahmedabad', value: 'ahmedabad' },
    { label: 'Jaipur', value: 'jaipur' },
    { label: 'Surat', value: 'surat' },

    // Pakistan Cities
    { label: 'Karachi', value: 'karachi' },
    { label: 'Lahore', value: 'lahore' },
    { label: 'Islamabad', value: 'islamabad' },
    { label: 'Rawalpindi', value: 'rawalpindi' },
    { label: 'Faisalabad', value: 'faisalabad' },
    { label: 'Multan', value: 'multan' },
    { label: 'Peshawar', value: 'peshawar' },
    { label: 'Quetta', value: 'quetta' },

    // Bangladesh Cities
    { label: 'Dhaka', value: 'dhaka' },
    { label: 'Chittagong', value: 'chittagong' },
    { label: 'Sylhet', value: 'sylhet' },
    { label: 'Rajshahi', value: 'rajshahi' },
    { label: 'Khulna', value: 'khulna' },
    { label: 'Barisal', value: 'barisal' },

    // Philippines Cities
    { label: 'Manila', value: 'manila' },
    { label: 'Quezon City', value: 'quezon_city' },
    { label: 'Cebu City', value: 'cebu_city' },
    { label: 'Davao City', value: 'davao_city' },
    { label: 'Makati', value: 'makati' },
    { label: 'Taguig', value: 'taguig' },

    // Singapore
    { label: 'Singapore', value: 'singapore' },

    // Malaysia Cities
    { label: 'Kuala Lumpur', value: 'kuala_lumpur' },
    { label: 'George Town', value: 'george_town' },
    { label: 'Ipoh', value: 'ipoh' },
    { label: 'Shah Alam', value: 'shah_alam' },
    { label: 'Petaling Jaya', value: 'petaling_jaya' },
    { label: 'Klang', value: 'klang' },

    // Thailand Cities
    { label: 'Bangkok', value: 'bangkok' },
    { label: 'Chiang Mai', value: 'chiang_mai' },
    { label: 'Pattaya', value: 'pattaya' },
    { label: 'Phuket', value: 'phuket' },
    { label: 'Hat Yai', value: 'hat_yai' },

    // Indonesia Cities
    { label: 'Jakarta', value: 'jakarta' },
    { label: 'Surabaya', value: 'surabaya' },
    { label: 'Bandung', value: 'bandung' },
    { label: 'Medan', value: 'medan' },
    { label: 'Semarang', value: 'semarang' },
    { label: 'Makassar', value: 'makassar' },

    // Vietnam Cities
    { label: 'Ho Chi Minh City', value: 'ho_chi_minh_city' },
    { label: 'Hanoi', value: 'hanoi' },
    { label: 'Da Nang', value: 'da_nang' },
    { label: 'Hai Phong', value: 'hai_phong' },
    { label: 'Can Tho', value: 'can_tho' },

    // Other Major Cities
    { label: 'London', value: 'london' },
    { label: 'New York', value: 'new_york' },
    { label: 'Los Angeles', value: 'los_angeles' },
    { label: 'Toronto', value: 'toronto' },
    { label: 'Sydney', value: 'sydney' },
    { label: 'Melbourne', value: 'melbourne' },
    { label: 'Paris', value: 'paris' },
    { label: 'Berlin', value: 'berlin' },
    { label: 'Amsterdam', value: 'amsterdam' },
    { label: 'Zurich', value: 'zurich' },
    { label: 'Tokyo', value: 'tokyo' },
    { label: 'Seoul', value: 'seoul' },
    { label: 'Hong Kong', value: 'hong_kong' },
    { label: 'Shanghai', value: 'shanghai' },
    { label: 'Beijing', value: 'beijing' },
    { label: 'Other', value: 'other' },
  ];

  // Countries options based on backend enum
  countriesForPreferences = [
    // Middle East & Gulf Countries
    { label: 'Saudi Arabia', value: 'saudi_arabia' },
    { label: 'United Arab Emirates', value: 'uae' },
    { label: 'Qatar', value: 'qatar' },
    { label: 'Kuwait', value: 'kuwait' },
    { label: 'Bahrain', value: 'bahrain' },
    { label: 'Oman', value: 'oman' },
    { label: 'Yemen', value: 'yemen' },
    { label: 'Lebanon', value: 'lebanon' },
    { label: 'Jordan', value: 'jordan' },
    { label: 'Syria', value: 'syria' },
    { label: 'Iraq', value: 'iraq' },
    { label: 'Iran', value: 'iran' },
    { label: 'Turkey', value: 'turkey' },
    { label: 'Israel', value: 'israel' },
    { label: 'Palestine', value: 'palestine' },

    // North Africa
    { label: 'Egypt', value: 'egypt' },
    { label: 'Libya', value: 'libya' },
    { label: 'Tunisia', value: 'tunisia' },
    { label: 'Algeria', value: 'algeria' },
    { label: 'Morocco', value: 'morocco' },
    { label: 'Sudan', value: 'sudan' },
    { label: 'South Sudan', value: 'south_sudan' },

    // South Asia
    { label: 'India', value: 'india' },
    { label: 'Pakistan', value: 'pakistan' },
    { label: 'Bangladesh', value: 'bangladesh' },
    { label: 'Sri Lanka', value: 'sri_lanka' },
    { label: 'Nepal', value: 'nepal' },
    { label: 'Bhutan', value: 'bhutan' },
    { label: 'Maldives', value: 'maldives' },
    { label: 'Afghanistan', value: 'afghanistan' },

    // Southeast Asia
    { label: 'Thailand', value: 'thailand' },
    { label: 'Vietnam', value: 'vietnam' },
    { label: 'Indonesia', value: 'indonesia' },
    { label: 'Malaysia', value: 'malaysia' },
    { label: 'Singapore', value: 'singapore' },
    { label: 'Philippines', value: 'philippines' },
    { label: 'Cambodia', value: 'cambodia' },
    { label: 'Laos', value: 'laos' },
    { label: 'Myanmar', value: 'myanmar' },
    { label: 'Brunei', value: 'brunei' },

    // East Asia
    { label: 'China', value: 'china' },
    { label: 'Japan', value: 'japan' },
    { label: 'South Korea', value: 'south_korea' },
    { label: 'North Korea', value: 'north_korea' },
    { label: 'Mongolia', value: 'mongolia' },
    { label: 'Taiwan', value: 'taiwan' },
    { label: 'Hong Kong', value: 'hong_kong' },
    { label: 'Macau', value: 'macau' },

    // Europe - Western
    { label: 'United Kingdom', value: 'united_kingdom' },
    { label: 'Ireland', value: 'ireland' },
    { label: 'France', value: 'france' },
    { label: 'Germany', value: 'germany' },
    { label: 'Italy', value: 'italy' },
    { label: 'Spain', value: 'spain' },
    { label: 'Portugal', value: 'portugal' },
    { label: 'Netherlands', value: 'netherlands' },
    { label: 'Belgium', value: 'belgium' },
    { label: 'Switzerland', value: 'switzerland' },
    { label: 'Austria', value: 'austria' },
    { label: 'Luxembourg', value: 'luxembourg' },
    { label: 'Monaco', value: 'monaco' },
    { label: 'Liechtenstein', value: 'liechtenstein' },
    { label: 'Andorra', value: 'andorra' },
    { label: 'San Marino', value: 'san_marino' },
    { label: 'Vatican City', value: 'vatican_city' },

    // Europe - Northern
    { label: 'Norway', value: 'norway' },
    { label: 'Sweden', value: 'sweden' },
    { label: 'Denmark', value: 'denmark' },
    { label: 'Finland', value: 'finland' },
    { label: 'Iceland', value: 'iceland' },

    // Europe - Eastern
    { label: 'Russia', value: 'russia' },
    { label: 'Poland', value: 'poland' },
    { label: 'Czech Republic', value: 'czech_republic' },
    { label: 'Slovakia', value: 'slovakia' },
    { label: 'Hungary', value: 'hungary' },
    { label: 'Romania', value: 'romania' },
    { label: 'Bulgaria', value: 'bulgaria' },
    { label: 'Croatia', value: 'croatia' },
    { label: 'Slovenia', value: 'slovenia' },
    { label: 'Serbia', value: 'serbia' },
    { label: 'Bosnia and Herzegovina', value: 'bosnia_and_herzegovina' },
    { label: 'Montenegro', value: 'montenegro' },
    { label: 'North Macedonia', value: 'north_macedonia' },
    { label: 'Albania', value: 'albania' },
    { label: 'Kosovo', value: 'kosovo' },
    { label: 'Estonia', value: 'estonia' },
    { label: 'Latvia', value: 'latvia' },
    { label: 'Lithuania', value: 'lithuania' },
    { label: 'Belarus', value: 'belarus' },
    { label: 'Moldova', value: 'moldova' },
    { label: 'Ukraine', value: 'ukraine' },

    // Europe - Southern
    { label: 'Greece', value: 'greece' },
    { label: 'Cyprus', value: 'cyprus' },
    { label: 'Malta', value: 'malta' },

    // North America
    { label: 'United States', value: 'united_states' },
    { label: 'Canada', value: 'canada' },
    { label: 'Mexico', value: 'mexico' },
    { label: 'Guatemala', value: 'guatemala' },
    { label: 'Belize', value: 'belize' },
    { label: 'El Salvador', value: 'el_salvador' },
    { label: 'Honduras', value: 'honduras' },
    { label: 'Nicaragua', value: 'nicaragua' },
    { label: 'Costa Rica', value: 'costa_rica' },
    { label: 'Panama', value: 'panama' },

    // Caribbean
    { label: 'Cuba', value: 'cuba' },
    { label: 'Jamaica', value: 'jamaica' },
    { label: 'Haiti', value: 'haiti' },
    { label: 'Dominican Republic', value: 'dominican_republic' },
    { label: 'Puerto Rico', value: 'puerto_rico' },
    { label: 'Trinidad and Tobago', value: 'trinidad_and_tobago' },
    { label: 'Barbados', value: 'barbados' },

    // South America
    { label: 'Brazil', value: 'brazil' },
    { label: 'Argentina', value: 'argentina' },
    { label: 'Chile', value: 'chile' },
    { label: 'Colombia', value: 'colombia' },
    { label: 'Peru', value: 'peru' },
    { label: 'Venezuela', value: 'venezuela' },
    { label: 'Ecuador', value: 'ecuador' },
    { label: 'Bolivia', value: 'bolivia' },
    { label: 'Paraguay', value: 'paraguay' },
    { label: 'Uruguay', value: 'uruguay' },
    { label: 'Guyana', value: 'guyana' },
    { label: 'Suriname', value: 'suriname' },

    // Africa - West
    { label: 'Nigeria', value: 'nigeria' },
    { label: 'Ghana', value: 'ghana' },
    { label: 'Senegal', value: 'senegal' },
    { label: 'Mali', value: 'mali' },
    { label: 'Burkina Faso', value: 'burkina_faso' },
    { label: 'Niger', value: 'niger' },
    { label: 'Chad', value: 'chad' },
    { label: 'Cameroon', value: 'cameroon' },
    { label: "Côte d'Ivoire", value: 'cote_divoire' },
    { label: 'Liberia', value: 'liberia' },
    { label: 'Sierra Leone', value: 'sierra_leone' },
    { label: 'Guinea', value: 'guinea' },
    { label: 'Guinea-Bissau', value: 'guinea_bissau' },
    { label: 'Gambia', value: 'gambia' },
    { label: 'Cape Verde', value: 'cape_verde' },
    { label: 'São Tomé and Príncipe', value: 'sao_tome_and_principe' },
    { label: 'Equatorial Guinea', value: 'equatorial_guinea' },
    { label: 'Gabon', value: 'gabon' },
    { label: 'Congo', value: 'congo' },
    { label: 'Central African Republic', value: 'central_african_republic' },

    // Africa - East
    { label: 'Ethiopia', value: 'ethiopia' },
    { label: 'Kenya', value: 'kenya' },
    { label: 'Tanzania', value: 'tanzania' },
    { label: 'Uganda', value: 'uganda' },
    { label: 'Rwanda', value: 'rwanda' },
    { label: 'Burundi', value: 'burundi' },
    { label: 'Somalia', value: 'somalia' },
    { label: 'Djibouti', value: 'djibouti' },
    { label: 'Eritrea', value: 'eritrea' },
    { label: 'Madagascar', value: 'madagascar' },
    { label: 'Mauritius', value: 'mauritius' },
    { label: 'Seychelles', value: 'seychelles' },
    { label: 'Comoros', value: 'comoros' },
    { label: 'Malawi', value: 'malawi' },
    { label: 'Zambia', value: 'zambia' },
    { label: 'Zimbabwe', value: 'zimbabwe' },
    { label: 'Botswana', value: 'botswana' },
    { label: 'Namibia', value: 'namibia' },
    { label: 'South Africa', value: 'south_africa' },
    { label: 'Lesotho', value: 'lesotho' },
    { label: 'Eswatini', value: 'swaziland' },
    { label: 'Mozambique', value: 'mozambique' },
    { label: 'Angola', value: 'angola' },

    // Oceania
    { label: 'Australia', value: 'australia' },
    { label: 'New Zealand', value: 'new_zealand' },
    { label: 'Fiji', value: 'fiji' },
    { label: 'Papua New Guinea', value: 'papua_new_guinea' },
    { label: 'Solomon Islands', value: 'solomon_islands' },
    { label: 'Vanuatu', value: 'vanuatu' },
    { label: 'Samoa', value: 'samoa' },
    { label: 'Tonga', value: 'tonga' },
    { label: 'Kiribati', value: 'kiribati' },
    { label: 'Tuvalu', value: 'tuvalu' },
    { label: 'Nauru', value: 'nauru' },
    { label: 'Palau', value: 'palau' },
    { label: 'Marshall Islands', value: 'marshall_islands' },
    { label: 'Micronesia', value: 'micronesia' },
  ];

  // Profession options
  professions: any[] = [];
  professionsLoading = signal<boolean>(false);

  // Country options
  countries: any[] = [];

  // Language options
  languages = [
    // Major International Languages
    { label: 'English', value: 'english' },
    { label: 'Arabic', value: 'arabic' },
    { label: 'French', value: 'french' },
    { label: 'German', value: 'german' },
    { label: 'Spanish', value: 'spanish' },
    { label: 'Italian', value: 'italian' },
    { label: 'Portuguese', value: 'portuguese' },
    { label: 'Russian', value: 'russian' },
    { label: 'Chinese (Mandarin)', value: 'chinese' },
    { label: 'Japanese', value: 'japanese' },
    { label: 'Korean', value: 'korean' },

    // South Asian Languages
    { label: 'Hindi', value: 'hindi' },
    { label: 'Urdu', value: 'urdu' },
    { label: 'Bengali', value: 'bengali' },
    { label: 'Punjabi', value: 'punjabi' },
    { label: 'Tamil', value: 'tamil' },

    // Other European Languages
    { label: 'Turkish', value: 'turkish' },
    { label: 'Dutch', value: 'dutch' },
    { label: 'Swedish', value: 'swedish' },
    { label: 'Norwegian', value: 'norwegian' },
    { label: 'Danish', value: 'danish' },
    { label: 'Finnish', value: 'finnish' },
    { label: 'Polish', value: 'polish' },
    { label: 'Czech', value: 'czech' },
    { label: 'Greek', value: 'greek' },
    { label: 'Hebrew', value: 'hebrew' },

    // Southeast Asian Languages
    { label: 'Thai', value: 'thai' },
    { label: 'Vietnamese', value: 'vietnamese' },
    { label: 'Indonesian', value: 'indonesian' },
    { label: 'Malay', value: 'malay' },
    { label: 'Tagalog', value: 'tagalog' },

    // African Languages
    { label: 'Swahili', value: 'swahili' },
    { label: 'Afrikaans', value: 'afrikaans' },
  ];

  ngOnInit(): void {
    console.log('WorkerProfileComponent: Initializing...');
    this.initializeForms();
    this.loadProfessions();
    this.loadCountries();
    this.loadProfile();
  }

  // Method to force refresh profile data
  forceRefreshProfile(): void {
    console.log('WorkerProfileComponent: Force refreshing profile...');
    // Clear any cached data
    this.workerProfileService.profile.set(null);
    // Reload profile
    this.loadProfile();
  }

  ngAfterViewInit(): void {
    // Mark as initialized after view is ready
    this._isInitialized.set(true);
    // Initialize summary views (in real app, this would come from API)
    this._summaryViews.set(Math.floor(Math.random() * 100) + 10);
    // Update profile completion percentage after view is initialized
    this.updateProfileCompletionPercentage();
  }

  private initializeForms(): void {
    // Personal Information Form
    this.personalInfoForm = this.fb.group({
      first_name: ['', [Validators.required]],
      last_name: ['', [Validators.required]],
      birth_date: [''],
      gender: [''],
      phone_number: [''],
      nationality: [''],
      profession: [''],
      worker_type: [''],
      has_driver_license: [false, [Validators.required]],
      languages: [[]],
      bio: ['', [Validators.maxLength(500)]],
    });

    // Subscribe to personal info form changes
    this.personalInfoForm.valueChanges.subscribe(() => {
      setTimeout(() => this.checkFormChanges(), 0);
    });

    // Education Form
    this.educationForm = this.fb.group({
      education_records: this.fb.array([]),
    });

    // Work Experience Form
    this.workExperienceForm = this.fb.group({
      experience: [0],
      work_experiences: this.fb.array([]),
    });

    // Ensure changes to years of experience and any child records enable Save
    this.workExperienceForm.get('experience')?.valueChanges.subscribe(() => {
      setTimeout(() => this.checkFormChanges(), 0);
    });
    this.workExperienceForm.valueChanges.subscribe(() => {
      setTimeout(() => this.checkFormChanges(), 0);
    });

    // Job Preferences Form
    this.jobPreferencesForm = this.fb.group({
      desired_professional_level: [''],
      desired_job_titles: [[]],
      desired_countries: [[]],
      desired_work_type: [''],
      expected_salary: [''],
    });

    // Subscribe to job preferences form changes
    this.jobPreferencesForm.valueChanges.subscribe(() => {
      setTimeout(() => this.checkFormChanges(), 0);
    });

    // Profile Summary Form
    this.profileSummaryForm = this.fb.group({
      bio: [''],
    });

    // Subscribe to profile summary form changes
    this.profileSummaryForm.valueChanges.subscribe(() => {
      setTimeout(() => this.checkFormChanges(), 0);
    });

    // Personal Information Form
    this.personalInformationForm = this.fb.group({
      personal_information: this.fb.array([this.createPersonalInformationForm()]),
    });
  }

  private loadProfessions(): void {
    console.log('WorkerProfileComponent: Loading professions...');
    this.professionsLoading.set(true);
    this.enumService.getAllProfessions().subscribe({
      next: (response) => {
        this.professionsLoading.set(false);
        if (response.success && response.data) {
          this.professions = response.data;
          console.log('Loaded professions:', this.professions.length);

          // If profile is already loaded, update profession fields in forms
          if (this.profile() && this.profile()?.profession) {
            const professionValue = this.convertProfessionLabelToValue(
              this.profile()!.profession || ''
            );
            // Update personal information form if it exists
            const personalInfoArray = this.personalInformationForm.get(
              'personal_information'
            ) as FormArray;
            if (personalInfoArray && personalInfoArray.length > 0) {
              const firstRecord = personalInfoArray.at(0);
              if (firstRecord && firstRecord.get('profession')) {
                firstRecord.get('profession')?.setValue(professionValue, { emitEvent: false });
              }
            }
            // Update personal info form if it exists
            if (this.personalInfoForm.get('profession')) {
              this.personalInfoForm
                .get('profession')
                ?.setValue(professionValue, { emitEvent: false });
            }
          }
        }
      },
      error: (error) => {
        this.professionsLoading.set(false);
        console.error('Error loading professions:', error);
        // Fallback to empty array
        this.professions = [];
      },
    });
  }

  private loadCountries(): void {
    console.log('WorkerProfileComponent: Loading countries...');
    this.enumService.getCountries().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.countries = response.data;
          console.log('Loaded countries:', this.countries.length);
        }
      },
      error: (error) => {
        console.error('Error loading countries:', error);
        // Fallback to empty array
        this.countries = [];
      },
    });
  }

  private convertLanguageDisplayNamesToValues(
    languages: string[] | { [key: string]: string }
  ): string[] {
    if (!languages) {
      return [];
    }

    let languageArray: string[] = [];

    // Handle array format
    if (Array.isArray(languages)) {
      languageArray = languages;
    }
    // Handle object format (with proficiency levels)
    else if (typeof languages === 'object') {
      languageArray = Object.keys(languages);
    }

    const convertedLanguages = languageArray
      .map((lang) => {
        // Find the language option that matches the display name
        const languageOption = this.languages.find((option) => option.label === lang);
        const convertedValue = languageOption ? languageOption.value : lang.toLowerCase();
        console.log(`Converting language: "${lang}" -> "${convertedValue}"`);
        return convertedValue;
      })
      .filter((lang) => lang); // Remove any empty values

    console.log('Language conversion result:', convertedLanguages);
    return convertedLanguages;
  }

  private convertNationalityDisplayNameToValue(nationality: string): string {
    if (!nationality) {
      return '';
    }

    // Find the country option that matches the display name
    const countryOption = this.countries.find((option) => option.label === nationality);
    const convertedValue = countryOption
      ? countryOption.value
      : nationality.toLowerCase().replace(/\s+/g, '_');
    console.log(`Converting nationality: "${nationality}" -> "${convertedValue}"`);
    return convertedValue;
  }

  private loadProfile(): void {
    console.log('WorkerProfileComponent: Loading profile...');
    // Add cache-busting parameter to force fresh data
    const cacheBuster = `?t=${Date.now()}`;

    this.workerProfileService.getMyProfile().subscribe({
      next: (response: any) => {
        console.log('WorkerProfileComponent: Profile loaded:', response);
        if (response.data) {
          // Handle profile photo URL with cache busting
          if (response.data.profile_photo_path && !response.data.profile_photo_url) {
            response.data.profile_photo_url = `http://localhost:8000/storage/${response.data.profile_photo_path}${cacheBuster}`;
            console.log(
              'WorkerProfileComponent: Generated profile photo URL:',
              response.data.profile_photo_url
            );
          }

          this.populateForms(response.data);

          // Update completion percentage immediately after populating forms
          if (this._isInitialized()) {
            this.updateProfileCompletionPercentage();
          }
        }
      },
      error: (error: any) => {
        console.error('WorkerProfileComponent: Error loading profile:', error);

        // Handle 404 (profile not found) as a normal case for new users
        // The error interceptor wraps errors as { message: string, error: HttpErrorResponse }
        const httpError = error?.error || error;
        if (httpError?.status === 404) {
          console.log('WorkerProfileComponent: Profile not found - user needs to create profile');
          // Ensure loading state is cleared so the form displays
          this.workerProfileService.isLoading.set(false);
          // Don't show error message for 404 - this is expected for new users
          // The form will be empty and ready for the user to fill in
          return;
        }

        // For other errors, show error message
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: error?.message || httpError?.error?.message || 'Failed to load profile',
        });
      },
    });
  }

  private populateForms(profile: WorkerProfile): void {
    // Split full_name into first_name and last_name if they don't exist
    let firstName = profile.first_name || '';
    let lastName = profile.last_name || '';

    // If first_name and last_name are empty but full_name exists, split it
    if (!firstName && !lastName && profile.full_name) {
      const nameParts = profile.full_name.trim().split(' ');
      firstName = nameParts[0] || '';
      lastName = nameParts.slice(1).join(' ') || '';
    }

    // Populate personal info form
    this.personalInfoForm.patchValue({
      first_name: firstName,
      last_name: lastName,
      birth_date: profile.birth_date ? new Date(profile.birth_date) : null,
      gender: profile.gender || '',
      phone_number: profile.phone_number || '',
      nationality: this.convertNationalityDisplayNameToValue(profile.nationality || ''),
      profession: profile.profession || '',
      worker_type: profile.worker_type || '',
      has_driver_license: profile.has_driver_license || false,
      languages: this.convertLanguageDisplayNamesToValues(profile.languages || []),
      bio: profile.bio || '',
    });

    // Populate education form
    this.populateEducationForm(profile.education_records || []);

    // Populate work experience form
    this.populateWorkExperienceForm(profile.work_experiences || []);
    // Set years of experience if available
    const expControl = this.workExperienceForm.get('experience');
    if (expControl) {
      expControl.setValue(profile.experience ?? 0, { emitEvent: false });
    }

    // Populate job preferences form
    this.jobPreferencesForm.patchValue({
      desired_professional_level: profile.desired_professional_level || '',
      desired_job_titles: profile.desired_job_titles || [],
      desired_countries: profile.desired_countries || [],
      desired_work_type: profile.desired_work_type || '',
      expected_salary: profile.expected_salary || '',
    });

    // Populate profile summary form
    this.profileSummaryForm.patchValue({
      bio: profile.bio || '',
    });

    // Populate personal information form with main profile data
    console.log('Profile data for personal info:', {
      country_of_residence: profile.country_of_residence,
      nationality: profile.nationality,
      languages: profile.languages,
    });

    const personalInfo = [
      {
        first_name: profile.first_name,
        last_name: profile.last_name,
        full_name: profile.full_name,
        date_of_birth: profile.birth_date,
        gender: profile.gender,
        nationality: this.convertNationalityDisplayNameToValue(profile.nationality || ''),
        location: this.getCountryDropdownValue(profile.country_of_residence || ''),
        phone_number: profile.phone_number,
        phone_country_code: profile.phone_country_code || '+967',
        profession: this.convertProfessionLabelToValue(profile.profession || ''),
        worker_type: this.convertWorkerTypeLabelToValue(profile.worker_type || ''),
        has_driver_license: profile.has_driver_license,
        languages: this.convertLanguageDisplayNamesToValues(profile.languages || []),
      },
    ];
    this.populatePersonalInformationForm(personalInfo);

    // Profile completion percentage will be updated in ngAfterViewInit
  }

  // Helper method to convert profession label to value
  // For text input with datalist, we want to display the label if it's an enum value,
  // or the original value if it's a custom profession
  private convertProfessionLabelToValue(professionLabel: string): string {
    if (!professionLabel) return '';

    // If professions array is not loaded yet, return the original value
    // The form will be updated when professions are loaded
    if (!this.professions || this.professions.length === 0) {
      return professionLabel;
    }

    // First try to find by label (API returns labels)
    const option = this.professions.find(
      (prof) => prof.label.toLowerCase() === professionLabel.toLowerCase()
    );

    // If found by label, return the label (for display in text input)
    if (option) {
      return option.label;
    }

    // If not found by label, try by value (in case API returns value directly)
    const valueOption = this.professions.find(
      (prof) => prof.value.toLowerCase() === professionLabel.toLowerCase()
    );
    
    // If found by value, return the label for display
    if (valueOption) {
      return valueOption.label;
    }

    // If not found in enum, it's a custom profession - return as-is
    return professionLabel;
  }

  // Helper method to convert worker type label to value
  private convertWorkerTypeLabelToValue(workerTypeLabel: string): string {
    if (!workerTypeLabel) return '';

    // Find the worker type option that matches the label
    const workerTypesArray = this.workerTypes();
    const option = workerTypesArray.find(
      (wt: any) => wt.label.toLowerCase() === workerTypeLabel.toLowerCase()
    );

    // If not found by label, try by value (in case API returns value directly)
    if (!option) {
      const valueOption = workerTypesArray.find(
        (wt: any) => wt.value.toLowerCase() === workerTypeLabel.toLowerCase()
      );
      return valueOption ? valueOption.value : workerTypeLabel;
    }

    return option.value;
  }

  // Helper method to convert country name to dropdown value
  private getCountryDropdownValue(countryName: string): string {
    if (!countryName) return '';

    // Find the dropdown option that matches the country name
    const option = this.countriesForPreferences.find(
      (country) => country.label.toLowerCase() === countryName.toLowerCase()
    );

    return option ? option.value : countryName;
  }

  // Helper method to convert dropdown value to country name
  private getCountryNameFromValue(value: string): string {
    if (!value) return '';

    // Find the dropdown option with this value
    const option = this.countriesForPreferences.find((country) => country.value === value);

    return option ? option.label : value;
  }

  // Helper method to get display name for country (handles both database values and dropdown values)
  getCountryDisplayName(countryValue: string): string {
    if (!countryValue) return this.translateService.instant('worker_profile.not_specified');

    // First try to find by value (for dropdown values like 'saudi_arabia')
    let option = this.countriesForPreferences.find((country) => country.value === countryValue);

    // If not found by value, try to find by label (for database values like 'Saudi Arabia')
    if (!option) {
      option = this.countriesForPreferences.find(
        (country) => country.label.toLowerCase() === countryValue.toLowerCase()
      );
    }

    return option ? option.label : countryValue;
  }

  // Helper method to get display name for job title
  getJobTitleDisplayName(jobTitleValue: string): string {
    if (!jobTitleValue) return this.translateService.instant('worker_profile.not_specified');

    // First try to find by value (for dropdown values like 'software_engineer')
    let option = this.jobTitles.find((title) => title.value === jobTitleValue);

    // If not found by value, try to find by label
    if (!option) {
      option = this.jobTitles.find(
        (title) => title.label.toLowerCase() === jobTitleValue.toLowerCase()
      );
    }

    return option ? option.label : jobTitleValue;
  }

  // Helper method to get display name for language
  // Helper method to get language code (ISO 639-1)
  getLanguageCode(languageValue: string): string {
    if (!languageValue) return '';

    const languageCodeMap: { [key: string]: string } = {
      english: 'EN',
      arabic: 'AR',
      french: 'FR',
      german: 'DE',
      spanish: 'ES',
      italian: 'IT',
      portuguese: 'PT',
      russian: 'RU',
      chinese: 'ZH',
      japanese: 'JA',
      korean: 'KO',
      hindi: 'HI',
      urdu: 'UR',
      bengali: 'BN',
      punjabi: 'PA',
      tamil: 'TA',
      turkish: 'TR',
      dutch: 'NL',
      swedish: 'SV',
      norwegian: 'NO',
      danish: 'DA',
      finnish: 'FI',
      polish: 'PL',
      czech: 'CS',
      greek: 'EL',
      hebrew: 'HE',
      thai: 'TH',
      vietnamese: 'VI',
      indonesian: 'ID',
      malay: 'MS',
      tagalog: 'TL',
      swahili: 'SW',
      afrikaans: 'AF',
    };

    return (
      languageCodeMap[languageValue.toLowerCase()] || languageValue.substring(0, 2).toUpperCase()
    );
  }

  getLanguageDisplayName(languageValue: string): string {
    if (!languageValue) return this.translateService.instant('worker_profile.not_specified');

    // First try to find by value (for dropdown values like 'english')
    let option = this.languages.find((lang) => lang.value === languageValue);

    // If not found by value, try to find by label
    if (!option) {
      option = this.languages.find(
        (lang) => lang.label.toLowerCase() === languageValue.toLowerCase()
      );
    }

    return option ? option.label : languageValue;
  }

  // Helper method to get display name for work type
  getWorkTypeDisplayName(workTypeValue: string): string {
    if (!workTypeValue) return this.translateService.instant('worker_profile.not_specified');

    const option = this.workTypes().find((type) => type.value === workTypeValue);

    return option
      ? option.label
      : workTypeValue.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
  }

  // Helper method to get display name for professional level
  getProfessionalLevelDisplayName(levelValue: string): string {
    if (!levelValue) return this.translateService.instant('worker_profile.not_specified');

    const option = this.professionalLevels.find((level) => level.value === levelValue);

    return option
      ? option.label
      : levelValue.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
  }

  // Profile completion calculation
  getProfileCompletionPercentage(): number {
    return this._profileCompletionPercentage();
  }

  // Calculate and cache profile completion percentage
  private calculateProfileCompletionPercentage(): number {
    return calculateProfileCompletionPercentage(this.profile());
  }

  // Update profile completion percentage
  private updateProfileCompletionPercentage(): void {
    // Only update if component is initialized to avoid change detection errors
    if (!this._isInitialized()) {
      return;
    }

    // Calculate and update immediately
    const percentage = this.calculateProfileCompletionPercentage();
    this._profileCompletionPercentage.set(percentage);
  }

  // Safe method to update profile completion percentage
  private safeUpdateProfileCompletionPercentage(): void {
    if (this._isInitialized()) {
      this.updateProfileCompletionPercentage();
    }
  }

  // Section editing methods
  startEditing(section: string): void {
    this.editingSection.set(section);
    this.saveOriginalFormData(section);
    this.hasFormChanged.set(false);
    // Profile completion percentage will be updated when needed
  }

  cancelEditing(): void {
    // Simply close the dialog without reloading the page
    // The form changes are not saved, so no need to reload
    this.editingSection.set(null);
    this.hasFormChanged.set(false);
    this.originalFormData = {};
  }

  isCurrentSectionFormValid(): boolean {
    const section = this.editingSection();
    if (!section) return true;

    switch (section) {
      case 'work-experience':
        return this.workExperienceForm.valid;
      case 'education':
        return this.educationForm.valid;
      case 'job-preferences':
        return this.jobPreferencesForm.valid;
      case 'profile-summary':
        return this.profileSummaryForm.valid;
      case 'personal-information':
        return this.personalInformationForm.valid;
      default:
        return true;
    }
  }

  private saveOriginalFormData(section: string): void {
    let formData: any;
    switch (section) {
      case 'work-experience':
        formData = JSON.parse(JSON.stringify(this.workExperienceForm.value));
        break;
      case 'education':
        formData = JSON.parse(JSON.stringify(this.educationForm.value));
        break;
      case 'personal':
        formData = JSON.parse(JSON.stringify(this.personalInfoForm.value));
        break;
      case 'job-preferences':
        formData = JSON.parse(JSON.stringify(this.jobPreferencesForm.value));
        break;
      case 'profile-summary':
        formData = JSON.parse(JSON.stringify(this.profileSummaryForm.value));
        break;
      case 'personal-information':
        formData = JSON.parse(JSON.stringify(this.personalInformationForm.value));
        break;
    }
    this.originalFormData = formData;
  }

  checkFormChanges(): void {
    const currentSection = this.editingSection();
    if (!currentSection) return;

    let currentFormData: any;
    switch (currentSection) {
      case 'work-experience':
        currentFormData = this.workExperienceForm.value;
        break;
      case 'education':
        currentFormData = this.educationForm.value;
        break;
      case 'personal':
        currentFormData = this.personalInfoForm.value;
        break;
      case 'job-preferences':
        currentFormData = this.jobPreferencesForm.value;
        break;
      case 'profile-summary':
        currentFormData = this.profileSummaryForm.value;
        break;
      case 'personal-information':
        currentFormData = this.personalInformationForm.value;
        break;
    }

    const hasChanged = JSON.stringify(currentFormData) !== JSON.stringify(this.originalFormData);
    this.hasFormChanged.set(hasChanged);
  }

  saveSection(): void {
    const section = this.editingSection();
    if (!section) return;

    let updateMethod: any;
    let formData: any;

    switch (section) {
      case 'personal':
        updateMethod = this.workerProfileService.updatePersonalInformation;
        const personalData = this.personalInfoForm.value;
        formData = {
          ...personalData,
          has_driver_license: personalData.has_driver_license,
          full_name: `${personalData.first_name || ''} ${personalData.last_name || ''}`.trim(),
        };
        break;
      case 'education':
        updateMethod = this.workerProfileService.updateEducation;
        formData = {
          education_records: this.educationForm.value.education_records.map((record: any) => ({
            education_level: record.education_level,
            university: record.university,
            major: record.major,
            education_country: this.getCountryNameFromValue(record.education_country || ''),
            graduation_date: record.graduation_date
              ? record.graduation_date.toISOString().split('T')[0]
              : null,
          })),
        };
        break;
      case 'work-experience':
        updateMethod = this.workerProfileService.updateWorkExperience;
        formData = {
          experience: Number(this.workExperienceForm.value.experience ?? 0),
          work_experiences: this.workExperienceForm.value.work_experiences.map((record: any) => ({
            job_title: record.job_title,
            company_name: record.company_name,
            company_industry: record.company_industry,
            job_location: record.job_location,
            city: record.city,
            start_date: record.start_date ? record.start_date.toISOString().split('T')[0] : null,
            end_date: record.end_date ? record.end_date.toISOString().split('T')[0] : null,
            is_current_job: record.is_current_job,
            description: record.description || '',
          })),
        };
        break;
      case 'job-preferences':
        updateMethod = this.workerProfileService.updateJobPreferences;
        formData = this.jobPreferencesForm.value;
        break;
      case 'profile-summary':
        updateMethod = this.workerProfileService.updateProfileSummary;
        formData = { bio: this.profileSummaryForm.value.bio };
        break;
      case 'personal-information':
        updateMethod = this.workerProfileService.updatePersonalInformation;
        // Get the first record from the personal information array
        const personalRecord = this.personalInformationForm.value.personal_information[0];

        // Format birth_date properly (timezone-safe)
        let birthDate = null;
        console.log('Date of birth from form:', personalRecord?.date_of_birth);
        console.log('Date of birth type:', typeof personalRecord?.date_of_birth);
        console.log('Is Date instance:', personalRecord?.date_of_birth instanceof Date);

        if (personalRecord?.date_of_birth) {
          if (personalRecord.date_of_birth instanceof Date) {
            // Use timezone-safe formatting to avoid date shifting
            const year = personalRecord.date_of_birth.getFullYear();
            const month = String(personalRecord.date_of_birth.getMonth() + 1).padStart(2, '0');
            const day = String(personalRecord.date_of_birth.getDate()).padStart(2, '0');
            birthDate = `${year}-${month}-${day}`;
          } else {
            birthDate = personalRecord.date_of_birth;
          }
        }

        console.log('Formatted birth_date being sent:', birthDate);

        // Filter out empty language values and ensure they're valid
        const languages = (personalRecord?.languages || []).filter(
          (lang: string) => lang && lang.trim() !== ''
        );

        formData = {
          first_name: personalRecord?.first_name || '',
          last_name: personalRecord?.last_name || '',
          birth_date: birthDate,
          gender: personalRecord?.gender || '',
          nationality: personalRecord?.nationality || '',
          profession: personalRecord?.profession || '',
          worker_type: personalRecord?.worker_type || '',
          has_driver_license: personalRecord?.has_driver_license,
          country_of_residence: this.getCountryNameFromValue(personalRecord?.location || ''),
          phone_number: personalRecord?.phone_number || '',
          phone_country_code: personalRecord?.phone_country_code || '+967',
          languages: languages,
        };

        console.log('Personal information form data being sent:', formData);
        console.log('Original languages:', personalRecord?.languages);
        console.log('Filtered languages:', languages);
        console.log('Profession being sent:', personalRecord?.profession);
        console.log('Full personal record:', personalRecord);
        break;
      default:
        return;
    }

    updateMethod.call(this.workerProfileService, formData).subscribe({
      next: (response: any) => {
        console.log('Save section response (full):', response);
        console.log('Response success:', response?.success);
        console.log('Response data:', response?.data);
        console.log('Section being updated:', section);

        // Check if response is successful (either has success=true OR has data object)
        const isSuccess =
          response?.success === true || (response?.data && typeof response.data === 'object');

        if (isSuccess) {
          // Update only the relevant section in the profile signal (refresh just the card)
          console.log('Calling updateSectionInProfile for section:', section);
          this.updateSectionInProfile(section, response);

          // Show success toast
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: response?.message || 'Profile updated successfully',
          });

          // Close dialog after a short delay to ensure toast is visible
          setTimeout(() => {
            this.editingSection.set(null);
          }, 100);
        } else {
          console.warn('API call succeeded but response indicates failure:', response);
          this.messageService.add({
            severity: 'warn',
            summary: 'Warning',
            detail: 'Profile may not have been updated. Please check your profile.',
          });
        }
      },
      error: (error: any) => {
        console.error('Error updating profile:', error);

        // Extract the most specific error message available
        let errorMessage = 'Failed to update profile';

        if (error?.error?.message) {
          errorMessage = error.error.message;
        } else if (error?.error?.errors) {
          // Handle validation errors (Laravel returns errors object)
          const errors = error.error.errors;
          const firstErrorKey = Object.keys(errors)[0];
          if (firstErrorKey && errors[firstErrorKey]?.[0]) {
            errorMessage = errors[firstErrorKey][0];
          }
        } else if (error?.message) {
          errorMessage = error.message;
        }

        this.messageService.add({
          severity: 'error',
          summary: 'Validation Error',
          detail: errorMessage,
        });
      },
    });
  }

  // Skill management
  addSkillFromInput(inputElement: HTMLInputElement): void {
    const skill = inputElement.value.trim();
    if (skill) {
      this.addSkill(skill);
      inputElement.value = ''; // Clear the input
    }
  }

  addSkill(skill: string): void {
    if (!skill.trim()) return;

    const skillToAdd = skill.trim();
    console.log('Adding skill:', skillToAdd);

    this.workerProfileService.addSkill(skillToAdd).subscribe({
      next: (response) => {
        console.log('Add skill response (full):', response);
        console.log('Response success:', response?.success);
        console.log('Response data:', response?.data);
        console.log('Response message:', response?.message);

        // Check if response is successful (handle different response formats)
        const isSuccess = response?.success === true;

        if (isSuccess) {
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Skill added successfully',
          });

          // Update only the skills in the profile signal (refresh just the card)
          this.updateSkillsInProfile(response);
        } else {
          console.warn('API call succeeded but response indicates failure:', response);

          // Check if response has any data at all (some APIs return data even without success flag)
          if (response?.data || (response as any)?.skills || (response as any)?.keyskills) {
            console.log('Response has data, treating as success');
            this.messageService.add({
              severity: 'success',
              summary: 'Success',
              detail: 'Skill added successfully',
            });

            // Update only the skills in the profile signal (refresh just the card)
            this.updateSkillsInProfile(response);
          } else {
            this.messageService.add({
              severity: 'warn',
              summary: 'Warning',
              detail: 'Skill may not have been added. Please check your profile.',
            });

            // Fallback to full reload if no data in response
            console.log('Reloading profile after skill addition (fallback)...');
            this.loadProfile();
          }
        }
      },
      error: (error) => {
        console.error('Error adding skill:', error);
        console.error('Error status:', error?.status);
        console.error('Error message:', error?.message);
        console.error('Error response:', error?.error);

        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail:
            'Failed to add skill: ' + (error?.error?.message || error?.message || 'Unknown error'),
        });
      },
    });
  }

  removeSkill(skill: string): void {
    // Ensure we have a valid skill to remove
    if (!skill || !skill.trim()) {
      return;
    }

    // Convert the formatted skill name back to the original enum value
    const originalSkill = this.getOriginalSkillName(skill);
    console.log('Removing skill:', originalSkill, '(formatted:', skill, ')');

    this.workerProfileService.removeSkill(originalSkill).subscribe({
      next: (response) => {
        console.log('Remove skill response (full):', response);
        console.log('Response success:', response?.success);
        console.log('Response data:', response?.data);
        console.log('Response message:', response?.message);

        // Check if response is successful (handle different response formats)
        const isSuccess = response?.success === true;

        if (isSuccess) {
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Skill removed successfully',
          });

          // Update only the skills in the profile signal (refresh just the card)
          this.updateSkillsInProfile(response);
        } else {
          console.warn('API call succeeded but response indicates failure:', response);

          // Check if response has any data at all (some APIs return data even without success flag)
          if (response?.data || (response as any)?.skills || (response as any)?.keyskills) {
            console.log('Response has data, treating as success');
            this.messageService.add({
              severity: 'success',
              summary: 'Success',
              detail: 'Skill removed successfully',
            });

            // Update only the skills in the profile signal (refresh just the card)
            this.updateSkillsInProfile(response);
          } else {
            this.messageService.add({
              severity: 'warn',
              summary: 'Warning',
              detail: 'Skill may not have been removed. Please check your profile.',
            });

            // Fallback to full reload if no data in response
            console.log('Reloading profile after skill removal (fallback)...');
            this.loadProfile();
          }
        }
      },
      error: (error) => {
        console.error('Error removing skill:', error);
        console.error('Error status:', error?.status);
        console.error('Error message:', error?.message);
        console.error('Error response:', error?.error);

        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail:
            'Failed to remove skill: ' +
            (error?.error?.message || error?.message || 'Unknown error'),
        });
      },
    });
  }

  // File upload methods - This is called after confirmation
  uploadCVFile(file: File): void {
    // First upload the CV file
    this.workerProfileService.uploadCV(file).subscribe({
      next: (response) => {
        if (response.success) {
          this.loadProfile(); // Reload to get updated CV path
          this.safeUpdateProfileCompletionPercentage(); // Update cached percentage

          // Parse the CV to extract data and fill form fields
          this.parseAndFillCVData(file);

          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'CV uploaded successfully. Parsing CV data...',
          });
        }
      },
      error: (error) => {
        console.error('Error uploading CV:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to upload CV',
        });
      },
    });
  }

  /**
   * Parse CV file and fill form fields with extracted data
   */
  private parseAndFillCVData(cvFile: File): void {
    this.cvParseService.parseCV(cvFile).subscribe({
      next: (parsedData: ParsedCVData) => {
        console.log('Parsed CV data:', parsedData);
        this.fillFormsFromParsedCV(parsedData);

        this.messageService.add({
          severity: 'success',
          summary: 'CV Parsed',
          detail:
            'CV data has been extracted and form fields have been filled. Please review and save.',
          life: 5000,
        });
      },
      error: (error) => {
        console.error('Error parsing CV:', error);
        this.messageService.add({
          severity: 'warn',
          summary: 'CV Uploaded',
          detail:
            'CV uploaded successfully, but could not parse data. Please fill fields manually.',
          life: 5000,
        });
      },
    });
  }

  /**
   * Fill form fields with parsed CV data
   */
  private fillFormsFromParsedCV(data: ParsedCVData): void {
    // Fill personal info form
    if (this.personalInfoForm) {
      const personalInfoUpdates: any = {};

      if (data.first_name) personalInfoUpdates.first_name = data.first_name;
      if (data.last_name) personalInfoUpdates.last_name = data.last_name;
      if (data.phone_number) personalInfoUpdates.phone_number = data.phone_number;
      if (data.birth_date) personalInfoUpdates.birth_date = new Date(data.birth_date);
      if (data.gender) personalInfoUpdates.gender = data.gender;
      if (data.nationality) {
        // Try to find matching nationality value
        const nationalityValue = this.convertNationalityDisplayNameToValue(data.nationality);
        if (nationalityValue) personalInfoUpdates.nationality = nationalityValue;
      }
      if (data.has_driver_license !== null && data.has_driver_license !== undefined) {
        personalInfoUpdates.has_driver_license = data.has_driver_license;
      }
      if (data.languages && data.languages.length > 0) {
        personalInfoUpdates.languages = this.convertLanguageDisplayNamesToValues(data.languages);
      }
      if (data.bio) personalInfoUpdates.bio = data.bio;

      this.personalInfoForm.patchValue(personalInfoUpdates);
    }

    // Fill work experience form
    if (this.workExperienceForm && data.work_experiences && data.work_experiences.length > 0) {
      const workArray = this.workExperienceForm.get('work_experiences') as FormArray;

      // Clear existing records
      while (workArray.length > 0) {
        workArray.removeAt(0);
      }

      // Add parsed work experiences
      data.work_experiences.forEach((exp) => {
        const workForm = this.createWorkExperienceForm({
          job_title: exp.job_title,
          company_name: exp.company_name,
          company_industry: exp.company_industry || '',
          job_location: exp.job_location || '',
          city: exp.city || '',
          start_date: exp.start_date ? new Date(exp.start_date) : null,
          end_date: exp.end_date ? new Date(exp.end_date) : null,
          is_current_job: exp.is_current_job,
          description: exp.description || '',
        });
        workArray.push(workForm);
      });

      // Set years of experience if available
      if (data.experience !== null && data.experience !== undefined) {
        const expControl = this.workExperienceForm.get('experience');
        if (expControl) {
          expControl.setValue(data.experience);
        }
      }
    }

    // Fill education form
    if (this.educationForm && data.education_records && data.education_records.length > 0) {
      const eduArray = this.educationForm.get('education_records') as FormArray;

      // Clear existing records
      while (eduArray.length > 0) {
        eduArray.removeAt(0);
      }

      // Add parsed education records
      data.education_records.forEach((edu) => {
        const eduForm = this.createEducationRecordForm({
          education_level: edu.education_level,
          university: edu.university,
          major: edu.major,
          education_country: edu.education_country,
          graduation_date: edu.graduation_date ? new Date(edu.graduation_date) : null,
        });
        eduArray.push(eduForm);
      });
    }

    // Fill profile summary form
    if (this.profileSummaryForm && data.bio) {
      this.profileSummaryForm.patchValue({ bio: data.bio });
    }

    // Fill personal information form (if exists)
    if (this.personalInformationForm) {
      const personalInfoArray = this.personalInformationForm.get(
        'personal_information'
      ) as FormArray;
      if (personalInfoArray && personalInfoArray.length > 0) {
        const firstRecord = personalInfoArray.at(0);
        if (firstRecord) {
          const updates: any = {};
          if (data.first_name) updates.first_name = data.first_name;
          if (data.last_name) updates.last_name = data.last_name;
          if (data.birth_date) updates.date_of_birth = new Date(data.birth_date);
          if (data.gender) updates.gender = data.gender;
          if (data.nationality) {
            const nationalityValue = this.convertNationalityDisplayNameToValue(data.nationality);
            if (nationalityValue) updates.nationality = nationalityValue;
          }
          if (data.current_country) updates.location = data.current_country;
          if (data.phone_number) updates.phone_number = data.phone_number;
          if (data.has_driver_license !== null && data.has_driver_license !== undefined) {
            updates.has_driver_license = data.has_driver_license;
          }
          if (data.languages && data.languages.length > 0) {
            updates.languages = this.convertLanguageDisplayNamesToValues(data.languages);
          }

          firstRecord.patchValue(updates);
        }
      }
    }

    console.log('Forms filled with parsed CV data');
  }

  // Legacy method for p-fileUpload component - now shows confirmation dialog
  onCVUpload(event: any): void {
    const file = event.files[0];
    if (file) {
      // Validate file size (5MB max)
      if (file.size > 5000000) {
        this.messageService.add({
          severity: 'error',
          summary: 'File Too Large',
          detail: 'Please select a CV file smaller than 5MB',
        });
        return;
      }

      // Validate file type
      const allowedTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      ];
      const allowedExtensions = ['.pdf', '.doc', '.docx'];
      const fileName = file.name.toLowerCase();
      const hasValidExtension = allowedExtensions.some((ext) => fileName.endsWith(ext));

      if (!hasValidExtension && !allowedTypes.includes(file.type)) {
        this.messageService.add({
          severity: 'error',
          summary: 'Invalid File Type',
          detail: 'Please select a valid CV file (PDF, DOC, or DOCX)',
        });
        return;
      }

      // Store the file and show confirmation dialog
      this.selectedCVFile = file;
      this.showCVConfirmationDialog.set(true);
    }
  }

  onProfilePhotoUpload(event: any): void {
    const file = event.files[0];
    if (file) {
      this.workerProfileService.uploadProfilePhoto(file).subscribe({
        next: (response) => {
          if (response.success) {
            console.log('Photo upload response:', response);

            // Update the profile immediately with the new photo data
            // Add cache-busting parameter to force browser to reload image
            const currentProfile = this.workerProfileService.profile();
            if (currentProfile) {
              const photoUrl = response.data.profile_photo_url;
              const cacheBustedUrl = photoUrl ? `${photoUrl}?t=${Date.now()}` : null;

              const updatedProfile = {
                ...currentProfile,
                profile_photo_path: response.data.profile_photo_path,
                profile_photo_url: cacheBustedUrl || response.data.profile_photo_url,
              };
              this.workerProfileService.profile.set(updatedProfile);

              console.log('Updated profile with photo:', {
                path: response.data.profile_photo_path,
                url: cacheBustedUrl,
              });
            }

            // Update completion percentage
            this.safeUpdateProfileCompletionPercentage();

            this.messageService.add({
              severity: 'success',
              summary: 'Success',
              detail: 'Profile photo uploaded successfully',
            });
          }
        },
        error: (error) => {
          console.error('Error uploading profile photo:', error);
          console.error('Error details:', {
            status: error?.status,
            statusText: error?.statusText,
            message: error?.error?.message,
            errors: error?.error?.errors,
            fullError: error,
          });
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: error?.error?.message || 'Failed to upload profile photo',
          });
        },
      });
    }
  }

  // New method to trigger photo upload from profile icon
  triggerPhotoUpload(): void {
    if (this.photoInput) {
      this.photoInput.nativeElement.click();
    }
  }

  // New method to trigger CV upload from Update CV button
  triggerCVUpload(): void {
    if (this.cvInput) {
      this.cvInput.nativeElement.click();
    }
  }

  // New method to handle CV file selection from hidden input
  onCVFileSelected(event: any): void {
    const file = event.target.files[0];
    if (file) {
      // Validate file size (5MB max)
      if (file.size > 5000000) {
        this.messageService.add({
          severity: 'error',
          summary: 'File Too Large',
          detail: 'Please select a CV file smaller than 5MB',
        });
        event.target.value = '';
        return;
      }

      // Validate file type
      const allowedTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      ];
      const allowedExtensions = ['.pdf', '.doc', '.docx'];
      const fileName = file.name.toLowerCase();
      const hasValidExtension = allowedExtensions.some((ext) => fileName.endsWith(ext));

      if (!hasValidExtension && !allowedTypes.includes(file.type)) {
        this.messageService.add({
          severity: 'error',
          summary: 'Invalid File Type',
          detail: 'Please select a valid CV file (PDF, DOC, or DOCX)',
        });
        event.target.value = '';
        return;
      }

      // Store the file and show confirmation dialog
      this.selectedCVFile = file;
      this.showCVConfirmationDialog.set(true);
    }
  }

  // Confirm CV upload after user confirms information is correct
  confirmCVUpload(): void {
    if (this.selectedCVFile) {
      this.uploadCVFile(this.selectedCVFile);
      this.selectedCVFile = null;
      this.showCVConfirmationDialog.set(false);

      // Clear the input
      if (this.cvInput) {
        this.cvInput.nativeElement.value = '';
      }
    }
  }

  // Cancel CV upload
  cancelCVUpload(): void {
    this.selectedCVFile = null;
    this.showCVConfirmationDialog.set(false);

    // Clear the input
    if (this.cvInput) {
      this.cvInput.nativeElement.value = '';
    }
  }

  // Get selected CV file name for display
  getSelectedCVFileName(): string {
    return this.selectedCVFile?.name || '';
  }

  // Get selected CV file size for display
  getSelectedCVFileSize(): string {
    if (!this.selectedCVFile) return '';
    const sizeInMB = (this.selectedCVFile.size / (1024 * 1024)).toFixed(2);
    return `${sizeInMB} MB`;
  }

  // New method to handle file selection from hidden input
  onPhotoFileSelected(event: any): void {
    const file = event.target.files[0];
    if (file) {
      // Validate file size (2MB max)
      if (file.size > 2000000) {
        this.messageService.add({
          severity: 'error',
          summary: 'File Too Large',
          detail: 'Please select an image smaller than 2MB',
        });
        return;
      }

      // Validate file type
      if (!file.type.startsWith('image/')) {
        this.messageService.add({
          severity: 'error',
          summary: 'Invalid File Type',
          detail: 'Please select a valid image file (JPG, PNG, etc.)',
        });
        return;
      }

      // Upload the file
      this.workerProfileService.uploadProfilePhoto(file).subscribe({
        next: (response) => {
          if (response.success) {
            console.log('Photo upload response:', response);

            // Update the profile immediately with the new photo data
            // Add cache-busting parameter to force browser to reload image
            const currentProfile = this.workerProfileService.profile();
            if (currentProfile) {
              const photoUrl = response.data.profile_photo_url;
              const cacheBustedUrl = photoUrl ? `${photoUrl}?t=${Date.now()}` : null;

              const updatedProfile = {
                ...currentProfile,
                profile_photo_path: response.data.profile_photo_path,
                profile_photo_url: cacheBustedUrl || response.data.profile_photo_url,
              };
              this.workerProfileService.profile.set(updatedProfile);

              console.log('Updated profile with photo:', {
                path: response.data.profile_photo_path,
                url: cacheBustedUrl,
              });
            }

            // Update completion percentage
            this.safeUpdateProfileCompletionPercentage();

            // Also reload the profile from the server to ensure consistency
            setTimeout(() => {
              this.loadProfile();
            }, 500);

            this.messageService.add({
              severity: 'success',
              summary: 'Success',
              detail: 'Profile photo uploaded successfully',
            });
          }
        },
        error: (error) => {
          console.error('Error uploading profile photo:', error);
          console.error('Error details:', {
            status: error?.status,
            statusText: error?.statusText,
            message: error?.error?.message,
            errors: error?.error?.errors,
            fullError: error,
          });

          // Provide helpful message for permission errors
          let errorMessage = error?.error?.message || 'Failed to upload profile photo';
          if (error?.status === 403 && errorMessage.toLowerCase().includes('permission')) {
            errorMessage =
              "You don't have permission to upload photos. Please logout and login again to refresh your permissions.";
          }

          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: errorMessage,
          });
        },
      });

      // Clear the input so the same file can be selected again if needed
      event.target.value = '';
    }
  }

  // Handle image loading errors
  onImageError(event: any): void {
    const profile = this.profile();
    console.warn('Failed to load profile image. URL:', event.target?.src);
    console.warn('Current profile data:', profile);
    console.warn('Profile photo path:', profile?.profile_photo_path);
    console.warn('Profile photo URL:', profile?.profile_photo_url);

    // Try to generate a new URL from the path
    if (profile?.profile_photo_path && !profile?.profile_photo_url) {
      const newUrl = `http://localhost:8000/storage/${profile.profile_photo_path}?t=${Date.now()}`;
      console.warn('Attempting to use generated URL:', newUrl);

      // Update the profile with the new URL
      const updatedProfile = {
        ...profile,
        profile_photo_url: newUrl,
      };
      this.workerProfileService.profile.set(updatedProfile);

      // Try to reload the image
      if (event.target) {
        event.target.src = newUrl;
      }
    } else {
      // Hide the broken image element
      if (event.target) {
        event.target.style.display = 'none';
      }
    }
  }

  // Helper methods
  getFullName(): string {
    const profile = this.profile();
    if (!profile) return '';
    // Try full_name first, then combine first_name + last_name, then user.name
    return (
      profile.full_name ||
      `${profile.first_name || ''} ${profile.last_name || ''}`.trim() ||
      profile.user?.name ||
      this.translateService.instant('worker_profile.not_specified')
    );
  }

  getLocationDisplay(): string {
    const profile = this.profile();
    if (!profile) return this.translateService.instant('worker_profile.not_specified');

    const parts = [];
    if (profile.country_of_residence) parts.push(profile.country_of_residence);
    if (profile.nationality) parts.push(getNationalityLabel(profile.nationality));

    return parts.length > 0 ? parts.join(', ') : this.translateService.instant('worker_profile.not_specified');
  }

  getNationalityDisplay(): string {
    const profile = this.profile();
    if (!profile?.nationality) {
      return this.translateService.instant('worker_profile.not_specified');
    }
    return getNationalityLabel(profile.nationality);
  }

  getCurrentCountryDisplay(): string {
    const profile = this.profile();
    return profile?.country_of_residence || this.translateService.instant('worker_profile.not_specified');
  }

  getLanguagesDisplay(): string {
    const profile = this.profile();
    if (!profile?.languages) {
      return this.translateService.instant('worker_profile.not_specified');
    }

    // Handle object format with proficiency levels - extract only language names
    if (typeof profile.languages === 'object' && !Array.isArray(profile.languages)) {
      const languageEntries = Object.entries(profile.languages);
      if (languageEntries.length === 0) return this.translateService.instant('worker_profile.not_specified');

      return languageEntries
        .map(
          ([language, proficiency]) =>
            language.charAt(0).toUpperCase() + language.slice(1).toLowerCase()
        ) // Only get language names, ignore proficiency
        .join(', ');
    }

    // Handle array format
    if (Array.isArray(profile.languages) && profile.languages.length > 0) {
      return profile.languages
        .map((language) => language.charAt(0).toUpperCase() + language.slice(1).toLowerCase())
        .join(', ');
    }

    return this.translateService.instant('worker_profile.not_specified');
  }

  getWorkerTypeDisplay(): string {
    const profile = this.profile();
    if (!profile?.worker_type) return this.translateService.instant('worker_profile.not_specified');

    const workerTypesArray = this.workerTypes();
    const workerType = workerTypesArray.find((wt: any) => wt.value === profile.worker_type);
    return workerType ? workerType.label : profile.worker_type;
  }

  // Helper method to get worker type display from a value
  getWorkerTypeDisplayFromValue(workerTypeValue: string): string {
    if (!workerTypeValue) return this.translateService.instant('worker_profile.not_specified');

    // First try to find by value
    const workerTypesArray = this.workerTypes();
    const workerType = workerTypesArray.find((wt: any) => wt.value === workerTypeValue);
    if (workerType) return workerType.label;

    // If not found by value, try by label (in case it's already a label)
    const labelOption = workerTypesArray.find(
      (wt: any) => wt.label.toLowerCase() === workerTypeValue.toLowerCase()
    );
    return labelOption ? labelOption.label : workerTypeValue;
  }

  // Helper method to get profession display from a value
  getProfessionDisplayFromValue(professionValue: string): string {
    if (!professionValue) return this.translateService.instant('worker_profile.not_specified');

    // First try to find by value
    const profession = this.professions.find((prof) => prof.value === professionValue);
    if (profession) return profession.label;

    // If not found by value, try by label (in case it's already a label)
    const labelOption = this.professions.find(
      (prof) => prof.label.toLowerCase() === professionValue.toLowerCase()
    );
    if (labelOption) return labelOption.label;

    // Fallback to formatting the value
    return this.formatProfessionLabel(professionValue);
  }

  // Display methods for work experience enum values
  getJobTitleDisplay(jobTitle: string): string {
    if (!jobTitle) return this.translateService.instant('worker_profile.not_specified');

    const jobTitleOption = this.jobTitles.find((option) => option.value === jobTitle);
    return jobTitleOption ? jobTitleOption.label : this.formatEnumValue(jobTitle);
  }

  getIndustryDisplay(industry: string): string {
    if (!industry) return this.translateService.instant('worker_profile.not_specified');

    const industryOption = this.industries.find((option) => option.value === industry);
    return industryOption ? industryOption.label : this.formatEnumValue(industry);
  }

  getCityDisplay(city: string): string {
    if (!city) return this.translateService.instant('worker_profile.not_specified');

    const cityOption = this.cities.find((option) => option.value === city);
    return cityOption ? cityOption.label : this.formatEnumValue(city);
  }

  getCountryDisplay(country: string): string {
    if (!country) return this.translateService.instant('worker_profile.not_specified');

    const countryOption = this.countriesForPreferences.find((option) => option.value === country);
    return countryOption ? countryOption.label : this.formatEnumValue(country);
  }

  // Helper method to format enum values to human-readable format
  private formatEnumValue(value: string): string {
    if (!value) return '';

    return value
      .split('_')
      .map((word) => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
      .join(' ');
  }

  getExperienceDisplay(): string {
    const profile = this.profile();
    if (!profile || !profile.experience || profile.experience === 0) {
      return this.translateService.instant('worker_profile.no_experience');
    }

    const years = profile.experience;
    const yearLabel = years === 1 
      ? this.translateService.instant('worker_profile.year')
      : this.translateService.instant('worker_profile.years');
    return `${years} ${yearLabel}`;
  }

  getCVHeadline(): string {
    const profile = this.profile();
    if (!profile) return this.translateService.instant('worker_profile.complete_profile_headline');

    const experience = this.getExperienceDisplay();
    const profession = this.getProfessionDisplay();
    const location = profile.country_of_residence || this.translateService.instant('worker_profile.available_for_remote_work');
    const professionalWith = this.translateService.instant('worker_profile.professional_with');
    const inLocation = this.translateService.instant('worker_profile.in_location');

    return `${experience} ${professionalWith} ${profession} ${inLocation} ${location}`;
  }

  toggleEmployerView(): void {
    this.showEmployerView.set(!this.showEmployerView());
  }

  // Helper methods for template safety
  hasSkills(): boolean {
    const profile = this.profile();
    return (
      !!(profile?.skills && profile.skills.length > 0) ||
      !!(profile?.keyskills && profile.keyskills.length > 0)
    );
  }

  getSkills(): string[] {
    const profile = this.profile();
    const skills = profile?.skills || profile?.keyskills || [];
    return skills.map((skill) => this.formatSkillName(skill));
  }

  // Transform skill enum values to human-readable names
  private formatSkillName(skill: string): string {
    const skillNameMap: { [key: string]: string } = {
      // Programming Languages
      c_sharp: 'C#',
      cpp: 'C++',
      c: 'C',
      javascript: 'JavaScript',
      typescript: 'TypeScript',
      python: 'Python',
      java: 'Java',
      php: 'PHP',
      ruby: 'Ruby',
      go: 'Go',
      rust: 'Rust',
      swift: 'Swift',
      kotlin: 'Kotlin',
      scala: 'Scala',
      r: 'R',
      matlab: 'MATLAB',
      perl: 'Perl',
      haskell: 'Haskell',
      clojure: 'Clojure',
      erlang: 'Erlang',
      elixir: 'Elixir',
      dart: 'Dart',
      lua: 'Lua',
      powershell: 'PowerShell',
      bash: 'Bash',
      sql: 'SQL',

      // Frameworks & Libraries
      laravel: 'Laravel',
      asp_net: 'ASP.NET',
      dotnet: '.NET',
      spring: 'Spring',
      django: 'Django',
      flask: 'Flask',
      rails: 'Ruby on Rails',
      express: 'Express.js',
      node_js: 'Node.js',
      react: 'React',
      angular: 'Angular',
      vue: 'Vue.js',
      ember: 'Ember.js',
      backbone: 'Backbone.js',
      jquery: 'jQuery',
      bootstrap: 'Bootstrap',
      tailwind: 'Tailwind CSS',
      sass: 'Sass',
      less: 'Less',
      webpack: 'Webpack',
      vite: 'Vite',
      next_js: 'Next.js',
      nuxt_js: 'Nuxt.js',
      gatsby: 'Gatsby',

      // Databases
      mysql: 'MySQL',
      postgresql: 'PostgreSQL',
      mongodb: 'MongoDB',
      redis: 'Redis',
      elasticsearch: 'Elasticsearch',
      oracle: 'Oracle',
      sqlite: 'SQLite',
      mariadb: 'MariaDB',
      cassandra: 'Cassandra',
      dynamodb: 'DynamoDB',
      firebase: 'Firebase',

      // Cloud & DevOps
      aws: 'AWS',
      azure: 'Azure',
      gcp: 'Google Cloud',
      docker: 'Docker',
      kubernetes: 'Kubernetes',
      jenkins: 'Jenkins',
      gitlab: 'GitLab',
      github: 'GitHub',
      terraform: 'Terraform',
      ansible: 'Ansible',
      chef: 'Chef',
      puppet: 'Puppet',

      // Mobile Development
      react_native: 'React Native',
      flutter: 'Flutter',
      xamarin: 'Xamarin',
      ionic: 'Ionic',
      cordova: 'Cordova',
      phonegap: 'PhoneGap',

      // Other Technologies
      git: 'Git',
      linux: 'Linux',
      windows: 'Windows',
      macos: 'macOS',
      android: 'Android',
      ios: 'iOS',
      html: 'HTML',
      css: 'CSS',
      xml: 'XML',
      json: 'JSON',
      yaml: 'YAML',
      rest: 'REST',
      graphql: 'GraphQL',
      soap: 'SOAP',
      microservices: 'Microservices',
      api: 'API Development',
      websockets: 'WebSockets',
      jwt: 'JWT',
      oauth: 'OAuth',
      ssl: 'SSL/TLS',
      tcp: 'TCP/IP',
      http: 'HTTP/HTTPS',
    };

    // Return formatted name if found, otherwise return the original with basic formatting
    if (skillNameMap[skill.toLowerCase()]) {
      return skillNameMap[skill.toLowerCase()];
    }

    // Basic formatting for unknown skills (convert underscores to spaces and capitalize)
    return skill
      .split('_')
      .map((word) => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
      .join(' ');
  }

  // Convert formatted skill name back to original enum value
  private getOriginalSkillName(formattedSkill: string): string {
    const reverseSkillNameMap: { [key: string]: string } = {
      // Programming Languages
      'C#': 'c_sharp',
      'C++': 'cpp',
      C: 'c',
      JavaScript: 'javascript',
      TypeScript: 'typescript',
      Python: 'python',
      Java: 'java',
      PHP: 'php',
      Ruby: 'ruby',
      Go: 'go',
      Rust: 'rust',
      Swift: 'swift',
      Kotlin: 'kotlin',
      Scala: 'scala',
      R: 'r',
      MATLAB: 'matlab',
      Perl: 'perl',
      Haskell: 'haskell',
      Clojure: 'clojure',
      Erlang: 'erlang',
      Elixir: 'elixir',
      Dart: 'dart',
      Lua: 'lua',
      PowerShell: 'powershell',
      Bash: 'bash',
      SQL: 'sql',

      // Frameworks & Libraries
      Laravel: 'laravel',
      'ASP.NET': 'asp_net',
      '.NET': 'dotnet',
      Spring: 'spring',
      Django: 'django',
      Flask: 'flask',
      'Ruby on Rails': 'rails',
      'Express.js': 'express',
      'Node.js': 'node_js',
      React: 'react',
      Angular: 'angular',
      'Vue.js': 'vue',
      'Ember.js': 'ember',
      'Backbone.js': 'backbone',
      jQuery: 'jquery',
      Bootstrap: 'bootstrap',
      'Tailwind CSS': 'tailwind',
      Sass: 'sass',
      Less: 'less',
      Webpack: 'webpack',
      Vite: 'vite',
      'Next.js': 'next_js',
      'Nuxt.js': 'nuxt_js',
      Gatsby: 'gatsby',

      // Databases
      MySQL: 'mysql',
      PostgreSQL: 'postgresql',
      MongoDB: 'mongodb',
      Redis: 'redis',
      Elasticsearch: 'elasticsearch',
      Oracle: 'oracle',
      SQLite: 'sqlite',
      MariaDB: 'mariadb',
      Cassandra: 'cassandra',
      DynamoDB: 'dynamodb',
      Firebase: 'firebase',

      // Cloud & DevOps
      AWS: 'aws',
      Azure: 'azure',
      'Google Cloud': 'gcp',
      Docker: 'docker',
      Kubernetes: 'kubernetes',
      Jenkins: 'jenkins',
      GitLab: 'gitlab',
      GitHub: 'github',
      Terraform: 'terraform',
      Ansible: 'ansible',
      Chef: 'chef',
      Puppet: 'puppet',

      // Mobile Development
      'React Native': 'react_native',
      Flutter: 'flutter',
      Xamarin: 'xamarin',
      Ionic: 'ionic',
      Cordova: 'cordova',
      PhoneGap: 'phonegap',

      // Other Technologies
      Git: 'git',
      Linux: 'linux',
      Windows: 'windows',
      macOS: 'macos',
      Android: 'android',
      iOS: 'ios',
      HTML: 'html',
      CSS: 'css',
      XML: 'xml',
      JSON: 'json',
      YAML: 'yaml',
      REST: 'rest',
      GraphQL: 'graphql',
      SOAP: 'soap',
      Microservices: 'microservices',
      'API Development': 'api',
      WebSockets: 'websockets',
      JWT: 'jwt',
      OAuth: 'oauth',
      'SSL/TLS': 'ssl',
      'TCP/IP': 'tcp',
      'HTTP/HTTPS': 'http',
    };

    // Return original enum value if found, otherwise convert back to underscore format
    if (reverseSkillNameMap[formattedSkill]) {
      return reverseSkillNameMap[formattedSkill];
    }

    // Convert back to underscore format for unknown skills
    return formattedSkill
      .split(' ')
      .map((word) => word.toLowerCase())
      .join('_');
  }

  // Update only the relevant section in the profile signal (refresh just the card)
  private updateSectionInProfile(section: string, response: any): void {
    console.log('Updating section in profile signal:', section);
    console.log('Current profile before update:', this.profile());
    console.log('Response data for section update:', response.data);

    const currentProfile = this.profile();
    if (currentProfile) {
      let updatedProfile = { ...currentProfile };

      // Update specific section based on the section type
      switch (section) {
        case 'personal':
          updatedProfile = {
            ...currentProfile,
            first_name: response.data.first_name || currentProfile.first_name,
            last_name: response.data.last_name || currentProfile.last_name,
            birth_date: response.data.birth_date || currentProfile.birth_date,
            gender: response.data.gender || currentProfile.gender,
            phone_number: response.data.phone_number || currentProfile.phone_number,
            nationality: response.data.nationality || currentProfile.nationality,
            has_driver_license:
              response.data.has_driver_license !== undefined
                ? response.data.has_driver_license
                : currentProfile.has_driver_license,
            bio: response.data.bio || currentProfile.bio,
          };
          break;

        case 'work-experience':
          console.log('Updating work experience with data:', response.data.work_experiences);
          updatedProfile = {
            ...currentProfile,
            work_experiences: response.data.work_experiences || currentProfile.work_experiences,
            experience: response.data.experience ?? currentProfile.experience,
          };
          break;

        case 'education':
          console.log('Updating education with data:', response.data.education_records);
          updatedProfile = {
            ...currentProfile,
            education_records: response.data.education_records || currentProfile.education_records,
          };
          break;

        case 'job-preferences':
          updatedProfile = {
            ...currentProfile,
            desired_professional_level:
              response.data.desired_professional_level || currentProfile.desired_professional_level,
            desired_job_titles:
              response.data.desired_job_titles || currentProfile.desired_job_titles,
            desired_countries: response.data.desired_countries || currentProfile.desired_countries,
            desired_work_type: response.data.desired_work_type || currentProfile.desired_work_type,
            expected_salary: response.data.expected_salary || currentProfile.expected_salary,
          };
          break;

        case 'profile-summary':
          updatedProfile = {
            ...currentProfile,
            bio: response.data.bio || currentProfile.bio,
          };
          break;

        case 'personal-information':
          console.log('Personal information response data:', response.data);
          console.log('Response country_of_residence:', response.data.country_of_residence);
          console.log('Current profile before update:', {
            first_name: currentProfile.first_name,
            last_name: currentProfile.last_name,
            country_of_residence: currentProfile.country_of_residence,
            languages: currentProfile.languages,
          });

          updatedProfile = {
            ...currentProfile,
            first_name: response.data.first_name || currentProfile.first_name,
            last_name: response.data.last_name || currentProfile.last_name,
            full_name: response.data.full_name || currentProfile.full_name,
            birth_date: response.data.birth_date || currentProfile.birth_date,
            country_of_residence:
              response.data.country_of_residence || currentProfile.country_of_residence,
            gender: response.data.gender || currentProfile.gender,
            phone_number: response.data.phone_number || currentProfile.phone_number,
            phone_country_code:
              response.data.phone_country_code || currentProfile.phone_country_code,
            nationality: response.data.nationality || currentProfile.nationality,
            worker_type: response.data.worker_type || currentProfile.worker_type,
            has_driver_license:
              response.data.has_driver_license !== undefined
                ? response.data.has_driver_license
                : currentProfile.has_driver_license,
            languages: response.data.languages || currentProfile.languages,
          };

          console.log('Updated profile after merge:', {
            first_name: updatedProfile.first_name,
            last_name: updatedProfile.last_name,
            country_of_residence: updatedProfile.country_of_residence,
            languages: updatedProfile.languages,
          });
          break;

        default:
          console.warn('Unknown section for update:', section);
          this.loadProfile(); // Fallback to full reload
          return;
      }

      console.log('Updated profile:', updatedProfile);

      // Update the profile signal
      this.workerProfileService.profile.set(updatedProfile);

      // Update completion percentage
      this.safeUpdateProfileCompletionPercentage();

      console.log('Section updated in profile signal:', section);
      console.log('Profile after update:', this.profile());

      // Force change detection to ensure UI updates
      this.cdr.markForCheck();
      this.cdr.detectChanges();
    } else {
      console.warn('No current profile found, falling back to full reload');
      this.loadProfile();
    }
  }

  // Update only the skills in the profile signal (refresh just the card)
  private updateSkillsInProfile(response: any): void {
    console.log('Updating skills in profile signal...');

    const currentProfile = this.profile();
    if (currentProfile) {
      // Extract skills from response (handle different response formats)
      const newSkills =
        response?.data?.skills ||
        response?.data?.keyskills ||
        (response as any)?.skills ||
        (response as any)?.keyskills ||
        [];

      console.log('New skills from response:', newSkills);

      // Update only the skills fields in the profile
      const updatedProfile = {
        ...currentProfile,
        skills: newSkills,
        keyskills: newSkills,
      };

      // Update the profile signal
      this.workerProfileService.profile.set(updatedProfile);

      // Update completion percentage
      this.safeUpdateProfileCompletionPercentage();

      console.log('Skills updated in profile signal:', newSkills);

      // Force change detection to ensure UI updates
      this.refreshSkillsDisplay();
    } else {
      console.warn('No current profile found, falling back to full reload');
      this.loadProfile();
    }
  }

  // Force refresh skills display
  private refreshSkillsDisplay(): void {
    // Force immediate change detection
    this.cdr.markForCheck();
    this.cdr.detectChanges();

    // Additional force refresh using Angular's tick mechanism
    setTimeout(() => {
      this.cdr.detectChanges();
    }, 0);

    // Force another refresh after a small delay to ensure all updates are processed
    setTimeout(() => {
      this.cdr.markForCheck();
      this.cdr.detectChanges();
    }, 100);
  }

  // Force complete component refresh
  private forceComponentRefresh(): void {
    // Mark all components for check and trigger change detection
    this.cdr.markForCheck();
    this.cdr.detectChanges();

    // Also trigger a microtask to ensure all updates are processed
    setTimeout(() => {
      this.cdr.detectChanges();
    }, 0);
  }

  hasDesiredJobTitles(): boolean {
    const profile = this.profile();
    return !!(profile?.desired_job_titles && profile.desired_job_titles.length > 0);
  }

  hasDesiredCountries(): boolean {
    const profile = this.profile();
    return !!(profile?.desired_countries && profile.desired_countries.length > 0);
  }

  hasExperience(): boolean {
    const profile = this.profile();
    return !!(profile?.experience && profile.experience > 0);
  }

  // Education Records Management
  get educationRecordsArray(): FormArray {
    return this.educationForm.get('education_records') as FormArray;
  }

  private populateEducationForm(educationRecords: any[]): void {
    const educationArray = this.educationForm.get('education_records') as FormArray;
    educationArray.clear();

    if (educationRecords && educationRecords.length > 0) {
      educationRecords.forEach((record) => {
        educationArray.push(this.createEducationRecordForm(record));
      });
    } else {
      // Add one empty record if none exist
      educationArray.push(this.createEducationRecordForm());
    }
  }

  private createEducationRecordForm(record: any = {}): FormGroup {
    const form = this.fb.group({
      education_level: [record.education_level || '', Validators.required],
      university: [record.university || '', Validators.required],
      major: [record.major || '', Validators.required],
      education_country: [
        this.getCountryDropdownValue(record.education_country || ''),
        Validators.required,
      ],
      graduation_date: [
        record.graduation_date ? new Date(record.graduation_date) : null,
        [Validators.required, this.graduationDateValidator],
      ],
    });

    // Subscribe to all form value changes to detect modifications
    form.valueChanges.subscribe(() => {
      setTimeout(() => this.checkFormChanges(), 0);
    });

    return form;
  }

  // Custom validator for graduation date
  private graduationDateValidator(control: any): { [key: string]: any } | null {
    if (!control.value) {
      return null; // Let required validator handle empty values
    }

    const selectedDate = new Date(control.value);
    const today = new Date();
    today.setHours(0, 0, 0, 0); // Reset time to compare only dates

    if (selectedDate > today) {
      return { futureDate: { value: control.value } };
    }

    return null;
  }

  addEducationRecord(): void {
    const educationArray = this.educationForm.get('education_records') as FormArray;
    educationArray.push(this.createEducationRecordForm());
    setTimeout(() => this.checkFormChanges(), 0);
  }

  removeEducationRecord(index: number): void {
    const educationArray = this.educationForm.get('education_records') as FormArray;
    if (educationArray.length > 1) {
      educationArray.removeAt(index);
      setTimeout(() => this.checkFormChanges(), 0);
    }
  }

  // Updated education display methods
  getEducationDisplay(): string {
    const profile = this.profile();
    if (!profile) return this.translateService.instant('worker_profile.not_specified');

    // Try education_records first
    if (profile.education_records && profile.education_records.length > 0) {
      const highestEducation = profile.education_records.reduce((highest: any, current: any) => {
        const levels = ['high_school', 'diploma', 'bachelor', 'masters', 'doctorate'];
        const currentIndex = levels.indexOf(current.education_level);
        const highestIndex = levels.indexOf(highest.education_level);
        return currentIndex > highestIndex ? current : highest;
      });

      return `${highestEducation.education_level.replace('_', ' ')} in ${highestEducation.major}`;
    }

    // Fallback to legacy education field
    if (profile.education) return profile.education;

    // Try to build from legacy parts
    const parts = [];
    if (profile.highest_education) parts.push(profile.highest_education);
    if (profile.course) parts.push(profile.course);
    if (profile.specialization) parts.push(profile.specialization);

    return parts.length > 0 ? parts.join(' in ') : this.translateService.instant('worker_profile.not_specified');
  }

  getProfessionDisplay(): string {
    const profile = this.profile();
    if (!profile) return this.translateService.instant('worker_profile.not_specified');

    // Return profession if available
    if (profile.profession) {
      // Format the profession enum value to be human-readable
      return this.formatProfessionLabel(profile.profession);
    }

    // Fallback to education display if profession is not set
    return this.getEducationDisplay();
  }

  /**
   * Format profession enum value to human-readable label
   */
  private formatProfessionLabel(profession: string): string {
    // Convert snake_case to Title Case
    return profession
      .split('_')
      .map((word) => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
      .join(' ');
  }

  hasEducationRecords(): boolean {
    const profile = this.profile();
    return !!(profile?.education_records && profile.education_records.length > 0);
  }

  getEducationRecords(): any[] {
    const profile = this.profile();
    return profile?.education_records || [];
  }

  // Work Experience Records Management
  hasWorkExperienceRecords(): boolean {
    const profile = this.profile();
    return !!(profile?.work_experiences && profile.work_experiences.length > 0);
  }

  getWorkExperienceRecords(): any[] {
    const profile = this.profile();
    return profile?.work_experiences || [];
  }

  getWorkExperienceDuration(record: any): string {
    if (!record.start_date) return this.translateService.instant('worker_profile.not_specified');

    const startDate = new Date(record.start_date);
    const endDate = record.end_date ? new Date(record.end_date) : new Date();

    const years = endDate.getFullYear() - startDate.getFullYear();
    const months = endDate.getMonth() - startDate.getMonth();

    let duration = '';
    if (years > 0) {
      duration += years === 1 ? '1 year' : `${years} years`;
    }
    if (months > 0) {
      if (duration) duration += ' ';
      duration += months === 1 ? '1 month' : `${months} months`;
    }

    return duration || 'Less than 1 month';
  }

  // Work Experience Form Management
  get workExperienceArray(): FormArray {
    return this.workExperienceForm.get('work_experiences') as FormArray;
  }

  private populateWorkExperienceForm(workExperiences: any[]): void {
    const workArray = this.workExperienceForm.get('work_experiences') as FormArray;
    workArray.clear();

    if (workExperiences && workExperiences.length > 0) {
      workExperiences.forEach((record) => {
        workArray.push(this.createWorkExperienceForm(record));
      });
    } else {
      // Add one empty record if none exist
      workArray.push(this.createWorkExperienceForm());
    }
  }

  private createWorkExperienceForm(record: any = {}): FormGroup {
    const form = this.fb.group({
      job_title: [record.job_title || '', Validators.required],
      company_name: [record.company_name || '', Validators.required],
      company_industry: [record.company_industry || '', Validators.required],
      job_location: [record.job_location || '', Validators.required],
      city: [record.city || '', Validators.required],
      start_date: [record.start_date ? new Date(record.start_date) : null, Validators.required],
      end_date: [record.end_date ? new Date(record.end_date) : null],
      is_current_job: [record.is_current_job || false],
      description: [record.description || ''],
    });

    // Set initial disabled state for end_date based on is_current_job
    if (form.get('is_current_job')?.value) {
      form.get('end_date')?.disable();
    }

    // Subscribe to is_current_job changes to enable/disable end_date
    form.get('is_current_job')?.valueChanges.subscribe((isCurrent) => {
      if (isCurrent) {
        form.get('end_date')?.disable();
        form.get('end_date')?.setValue(null);
      } else {
        form.get('end_date')?.enable();
      }
      // Use setTimeout to avoid change detection errors
      setTimeout(() => this.checkFormChanges(), 0);
    });

    // Subscribe to all form value changes to detect modifications
    form.valueChanges.subscribe(() => {
      setTimeout(() => this.checkFormChanges(), 0);
    });

    return form;
  }

  addWorkExperienceRecord(): void {
    const workArray = this.workExperienceForm.get('work_experiences') as FormArray;
    workArray.push(this.createWorkExperienceForm());
    setTimeout(() => this.checkFormChanges(), 0);
  }

  removeWorkExperienceRecord(index: number): void {
    const workArray = this.workExperienceForm.get('work_experiences') as FormArray;
    if (workArray.length > 1) {
      workArray.removeAt(index);
      setTimeout(() => this.checkFormChanges(), 0);
    }
  }

  // Profile Summary Management
  hasProfileSummary(): boolean {
    const profile = this.profile();
    return !!(profile?.bio && profile.bio.trim().length > 0);
  }

  getProfileSummary(): string {
    const profile = this.profile();
    return profile?.bio || '';
  }

  getLastUpdated(): string {
    const profile = this.profile();
    if (profile?.updated_at) {
      return new Date(profile.updated_at).toLocaleDateString();
    }
    return 'Recently';
  }

  getSummaryViews(): number {
    // Return cached value to prevent change detection errors
    return this._summaryViews();
  }

  // Personal Information Management
  hasPersonalInformation(): boolean {
    const profile = this.profile();
    return !!(
      profile?.personal_information ||
      profile?.birth_date ||
      profile?.gender ||
      profile?.nationality ||
      profile?.country_of_residence ||
      profile?.worker_type ||
      profile?.profession
    );
  }

  getPersonalInformationRecords(): any[] {
    const profile = this.profile();

    // If we have structured personal_information, use it
    if (profile?.personal_information) {
      return [profile.personal_information];
    }

    // Otherwise, create a record from individual fields
    const record = {
      date_of_birth: profile?.birth_date,
      gender: profile?.gender,
      nationality: profile?.nationality,
      country_of_residence: profile?.country_of_residence,
      worker_type: profile?.worker_type,
      profession: profile?.profession,
      has_driver_license: profile?.has_driver_license,
      languages: profile?.personal_information?.languages || [], // Use the languages field from personal_information
    };

    // Only return if we have at least one field
    if (
      record.date_of_birth ||
      record.gender ||
      record.nationality ||
      record.country_of_residence ||
      record.worker_type ||
      record.profession ||
      record.has_driver_license
    ) {
      return [record];
    }

    return [];
  }

  // Job Preferences Management
  hasJobPreferences(): boolean {
    const profile = this.profile();
    return !!(
      profile?.job_preferences ||
      profile?.desired_professional_level ||
      (profile?.desired_job_titles && profile.desired_job_titles.length > 0) ||
      (profile?.desired_countries && profile.desired_countries.length > 0)
    );
  }

  getJobPreferencesRecords(): any[] {
    const profile = this.profile();

    // If we have structured job_preferences, use it
    if (profile?.job_preferences) {
      const records = Array.isArray(profile.job_preferences)
        ? profile.job_preferences
        : [profile.job_preferences];
      return records.map((pref) => ({
        professional_level: pref.professional_level || profile?.desired_professional_level,
        expected_salary: pref.expected_salary || profile?.expected_salary,
        job_titles: pref.job_titles || profile?.desired_job_titles || [],
        countries: pref.countries || profile?.desired_countries || [],
        work_type: pref.work_type || profile?.desired_work_type,
      }));
    }

    // Otherwise, create a record from individual fields
    const record = {
      professional_level: profile?.desired_professional_level,
      expected_salary: profile?.expected_salary,
      job_titles: profile?.desired_job_titles || [],
      countries: profile?.desired_countries || [],
      work_type: profile?.desired_work_type,
    };

    // Only return if we have at least one field
    if (
      record.professional_level ||
      record.job_titles.length > 0 ||
      record.countries.length > 0 ||
      record.expected_salary ||
      record.work_type
    ) {
      return [record];
    }

    return [];
  }

  // Personal Information Form Management
  get personalInformationArray(): FormArray {
    return this.personalInformationForm.get('personal_information') as FormArray;
  }

  private populatePersonalInformationForm(personalInformation: any[]): void {
    const personalArray = this.personalInformationForm.get('personal_information') as FormArray;
    personalArray.clear();

    if (personalInformation && personalInformation.length > 0) {
      personalInformation.forEach((record) => {
        personalArray.push(this.createPersonalInformationForm(record));
      });
    } else {
      // Add one empty record if none exist
      personalArray.push(this.createPersonalInformationForm());
    }
  }

  private createPersonalInformationForm(record: any = {}): FormGroup {
    // Split full_name into first_name and last_name if they don't exist
    let firstName = record.first_name || '';
    let lastName = record.last_name || '';

    // If first_name and last_name are empty but full_name exists, split it
    if (!firstName && !lastName && record.full_name) {
      const nameParts = record.full_name.trim().split(' ');
      firstName = nameParts[0] || '';
      lastName = nameParts.slice(1).join(' ') || '';
    }

    const form = this.fb.group({
      first_name: [firstName],
      last_name: [lastName],
      date_of_birth: [record.date_of_birth ? new Date(record.date_of_birth) : null],
      gender: [record.gender || ''],
      nationality: [record.nationality || ''],
      profession: [record.profession || ''],
      worker_type: [record.worker_type || ''],
      has_driver_license: [
        record.has_driver_license !== undefined ? record.has_driver_license : false,
      ],
      location: [record.location || ''],
      phone_number: [record.phone_number || ''],
      phone_country_code: [record.phone_country_code || '+967'],
      languages: [record.languages || []],
    });

    // Subscribe to all form value changes to detect modifications
    form.valueChanges.subscribe(() => {
      setTimeout(() => this.checkFormChanges(), 0);
    });

    return form;
  }

  addPersonalInformationRecord(): void {
    const personalArray = this.personalInformationForm.get('personal_information') as FormArray;
    personalArray.push(this.createPersonalInformationForm());
    setTimeout(() => this.checkFormChanges(), 0);
  }

  removePersonalInformationRecord(index: number): void {
    const personalArray = this.personalInformationForm.get('personal_information') as FormArray;
    if (personalArray.length > 1) {
      personalArray.removeAt(index);
      setTimeout(() => this.checkFormChanges(), 0);
    }
  }

  // Helper method for dialog title
  getDialogTitle(): string {
    const section = this.editingSection();
    switch (section) {
      case 'personal':
        return this.translateService.instant('worker_profile.edit_personal_info');
      case 'education':
        return this.translateService.instant('worker_profile.edit_education');
      case 'work-experience':
        return this.translateService.instant('worker_profile.edit_work_experience');
      case 'job-preferences':
        return this.translateService.instant('worker_profile.edit_job_preferences');
      case 'profile-summary':
        return this.translateService.instant('worker_profile.edit_professional_summary');
      case 'personal-information':
        return this.translateService.instant('worker_profile.edit_personal_info');
      default:
        return this.translateService.instant('worker_profile.edit_profile');
    }
  }

  // Dialog event handlers
  onDialogShow(): void {
    // Dialog is shown, ensure form state is properly initialized
    console.log('Dialog shown for section:', this.editingSection());
  }

  closeDialog(): void {
    this.cancelEditing();
  }

  // Quick Actions Methods
  downloadCV(): void {
    const profile = this.profile();
    if (!profile) {
      this.messageService.add({
        severity: 'warn',
        summary: 'No Profile',
        detail: 'Profile not loaded yet',
      });
      return;
    }

    if (!profile.cv_path && !profile.has_cv) {
      this.messageService.add({
        severity: 'info',
        summary: 'No CV Available',
        detail: 'You have not uploaded a CV yet',
      });
      return;
    }

    try {
      let cvUrl: string;

      if (profile.cv_url) {
        cvUrl = profile.cv_url;
      } else if (profile.cv_path) {
        cvUrl = `http://localhost:8000/storage/${profile.cv_path}`;
      } else {
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'CV file not found',
        });
        return;
      }

      // Create a temporary anchor element to trigger download
      const link = document.createElement('a');
      link.href = cvUrl;
      link.download = `CV_${this.getFullName().replace(/\s+/g, '_')}.pdf`;
      link.target = '_blank';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      this.messageService.add({
        severity: 'success',
        summary: 'Download Started',
        detail: 'Your CV download has started',
      });
    } catch (error) {
      console.error('Error downloading CV:', error);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to download CV. Please try again.',
      });
    }
  }

  viewPublicProfile(): void {
    this.showEmployerView.set(true);
  }

  matchingJobs(): void {
    this.router.navigate(['/jobs']);
  }

  profileSettings(): void {
    // Navigate to settings or open settings dialog
    // For now, just show a message
    this.messageService.add({
      severity: 'info',
      summary: 'Settings',
      detail: 'Profile settings feature coming soon',
    });
    // TODO: Navigate to settings page when available
    // this.router.navigate(['/worker/settings']);
  }
}
