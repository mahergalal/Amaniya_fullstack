import { Component, inject, signal, computed, OnDestroy, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import {
  FormBuilder,
  FormGroup,
  Validators,
  ReactiveFormsModule,
  FormArray,
  AbstractControl,
  ValidationErrors,
  AsyncValidatorFn,
} from '@angular/forms';
import { Router, RouterModule } from '@angular/router';
import { CardModule } from 'primeng/card';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { PasswordModule } from 'primeng/password';
import { MessageModule } from 'primeng/message';
import { ToastModule } from 'primeng/toast';
import { DividerModule } from 'primeng/divider';
import { CheckboxModule } from 'primeng/checkbox';
import { DropdownModule } from 'primeng/dropdown';
import { ChipsModule } from 'primeng/chips';
import { MultiSelectModule } from 'primeng/multiselect';
import { FileUploadModule } from 'primeng/fileupload';
import { DialogModule } from 'primeng/dialog';
import { ProgressBarModule } from 'primeng/progressbar';
import { CalendarModule } from 'primeng/calendar';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { InputNumberModule } from 'primeng/inputnumber';
import { AutoCompleteModule } from 'primeng/autocomplete';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { AuthService } from '../../../../core/services/auth.service';
import { LanguageService } from '../../../../core/services/language.service';
import { TranslationService } from '../../../../core/services/translation.service';
import { WorkerProfileService } from '../../../../core/services/worker-profile.service';
import { VoiceService } from '../../../../core/services/voice.service';
import { CVParseService, ParsedCVData } from '../../../../core/services/cv-parse.service';
import { VoiceInputComponent } from '../voice-input/voice-input.component';
import { UserRole, NATIONALITY_OPTIONS, getNationalityLabel } from '../../../../core/models';
import { COUNTRY_OPTIONS } from '../../../../core/models/company-enums';
import { ActivatedRoute } from '@angular/router';
import { environment } from '../../../../../environments/environment';
import { MessageService } from 'primeng/api';
import { EnumService } from '../../../../core/services/enum.service';
import { Observable, of, Subscription } from 'rxjs';
import { map, catchError, debounceTime, switchMap } from 'rxjs/operators';

export interface EducationRecord {
  education_level: string;
  university: string;
  major: string;
  education_country: string;
  graduation_date: string;
}

export interface WorkExperience {
  job_title: string;
  company_name: string;
  company_industry: string;
  job_location: string;
  city: string;
  start_date: string;
  end_date?: string;
  is_current_job: boolean;
  description: string;
}

export interface RegistrationData {
  // Step 1: Basic Info
  first_name: string;
  last_name: string;
  email: string;
  phoneCountryCode: string;
  phoneNumber: string;
  password: string;
  password_confirmation: string;
  birth_date?: Date;
  gender?: string;
  nationality: string;
  profession: string;
  experience?: number;
  has_driver_license?: boolean;
  agreeToTerms: boolean;

  // Step 2: Education
  education_records: EducationRecord[];

  // Step 3: Work Experience
  work_experiences: WorkExperience[];

  // Step 4: Personal Details
  currentCountry: string;
  keyskills: string[];
  interests?: string[];
  languages?: string[];
  bio?: string;

  // Step 5: Job Preferences
  desired_job_titles?: string[];
  desired_countries?: string[];

  // Step 6: Profile Photo
  profilePhoto?: File;
}

@Component({
  selector: 'app-multi-step-register',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    RouterModule,
    CardModule,
    InputTextModule,
    ButtonModule,
    PasswordModule,
    MessageModule,
    ToastModule,
    DividerModule,
    CheckboxModule,
    DropdownModule,
    ChipsModule,
    MultiSelectModule,
    FileUploadModule,
    DialogModule,
    ProgressBarModule,
    CalendarModule,
    InputTextareaModule,
    InputNumberModule,
    AutoCompleteModule,
    VoiceInputComponent,
    TranslateModule,
  ],
  providers: [MessageService],
  templateUrl: './multi-step-register.component.html',
  styleUrl: './multi-step-register.component.scss',
})
export class MultiStepRegisterComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private authService = inject(AuthService);
  private workerProfileService = inject(WorkerProfileService);
  private voiceService = inject(VoiceService);
  private cvParseService = inject(CVParseService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private messageService = inject(MessageService);
  private translateService = inject(TranslateService);
  private languageService = inject(LanguageService);
  private translationService = inject(TranslationService);
  private enumService = inject(EnumService);

  // Store Google OAuth data if coming from Google
  googleOAuthData: any = null;

  // Store selected CV file to upload after registration
  private selectedCVFile: File | null = null;

  private emailCheckSubscription: Subscription | null = null;

  // CV Parsing signals
  isParsingCV = signal(false);
  cvParseError = signal<string>('');
  selectedCVFileName = signal<string>('');

  currentStep = signal(1);
  totalSteps = 6;
  isLoading = this.authService.isLoading;
  isUploadingPhoto = signal(false);
  errorMessage: string = '';
  showPhotoAdjustment = signal(false);
  imagePreviewUrl: string | null = null;
  maxDate = new Date(); // Current date for birth date validation

  // Language-aware login route
  loginRoute = computed(() => {
    return this.languageService.getRouteWithLanguage('/auth/login');
  });

  // Password visibility toggles
  showPassword = signal(false);
  showConfirmPassword = signal(false);

  // Form groups for each step
  step1Form!: FormGroup;
  step2Form!: FormGroup;
  step3Form!: FormGroup;
  step4Form!: FormGroup;
  step5Form!: FormGroup;

  // Data storage
  registrationData: Partial<RegistrationData> = {};

  // Options for dropdowns
  emailDomains = [
    'gmail.com',
    'yahoo.com',
    'hotmail.com',
    'outlook.com',
    'rediffmail.com',
    'ymail.com',
  ];

  // Filtered professions for autocomplete
  filteredProfessions: any[] = [];

   countryCodes = [
    '+93', // Afghanistan
    '+355', // Albania
    '+213', // Algeria
    '+376', // Andorra
    '+244', // Angola
    '+1264', // Anguilla
    '+1268', // Antigua & Barbuda
    '+54', // Argentina
    '+374', // Armenia
    '+297', // Aruba
    '+61', // Australia
    '+43', // Austria
    '+994', // Azerbaijan
    '+1242', // Bahamas
    '+973', // Bahrain
    '+880', // Bangladesh
    '+1246', // Barbados
    '+375', // Belarus
    '+32', // Belgium
    '+501', // Belize
    '+229', // Benin
    '+1441', // Bermuda
    '+975', // Bhutan
    '+591', // Bolivia
    '+387', // Bosnia Herzegovina
    '+267', // Botswana
    '+55', // Brazil
    '+673', // Brunei
    '+359', // Bulgaria
    '+226', // Burkina Faso
    '+257', // Burundi
    '+855', // Cambodia
    '+237', // Cameroon
    '+1', // Canada
    '+238', // Cape Verde Islands
    '+1345', // Cayman Islands
    '+236', // Central African Republic
    '+56', // Chile
    '+86', // China
    '+57', // Colombia
    '+269', // Comoros
    '+242', // Congo
    '+682', // Cook Islands
    '+506', // Costa Rica
    '+385', // Croatia
    '+53', // Cuba
    '+90392', // Cyprus North
    '+357', // Cyprus South
    '+420', // Czech Republic
    '+45', // Denmark
    '+253', // Djibouti
    '+1809', // Dominica
    '+1809', // Dominican Republic
    '+593', // Ecuador
    '+20', // Egypt
    '+503', // El Salvador
    '+240', // Equatorial Guinea
    '+291', // Eritrea
    '+372', // Estonia
    '+251', // Ethiopia
    '+500', // Falkland Islands
    '+298', // Faroe Islands
    '+679', // Fiji
    '+358', // Finland
    '+33', // France
    '+594', // French Guiana
    '+689', // French Polynesia
    '+241', // Gabon
    '+220', // Gambia
    '+995', // Georgia
    '+49', // Germany
    '+233', // Ghana
    '+350', // Gibraltar
    '+30', // Greece
    '+299', // Greenland
    '+1473', // Grenada
    '+590', // Guadeloupe
    '+671', // Guam
    '+502', // Guatemala
    '+224', // Guinea
    '+245', // Guinea - Bissau
    '+592', // Guyana
    '+509', // Haiti
    '+504', // Honduras
    '+852', // Hong Kong
    '+36', // Hungary
    '+354', // Iceland
    '+91', // India
    '+62', // Indonesia
    '+98', // Iran
    '+964', // Iraq
    '+353', // Ireland
    '+972', // Israel
    '+39', // Italy
    '+1876', // Jamaica
    '+81', // Japan
    '+962', // Jordan
    '+7', // Kazakhstan
    '+254', // Kenya
    '+686', // Kiribati
    '+850', // Korea North
    '+82', // Korea South
    '+965', // Kuwait
    '+996', // Kyrgyzstan
    '+856', // Laos
    '+371', // Latvia
    '+961', // Lebanon
    '+266', // Lesotho
    '+231', // Liberia
    '+218', // Libya
    '+417', // Liechtenstein
    '+370', // Lithuania
    '+352', // Luxembourg
    '+853', // Macao
    '+389', // Macedonia
    '+261', // Madagascar
    '+265', // Malawi
    '+60', // Malaysia
    '+960', // Maldives
    '+223', // Mali
    '+356', // Malta
    '+692', // Marshall Islands
    '+596', // Martinique
    '+222', // Mauritania
    '+269', // Mayotte
    '+52', // Mexico
    '+691', // Micronesia
    '+373', // Moldova
    '+377', // Monaco
    '+976', // Mongolia
    '+1664', // Montserrat
    '+212', // Morocco
    '+258', // Mozambique
    '+95', // Myanmar
    '+264', // Namibia
    '+674', // Nauru
    '+977', // Nepal
    '+31', // Netherlands
    '+687', // New Caledonia
    '+64', // New Zealand
    '+505', // Nicaragua
    '+227', // Niger
    '+234', // Nigeria
    '+683', // Niue
    '+672', // Norfolk Islands
    '+670', // Northern Marianas
    '+47', // Norway
    '+968', // Oman
    '+92', // Pakistan
    '+680', // Palau
    '+507', // Panama
    '+675', // Papua New Guinea
    '+595', // Paraguay
    '+51', // Peru
    '+63', // Philippines
    '+48', // Poland
    '+351', // Portugal
    '+1787', // Puerto Rico
    '+974', // Qatar
    '+262', // Reunion
    '+40', // Romania
    '+7', // Russia
    '+250', // Rwanda
    '+378', // San Marino
    '+239', // Sao Tome & Principe
    '+966', // Saudi Arabia
    '+221', // Senegal
    '+381', // Serbia
    '+248', // Seychelles
    '+232', // Sierra Leone
    '+65', // Singapore
    '+421', // Slovak Republic
    '+386', // Slovenia
    '+677', // Solomon Islands
    '+252', // Somalia
    '+27', // South Africa
    '+34', // Spain
    '+94', // Sri Lanka
    '+290', // St. Helena
    '+1869', // St. Kitts
    '+1758', // St. Lucia
    '+249', // Sudan
    '+597', // Suriname
    '+268', // Swaziland
    '+46', // Sweden
    '+41', // Switzerland
    '+963', // Syria
    '+886', // Taiwan
    '+7', // Tajikistan
    '+66', // Thailand
    '+228', // Togo
    '+676', // Tonga
    '+1868', // Trinidad & Tobago
    '+216', // Tunisia
    '+90', // Turkey
    '+993', // Turkmenistan
    '+1649', // Turks & Caicos Islands
    '+688', // Tuvalu
    '+256', // Uganda
    '+44', // UK
    '+380', // Ukraine
    '+971', // UAE
    '+598', // Uruguay
    '+1', // USA
    '+998', // Uzbekistan
    '+678', // Vanuatu
    '+379', // Vatican City
    '+58', // Venezuela
    '+84', // Vietnam
    '+1284', // Virgin Islands - British
    '+1340', // Virgin Islands - US
    '+681', // Wallis & Futuna
    '+967', // Yemen
    '+260', // Zambia
    '+263', // Zimbabwe
  ];

  genders = [
    { label: 'Male', value: 'male' },
    { label: 'Female', value: 'female' },
    { label: 'Other', value: 'other' },
  ];

  driverLicenseOptions = [
    { label: 'Yes', value: true },
    { label: 'No', value: false },
  ];

  // Education levels - base structure
  private educationLevelsBase = [
    {
      label: 'High School',
      value: 'high_school',
      translationKey: 'auth.step_by_step.education_level_high_school',
    },
    {
      label: 'Diploma',
      value: 'diploma',
      translationKey: 'auth.step_by_step.education_level_diploma',
    },
    {
      label: 'Associate Degree',
      value: 'associate',
      translationKey: 'auth.step_by_step.education_level_associate',
    },
    {
      label: "Bachelor's Degree",
      value: 'bachelor',
      translationKey: 'auth.step_by_step.education_level_bachelor',
    },
    {
      label: "Master's Degree",
      value: 'master',
      translationKey: 'auth.step_by_step.education_level_master',
    },
    { label: 'PhD', value: 'phd', translationKey: 'auth.step_by_step.education_level_phd' },
    {
      label: 'Professional Certification',
      value: 'certification',
      translationKey: 'auth.step_by_step.education_level_certification',
    },
    {
      label: 'Bootcamp',
      value: 'bootcamp',
      translationKey: 'auth.step_by_step.education_level_bootcamp',
    },
    {
      label: 'Self-Taught',
      value: 'self_taught',
      translationKey: 'auth.step_by_step.education_level_self_taught',
    },
  ];

  // Education levels with translated labels - computed property
  get educationLevels() {
    return this.educationLevelsBase.map((level) => ({
      ...level,
      label: this.translateService.instant(level.translationKey) || level.label,
    }));
  }

  courses = [
    'Bachelor of Arts',
    'Bachelor of Business Administration',
    'Bachelor of Commerce',
    'Bachelor of Computer Science',
    'Bachelor of Engineering',
    'Bachelor of Technology',
    'Bachelor of Science',
    'Bachelor of Architecture',
    'Bachelor of Dental Surgery',
    'Master of Arts',
    'Master of Business Administration',
    'Master of Science',
    'Master of Technology',
    'Master of Engineering',
    'Doctor of Philosophy',
    'Diploma',
    'Certificate',
  ];

  specializations = [
    'Software Engineering',
    'Computer Science',
    'Information Technology',
    'Data Science',
    'Cybersecurity',
    'Artificial Intelligence',
    'Machine Learning',
    'Web Development',
    'Mobile Development',
    'Database Management',
    'Network Engineering',
    'Business Administration',
    'Marketing',
    'Finance',
    'Human Resources',
    'Project Management',
    'Digital Marketing',
    'Accounting',
    'Economics',
    'International Business',
    'Mechanical Engineering',
    'Electrical Engineering',
    'Civil Engineering',
    'Chemical Engineering',
    'Biomedical Engineering',
    'Aerospace Engineering',
    'Architecture',
    'Urban Planning',
    'Graphic Design',
    'Industrial Design',
    'Medicine',
    'Nursing',
    'Pharmacy',
    'Dentistry',
    'Psychology',
    'Education',
    'Law',
    'Journalism',
    'Communication',
    'English Literature',
    'History',
    'Political Science',
    'International Relations',
  ];

  // Country options - loaded from API to get all countries from backend enum
  countries = signal<string[]>([]);
  countryOptions = signal<Array<{ value: string; label: string }>>([]);

  nationalities = NATIONALITY_OPTIONS;

  // Skills options based on backend enum
  skills = [
    // Programming Languages
    { label: 'PHP', value: 'php' },
    { label: 'JavaScript', value: 'javascript' },
    { label: 'TypeScript', value: 'typescript' },
    { label: 'Python', value: 'python' },
    { label: 'Java', value: 'java' },
    { label: 'C#', value: 'c_sharp' },
    { label: 'C++', value: 'cpp' },
    { label: 'Ruby', value: 'ruby' },
    { label: 'Go', value: 'go' },
    { label: 'Rust', value: 'rust' },
    { label: 'Swift', value: 'swift' },
    { label: 'Kotlin', value: 'kotlin' },
    { label: 'Scala', value: 'scala' },
    { label: 'Perl', value: 'perl' },

    // Web Technologies
    { label: 'HTML', value: 'html' },
    { label: 'CSS', value: 'css' },
    { label: 'React', value: 'react' },
    { label: 'Vue.js', value: 'vue' },
    { label: 'Angular', value: 'angular' },
    { label: 'Svelte', value: 'svelte' },
    { label: 'Node.js', value: 'node_js' },
    { label: 'Express.js', value: 'express' },
    { label: 'Laravel', value: 'laravel' },
    { label: 'Django', value: 'django' },
    { label: 'Flask', value: 'flask' },
    { label: 'Ruby on Rails', value: 'rails' },
    { label: 'ASP.NET', value: 'asp_net' },
    { label: 'Spring Framework', value: 'spring' },

    // Databases
    { label: 'MySQL', value: 'mysql' },
    { label: 'PostgreSQL', value: 'postgresql' },
    { label: 'MongoDB', value: 'mongodb' },
    { label: 'Redis', value: 'redis' },
    { label: 'Elasticsearch', value: 'elasticsearch' },
    { label: 'Oracle', value: 'oracle' },
    { label: 'SQL Server', value: 'sql_server' },
    { label: 'SQLite', value: 'sqlite' },
    { label: 'Cassandra', value: 'cassandra' },

    // Cloud & DevOps
    { label: 'Amazon Web Services (AWS)', value: 'aws' },
    { label: 'Microsoft Azure', value: 'azure' },
    { label: 'Google Cloud Platform (GCP)', value: 'gcp' },
    { label: 'Docker', value: 'docker' },
    { label: 'Kubernetes', value: 'kubernetes' },
    { label: 'Jenkins', value: 'jenkins' },
    { label: 'GitLab CI/CD', value: 'gitlab_ci' },
    { label: 'GitHub Actions', value: 'github_actions' },
    { label: 'Terraform', value: 'terraform' },
    { label: 'Ansible', value: 'ansible' },
    { label: 'Chef', value: 'chef' },
    { label: 'Puppet', value: 'puppet' },

    // Mobile Development
    { label: 'React Native', value: 'react_native' },
    { label: 'Flutter', value: 'flutter' },
    { label: 'Xamarin', value: 'xamarin' },
    { label: 'Ionic', value: 'ionic' },
    { label: 'Cordova', value: 'cordova' },

    // Data Science & AI
    { label: 'Machine Learning', value: 'machine_learning' },
    { label: 'Deep Learning', value: 'deep_learning' },
    { label: 'TensorFlow', value: 'tensorflow' },
    { label: 'PyTorch', value: 'pytorch' },
    { label: 'Pandas', value: 'pandas' },
    { label: 'NumPy', value: 'numpy' },
    { label: 'SciPy', value: 'scipy' },
    { label: 'R', value: 'r' },
    { label: 'MATLAB', value: 'matlab' },

    // Design & UI/UX
    { label: 'Adobe Photoshop', value: 'photoshop' },
    { label: 'Adobe Illustrator', value: 'illustrator' },
    { label: 'Figma', value: 'figma' },
    { label: 'Sketch', value: 'sketch' },
    { label: 'Adobe XD', value: 'adobe_xd' },
    { label: 'UI Design', value: 'ui_design' },
    { label: 'UX Design', value: 'ux_design' },
    { label: 'Web Design', value: 'web_design' },
    { label: 'Graphic Design', value: 'graphic_design' },

    // Project Management & Tools
    { label: 'Agile Methodology', value: 'agile' },
    { label: 'Scrum', value: 'scrum' },
    { label: 'Kanban', value: 'kanban' },
    { label: 'Jira', value: 'jira' },
    { label: 'Confluence', value: 'confluence' },
    { label: 'Trello', value: 'trello' },
    { label: 'Asana', value: 'asana' },
    { label: 'Slack', value: 'slack' },
    { label: 'Microsoft Teams', value: 'microsoft_teams' },

    // Business & Soft Skills
    { label: 'Project Management', value: 'project_management' },
    { label: 'Leadership', value: 'leadership' },
    { label: 'Communication', value: 'communication' },
    { label: 'Problem Solving', value: 'problem_solving' },
    { label: 'Team Collaboration', value: 'team_collaboration' },
    { label: 'Time Management', value: 'time_management' },
    { label: 'Critical Thinking', value: 'critical_thinking' },
    { label: 'Adaptability', value: 'adaptability' },

    // Marketing & Sales
    { label: 'Digital Marketing', value: 'digital_marketing' },
    { label: 'SEO (Search Engine Optimization)', value: 'seo' },
    { label: 'SEM (Search Engine Marketing)', value: 'sem' },
    { label: 'Social Media Marketing', value: 'social_media_marketing' },
    { label: 'Content Marketing', value: 'content_marketing' },
    { label: 'Email Marketing', value: 'email_marketing' },
    { label: 'Analytics', value: 'analytics' },
    { label: 'Sales', value: 'sales' },

    // Finance & Accounting
    { label: 'Financial Analysis', value: 'financial_analysis' },
    { label: 'Accounting', value: 'accounting' },
    { label: 'Bookkeeping', value: 'bookkeeping' },
    { label: 'Tax Preparation', value: 'tax_preparation' },
    { label: 'Auditing', value: 'auditing' },
    { label: 'Financial Modeling', value: 'financial_modeling' },

    // Other Technical Skills
    { label: 'Linux', value: 'linux' },
    { label: 'Bash Scripting', value: 'bash' },
    { label: 'PowerShell', value: 'powershell' },
    { label: 'API Development', value: 'api_development' },
    { label: 'Microservices', value: 'microservices' },
    { label: 'REST API', value: 'rest_api' },
    { label: 'GraphQL', value: 'graphql' },
    { label: 'SOAP', value: 'soap' },
    { label: 'Web Services', value: 'web_services' },
  ];

  // Interests options based on backend enum
  interests = [
    // Technology & Development
    { label: 'Web Development', value: 'web_development' },
    { label: 'Mobile Development', value: 'mobile_development' },
    { label: 'Game Development', value: 'game_development' },
    { label: 'Artificial Intelligence', value: 'artificial_intelligence' },
    { label: 'Machine Learning', value: 'machine_learning' },
    { label: 'Data Science', value: 'data_science' },
    { label: 'Blockchain', value: 'blockchain' },
    { label: 'Cybersecurity', value: 'cybersecurity' },
    { label: 'Cloud Computing', value: 'cloud_computing' },
    { label: 'DevOps', value: 'devops' },
    { label: 'Internet of Things (IoT)', value: 'iot' },
    { label: 'Augmented & Virtual Reality (AR/VR)', value: 'ar_vr' },
    { label: 'Quantum Computing', value: 'quantum_computing' },

    // Business & Entrepreneurship
    { label: 'Startups', value: 'startups' },
    { label: 'Entrepreneurship', value: 'entrepreneurship' },
    { label: 'Business Development', value: 'business_development' },
    { label: 'Product Management', value: 'product_management' },
    { label: 'Strategy', value: 'strategy' },
    { label: 'Consulting', value: 'consulting' },
    { label: 'Investment', value: 'investment' },
    { label: 'Venture Capital', value: 'venture_capital' },
    { label: 'E-commerce', value: 'e_commerce' },
    { label: 'Software as a Service (SaaS)', value: 'saas' },

    // Design & Creative
    { label: 'UI/UX Design', value: 'ui_ux_design' },
    { label: 'Graphic Design', value: 'graphic_design' },
    { label: 'Branding', value: 'branding' },
    { label: 'Digital Art', value: 'digital_art' },
    { label: 'Photography', value: 'photography' },
    { label: 'Video Production', value: 'video_production' },
    { label: 'Animation', value: 'animation' },
    { label: 'Game Design', value: 'game_design' },
    { label: 'Interior Design', value: 'interior_design' },
    { label: 'Fashion Design', value: 'fashion_design' },

    // Marketing & Communication
    { label: 'Digital Marketing', value: 'digital_marketing' },
    { label: 'Content Creation', value: 'content_creation' },
    { label: 'Social Media', value: 'social_media' },
    { label: 'Brand Marketing', value: 'brand_marketing' },
    { label: 'Influencer Marketing', value: 'influencer_marketing' },
    { label: 'Public Relations (PR)', value: 'pr' },
    { label: 'Communication', value: 'communication' },
    { label: 'Journalism', value: 'journalism' },
    { label: 'Copywriting', value: 'copywriting' },
    { label: 'SEO Marketing', value: 'seo_marketing' },

    // Finance & Economics
    { label: 'Financial Technology (FinTech)', value: 'financial_technology' },
    { label: 'Investment Banking', value: 'investment_banking' },
    { label: 'Personal Finance', value: 'personal_finance' },
    { label: 'Cryptocurrency', value: 'cryptocurrency' },
    { label: 'Trading', value: 'trading' },
    { label: 'Economics', value: 'economics' },
    { label: 'Risk Management', value: 'risk_management' },
    { label: 'Insurance', value: 'insurance' },
    { label: 'Real Estate', value: 'real_estate' },
    { label: 'Wealth Management', value: 'wealth_management' },

    // Healthcare & Life Sciences
    { label: 'Healthcare Technology', value: 'healthcare_tech' },
    { label: 'Biotechnology', value: 'biotechnology' },
    { label: 'Pharmaceuticals', value: 'pharmaceuticals' },
    { label: 'Medical Research', value: 'medical_research' },
    { label: 'Public Health', value: 'public_health' },
    { label: 'Mental Health', value: 'mental_health' },
    { label: 'Fitness', value: 'fitness' },
    { label: 'Nutrition', value: 'nutrition' },
    { label: 'Wellness', value: 'wellness' },

    // Education & Learning
    { label: 'Education Technology (EdTech)', value: 'education_technology' },
    { label: 'Online Learning', value: 'online_learning' },
    { label: 'Training', value: 'training' },
    { label: 'Curriculum Development', value: 'curriculum_development' },
    { label: 'Language Learning', value: 'language_learning' },
    { label: 'Teaching', value: 'teaching' },
    { label: 'Research', value: 'research' },
    { label: 'Academia', value: 'academia' },

    // Sustainability & Environment
    { label: 'Sustainability', value: 'sustainability' },
    { label: 'Clean Energy', value: 'clean_energy' },
    { label: 'Environmental Science', value: 'environmental_science' },
    { label: 'Climate Change', value: 'climate_change' },
    { label: 'Green Technology', value: 'green_technology' },
    { label: 'Recycling', value: 'recycling' },
    { label: 'Conservation', value: 'conservation' },

    // Entertainment & Media
    { label: 'Gaming', value: 'gaming' },
    { label: 'Streaming', value: 'streaming' },
    { label: 'Podcasting', value: 'podcasting' },
    { label: 'Music Production', value: 'music_production' },
    { label: 'Film Production', value: 'film_production' },
    { label: 'Entertainment Technology', value: 'entertainment_tech' },
    { label: 'Sports Technology', value: 'sports_tech' },

    // Travel & Hospitality
    { label: 'Travel Technology', value: 'travel_tech' },
    { label: 'Hospitality', value: 'hospitality' },
    { label: 'Tourism', value: 'tourism' },
    { label: 'Hotel Management', value: 'hotel_management' },
    { label: 'Event Management', value: 'event_management' },

    // Transportation & Logistics
    { label: 'Automotive Technology', value: 'automotive_tech' },
    { label: 'Autonomous Vehicles', value: 'autonomous_vehicles' },
    { label: 'Logistics', value: 'logistics' },
    { label: 'Supply Chain', value: 'supply_chain' },
    { label: 'Shipping', value: 'shipping' },

    // Agriculture & Food Tech
    { label: 'Agriculture Technology', value: 'agriculture_tech' },
    { label: 'Food Technology', value: 'food_technology' },
    { label: 'Sustainable Farming', value: 'sustainable_farming' },
    { label: 'Food Safety', value: 'food_safety' },

    // Manufacturing & Industrial
    { label: 'Industrial Automation', value: 'industrial_automation' },
    { label: 'Robotics', value: 'robotics' },
    { label: 'Manufacturing', value: 'manufacturing' },
    { label: 'Quality Control', value: 'quality_control' },
    { label: 'Procurement', value: 'procurement' },

    // Government & Public Sector
    { label: 'Government Technology', value: 'government_tech' },
    { label: 'Public Policy', value: 'public_policy' },
    { label: 'Civic Technology', value: 'civic_tech' },
    { label: 'Urban Planning', value: 'urban_planning' },
    { label: 'Law Enforcement Technology', value: 'law_enforcement_tech' },

    // Non-Profit & Social Impact
    { label: 'Social Impact', value: 'social_impact' },
    { label: 'Non-Profit', value: 'non_profit' },
    { label: 'Charity Work', value: 'charity_work' },
    { label: 'Community Development', value: 'community_development' },
    { label: 'Humanitarian Work', value: 'humanitarian_work' },
  ];

  // Professions options based on backend enum
  professions = [
    // Information Technology & Software Development
    { label: 'Software Engineer', value: 'software_engineer' },
    { label: 'Web Developer', value: 'web_developer' },
    { label: 'Mobile Developer', value: 'mobile_developer' },
    { label: 'Full Stack Developer', value: 'full_stack_developer' },
    { label: 'Frontend Developer', value: 'frontend_developer' },
    { label: 'Backend Developer', value: 'backend_developer' },
    { label: 'DevOps Engineer', value: 'devops_engineer' },
    { label: 'Data Scientist', value: 'data_scientist' },
    { label: 'Data Analyst', value: 'data_analyst' },
    { label: 'Machine Learning Engineer', value: 'machine_learning_engineer' },
    { label: 'AI Engineer', value: 'ai_engineer' },
    { label: 'Cybersecurity Analyst', value: 'cybersecurity_analyst' },
    { label: 'Network Administrator', value: 'network_administrator' },
    { label: 'System Administrator', value: 'system_administrator' },
    { label: 'Database Administrator', value: 'database_administrator' },
    { label: 'QA Engineer', value: 'qa_engineer' },
    { label: 'Testing Engineer', value: 'testing_engineer' },
    { label: 'Technical Architect', value: 'technical_architect' },
    { label: 'Solutions Architect', value: 'solutions_architect' },
    { label: 'Cloud Architect', value: 'cloud_architect' },

    // Business & Management
    { label: 'Business Analyst', value: 'business_analyst' },
    { label: 'Project Manager', value: 'project_manager' },
    { label: 'Product Manager', value: 'product_manager' },
    { label: 'Program Manager', value: 'program_manager' },
    { label: 'Scrum Master', value: 'scrum_master' },
    { label: 'Business Development Manager', value: 'business_development_manager' },
    { label: 'Operations Manager', value: 'operations_manager' },
    { label: 'General Manager', value: 'general_manager' },
    { label: 'Chief Executive Officer', value: 'chief_executive_officer' },
    { label: 'Chief Technology Officer', value: 'chief_technology_officer' },
    { label: 'Chief Operating Officer', value: 'chief_operating_officer' },
    { label: 'Chief Marketing Officer', value: 'chief_marketing_officer' },
    { label: 'Chief Financial Officer', value: 'chief_financial_officer' },

    // Sales & Marketing
    { label: 'Sales Representative', value: 'sales_representative' },
    { label: 'Sales Manager', value: 'sales_manager' },
    { label: 'Account Manager', value: 'account_manager' },
    { label: 'Business Development Representative', value: 'business_development_representative' },
    { label: 'Marketing Specialist', value: 'marketing_specialist' },
    { label: 'Digital Marketing Specialist', value: 'digital_marketing_specialist' },
    { label: 'Social Media Manager', value: 'social_media_manager' },
    { label: 'Content Marketer', value: 'content_marketer' },
    { label: 'Brand Manager', value: 'brand_manager' },
    { label: 'Marketing Manager', value: 'marketing_manager' },
    { label: 'SEO Specialist', value: 'seo_specialist' },
    { label: 'PPC Specialist', value: 'ppc_specialist' },

    // Finance & Accounting
    { label: 'Accountant', value: 'accountant' },
    { label: 'Financial Analyst', value: 'financial_analyst' },
    { label: 'Financial Advisor', value: 'financial_advisor' },
    { label: 'Investment Banker', value: 'investment_banker' },
    { label: 'Risk Analyst', value: 'risk_analyst' },
    { label: 'Auditor', value: 'auditor' },
    { label: 'Tax Advisor', value: 'tax_advisor' },
    { label: 'Treasury Analyst', value: 'treasury_analyst' },
    { label: 'Budget Analyst', value: 'budget_analyst' },
    { label: 'Credit Analyst', value: 'credit_analyst' },
    { label: 'Finance Manager', value: 'finance_manager' },
    { label: 'Controller', value: 'controller' },

    // Human Resources
    { label: 'HR Specialist', value: 'hr_specialist' },
    { label: 'HR Manager', value: 'hr_manager' },
    { label: 'Recruiter', value: 'recruiter' },
    { label: 'Talent Acquisition Specialist', value: 'talent_acquisition_specialist' },
    { label: 'Compensation Analyst', value: 'compensation_analyst' },
    { label: 'Training Specialist', value: 'training_specialist' },
    {
      label: 'Organizational Development Specialist',
      value: 'organizational_development_specialist',
    },

    // Healthcare & Medical
    { label: 'Doctor', value: 'doctor' },
    { label: 'Nurse', value: 'nurse' },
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
    { label: 'Dermatologist', value: 'dermatologist' },

    // Engineering
    { label: 'Civil Engineer', value: 'civil_engineer' },
    { label: 'Mechanical Engineer', value: 'mechanical_engineer' },
    { label: 'Electrical Engineer', value: 'electrical_engineer' },
    { label: 'Chemical Engineer', value: 'chemical_engineer' },
    { label: 'Aerospace Engineer', value: 'aerospace_engineer' },
    { label: 'Biomedical Engineer', value: 'biomedical_engineer' },
    { label: 'Environmental Engineer', value: 'environmental_engineer' },
    { label: 'Industrial Engineer', value: 'industrial_engineer' },
    { label: 'Petroleum Engineer', value: 'petroleum_engineer' },
    { label: 'Nuclear Engineer', value: 'nuclear_engineer' },

    // Education & Training
    { label: 'Teacher', value: 'teacher' },
    { label: 'Professor', value: 'professor' },
    { label: 'Principal', value: 'principal' },
    { label: 'Education Coordinator', value: 'education_coordinator' },
    { label: 'Curriculum Developer', value: 'curriculum_developer' },
    { label: 'Trainer', value: 'trainer' },
    { label: 'Instructor', value: 'instructor' },
    { label: 'Tutor', value: 'tutor' },
    { label: 'Librarian', value: 'librarian' },
    { label: 'Researcher', value: 'researcher' },

    // Legal & Compliance
    { label: 'Lawyer', value: 'lawyer' },
    { label: 'Paralegal', value: 'paralegal' },
    { label: 'Judge', value: 'judge' },
    { label: 'Prosecutor', value: 'prosecutor' },
    { label: 'Legal Advisor', value: 'legal_advisor' },
    { label: 'Compliance Officer', value: 'compliance_officer' },
    { label: 'Contract Manager', value: 'contract_manager' },

    // Media & Communications
    { label: 'Journalist', value: 'journalist' },
    { label: 'Editor', value: 'editor' },
    { label: 'Writer', value: 'writer' },
    { label: 'Copywriter', value: 'copywriter' },
    { label: 'Graphic Designer', value: 'graphic_designer' },
    { label: 'UI/UX Designer', value: 'ui_ux_designer' },
    { label: 'Web Designer', value: 'web_designer' },
    { label: 'Video Editor', value: 'video_editor' },
    { label: 'Photographer', value: 'photographer' },
    { label: 'Producer', value: 'producer' },
    { label: 'Director', value: 'director' },
    { label: 'Visual Designer', value: 'visual_designer' },
    { label: 'Data Visualization Specialist', value: 'data_visualization_specialist' },
    { label: 'Brand Designer', value: 'brand_designer' },
    { label: 'Creative Director', value: 'creative_director' },
    { label: 'Motion Graphics Designer', value: 'motion_graphics_designer' },
    { label: 'Print Designer', value: 'print_designer' },
    { label: 'Packaging Designer', value: 'packaging_designer' },
    { label: 'Illustrator', value: 'illustrator' },
    { label: 'Infographics Designer', value: 'infographics_designer' },

    // Customer Service & Support
    { label: 'Customer Service Representative', value: 'customer_service_representative' },
    { label: 'Customer Success Manager', value: 'customer_success_manager' },
    { label: 'Technical Support Specialist', value: 'technical_support_specialist' },
    { label: 'Help Desk Analyst', value: 'help_desk_analyst' },
    { label: 'Call Center Agent', value: 'call_center_agent' },

    // Supply Chain & Logistics
    { label: 'Logistics Coordinator', value: 'logistics_coordinator' },
    { label: 'Supply Chain Manager', value: 'supply_chain_manager' },
    { label: 'Procurement Specialist', value: 'procurement_specialist' },
    { label: 'Inventory Manager', value: 'inventory_manager' },
    { label: 'Warehouse Manager', value: 'warehouse_manager' },
    { label: 'Purchasing Manager', value: 'purchasing_manager' },

    // Hospitality & Tourism
    { label: 'Hotel Manager', value: 'hotel_manager' },
    { label: 'Restaurant Manager', value: 'restaurant_manager' },
    { label: 'Chef', value: 'chef' },
    { label: 'Event Coordinator', value: 'event_coordinator' },
    { label: 'Travel Agent', value: 'travel_agent' },
    { label: 'Tour Guide', value: 'tour_guide' },

    // Real Estate & Construction
    { label: 'Real Estate Agent', value: 'real_estate_agent' },
    { label: 'Real Estate Broker', value: 'real_estate_broker' },
    { label: 'Property Manager', value: 'property_manager' },
    { label: 'Architect', value: 'architect' },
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
    { label: 'Quality Control Inspector', value: 'quality_control_inspector' },
    { label: 'Manufacturing Engineer', value: 'manufacturing_engineer' },
    { label: 'Maintenance Technician', value: 'maintenance_technician' },
    { label: 'Operator', value: 'operator' },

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

    // Arts & Entertainment
    { label: 'Artist', value: 'artist' },
    { label: 'Musician', value: 'musician' },
    { label: 'Actor', value: 'actor' },
    { label: 'Dancer', value: 'dancer' },
    { label: 'Comedian', value: 'comedian' },
    { label: 'Animator', value: 'animator' },
    { label: 'Game Designer', value: 'game_designer' },
    { label: 'Sound Engineer', value: 'sound_engineer' },
    { label: 'Digital Artist', value: 'digital_artist' },
    { label: 'Concept Artist', value: 'concept_artist' },
    { label: 'Pattern Designer', value: 'pattern_designer' },
    { label: 'Textile Designer', value: 'textile_designer' },
    { label: 'Surface Designer', value: 'surface_designer' },
    { label: 'Color Specialist', value: 'color_specialist' },
    { label: 'Typography Designer', value: 'typography_designer' },

    // Agriculture & Environment
    { label: 'Agricultural Engineer', value: 'agricultural_engineer' },
    { label: 'Environmental Scientist', value: 'environmental_scientist' },
    { label: 'Conservationist', value: 'conservationist' },
    { label: 'Veterinarian', value: 'veterinarian' },
    { label: 'Animal Trainer', value: 'animal_trainer' },

    // Other Professional Services
    { label: 'Consultant', value: 'consultant' },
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

    // Quality Assurance & Testing
    { label: 'QA Engineer', value: 'qa_engineer' },
    { label: 'Senior QA Engineer', value: 'senior_qa_engineer' },
    { label: 'Test Automation Engineer', value: 'test_automation_engineer' },
    { label: 'Performance Engineer', value: 'performance_engineer' },
    { label: 'Security Engineer', value: 'security_engineer' },
    { label: 'Penetration Tester', value: 'penetration_tester' },
    { label: 'Cybersecurity Analyst', value: 'cybersecurity_analyst' },

    // System Administration
    { label: 'System Administrator', value: 'system_administrator' },
    { label: 'Senior System Administrator', value: 'senior_system_administrator' },
    { label: 'Network Administrator', value: 'network_administrator' },
    { label: 'Database Administrator', value: 'database_administrator' },
    { label: 'Linux Administrator', value: 'linux_administrator' },
    { label: 'Windows Administrator', value: 'windows_administrator' },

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

    // Business Analysis & Strategy
    { label: 'Business Analyst', value: 'business_analyst' },
    { label: 'Senior Business Analyst', value: 'senior_business_analyst' },
    { label: 'Technical Business Analyst', value: 'technical_business_analyst' },
    { label: 'Solutions Architect', value: 'solutions_architect' },
    { label: 'Enterprise Architect', value: 'enterprise_architect' },
    { label: 'Strategy Consultant', value: 'strategy_consultant' },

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

  constructor() {
    this.initializeForms();
  }

  ngOnInit(): void {
    // Sync language from route
    this.syncLanguage();

    // Load countries from API
    this.loadCountries();

    // Check if coming from Google OAuth
    this.route.queryParams.subscribe((params) => {
      if (params['google'] === '1' && params['email']) {
        // Pre-fill form with Google data
        this.googleOAuthData = {
          email: decodeURIComponent(params['email'] || ''),
          first_name: decodeURIComponent(params['first_name'] || ''),
          last_name: decodeURIComponent(params['last_name'] || ''),
        };

        // Pre-fill Step 1 form
        this.step1Form.patchValue({
          email: this.googleOAuthData.email,
          first_name: this.googleOAuthData.first_name,
          last_name: this.googleOAuthData.last_name,
          // Make password optional for Google OAuth users
          password: '',
          password_confirmation: '',
        });

        // Remove password validators for Google OAuth users
        this.step1Form.get('password')?.clearValidators();
        this.step1Form.get('password_confirmation')?.clearValidators();
        this.step1Form.get('password')?.setValidators([]);
        this.step1Form.get('password_confirmation')?.setValidators([]);
        this.step1Form.get('password')?.updateValueAndValidity();
        this.step1Form.get('password_confirmation')?.updateValueAndValidity();

        // Update password match validator to skip when Google OAuth
        // Create a new validator function that handles Google OAuth
        const customPasswordMatchValidator = (
          control: AbstractControl
        ): ValidationErrors | null => {
          if (this.googleOAuthData) {
            return null; // Skip validation for Google OAuth
          }
          const group = control as FormGroup;
          return this.passwordMatchValidator(group);
        };

        this.step1Form.setValidators([customPasswordMatchValidator]);
        this.step1Form.updateValueAndValidity();

        // Clear query params
        this.router.navigate([], {
          relativeTo: this.route,
          queryParams: {},
          replaceUrl: true,
        });
      }
    });
  }

  private setupEmailAvailabilityCheck(): void {
    const emailControl = this.step1Form.get('email');
    if (!emailControl) return;
    this.emailCheckSubscription = emailControl.valueChanges.pipe(
      debounceTime(400),
      switchMap((email: string) => {
        if (!email || !String(email).includes('@')) return of(null);
        return this.authService.checkEmailAvailable(String(email).trim()).pipe(
          map(res => (res.available ? null : { emailTaken: true })),
          catchError(() => of(null))
        );
      })
    ).subscribe(err => {
      if (!emailControl) return;
      if (err) {
        emailControl.setErrors({ ...(emailControl.errors || {}), ...err });
      } else {
        const current = { ...(emailControl.errors || {}) };
        delete current['emailTaken'];
        emailControl.setErrors(Object.keys(current).length ? current : null);
      }
    });
  }

  private initializeForms(): void {
    // Step 1: Basic Information
    this.step1Form = this.fb.group(
      {
        first_name: [
          '',
          [Validators.required, Validators.minLength(2), Validators.pattern(/^[a-zA-Z\s]+$/)],
        ],
        last_name: [
          '',
          [Validators.required, Validators.minLength(2), Validators.pattern(/^[a-zA-Z\s]+$/)],
        ],
        email: ['', [Validators.required, Validators.email]],
        phoneCountryCode: ['+966', [Validators.required]],
        phoneNumber: ['', [Validators.required, Validators.pattern(/^[0-9]+$/)]],
        birth_date: [''],
        gender: [''],
        nationality: ['', [Validators.required]],
        profession: ['', [Validators.required]],
        experience: [null, [Validators.min(0), Validators.max(50)]],
        has_driver_license: [null],
        password: [
          '',
          [
            Validators.required,
            Validators.minLength(8),
            Validators.pattern(/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/),
          ],
        ],
        password_confirmation: ['', [Validators.required]],
        agreeToTerms: [false, [Validators.requiredTrue]],
      },
      {
        validators: (group: FormGroup) => this.passwordMatchValidator(group),
      }
    );

    this.setupEmailAvailabilityCheck();

    // Step 2: Education
    this.step2Form = this.fb.group({
      education_records: this.fb.array([this.createEducationRecordForm()]),
    });

    // Step 3: Work Experience
    this.step3Form = this.fb.group({
      work_experiences: this.fb.array([this.createWorkExperienceForm()]),
    });

    // Step 4: Personal Details
    this.step4Form = this.fb.group({
      currentCountry: ['', [Validators.required]],
      keyskills: [[], this.keyskillsValidator.bind(this)],
      interests: [[]],
      bio: ['', [Validators.maxLength(500)]],
    });

    // Step 5: Job Preferences
    this.step5Form = this.fb.group({
      desired_job_titles: [[]],
      desired_countries: [[]],
    });
  }

  passwordMatchValidator(group: FormGroup): any {
    const password = group.get('password')?.value;
    const confirmPassword = group.get('password_confirmation')?.value;
    return password === confirmPassword ? null : { passwordMismatch: true };
  }

  keyskillsValidator(control: any): any {
    const value = control.value;
    if (!value || (Array.isArray(value) && value.length === 0)) {
      return { required: true };
    }
    return null;
  }

  nextStep(): void {
    if (this.validateCurrentStep()) {
      this.saveCurrentStepData();
      if (this.currentStep() < this.totalSteps) {
        this.currentStep.set(this.currentStep() + 1);
      }
    } else {
      // Mark all fields as touched to show validation errors
      this.markAllFieldsAsTouched();
    }
  }

  previousStep(): void {
    if (this.currentStep() > 1) {
      this.currentStep.set(this.currentStep() - 1);
    }
  }

  private validateCurrentStep(): boolean {
    let form: FormGroup;

    switch (this.currentStep()) {
      case 1:
        form = this.step1Form;
        break;
      case 2:
        form = this.step2Form;
        // For step 2, check if education_records FormArray has valid entries
        const educationArray = form.get('education_records') as FormArray;
        // If no education records, allow proceeding (step is optional)
        if (educationArray.length === 0) {
          return true;
        }
        // If there are education records, at least one must be valid
        const hasValidRecord = educationArray.controls.some((control) => {
          const recordForm = control as FormGroup;
          return recordForm.valid;
        });
        if (!hasValidRecord) {
          // Mark all fields as touched to show validation errors
          educationArray.controls.forEach((control) => {
            const recordForm = control as FormGroup;
            Object.keys(recordForm.controls).forEach((key) => {
              recordForm.get(key)?.markAsTouched();
            });
          });
          return false;
        }
        return true;
      case 3:
        form = this.step3Form;
        // Step 3 is optional - allow proceeding even if form is invalid
        return true;
      case 4:
        form = this.step4Form;
        break;
      case 5:
        form = this.step5Form;
        // Step 5 is optional - allow proceeding even if form is invalid
        return true;
      default:
        return true;
    }

    if (form.invalid) {
      Object.keys(form.controls).forEach((key) => {
        const control = form.get(key);
        control?.markAsTouched();
        // Field validation errors are handled by the template
      });
      return false;
    }

    return true;
  }

  private markAllFieldsAsTouched(): void {
    let form: FormGroup;

    switch (this.currentStep()) {
      case 1:
        form = this.step1Form;
        break;
      case 2:
        form = this.step2Form;
        break;
      case 3:
        form = this.step3Form;
        break;
      case 4:
        form = this.step4Form;
        break;
      case 5:
        form = this.step5Form;
        break;
      default:
        return;
    }

    Object.keys(form.controls).forEach((key) => {
      const control = form.get(key);
      control?.markAsTouched();
    });
  }

  /**
   * Convert profession label to enum value for backend
   */
  private convertProfessionLabelToValue(professionLabel: string): string {
    if (!professionLabel) return '';

    // Find the profession by label
    const profession = this.professions.find(
      (p) => p.label.toLowerCase() === professionLabel.toLowerCase()
    );

    // If found, return the enum value; otherwise return the label (custom profession)
    return profession ? profession.value : professionLabel;
  }

  private saveCurrentStepData(): void {
    switch (this.currentStep()) {
      case 1:
        const step1Data = { ...this.step1Form.value };
        // Convert profession label to enum value if it's a label
        if (step1Data.profession) {
          step1Data.profession = this.convertProfessionLabelToValue(step1Data.profession);
        }
        this.registrationData = { ...this.registrationData, ...step1Data };
        break;
      case 2:
        this.registrationData = { ...this.registrationData, ...this.step2Form.value };
        break;
      case 3:
        this.registrationData = { ...this.registrationData, ...this.step3Form.value };
        break;
      case 4:
        this.registrationData = { ...this.registrationData, ...this.step4Form.value };
        break;
      case 5:
        this.registrationData = { ...this.registrationData, ...this.step5Form.value };
        break;
    }
  }

  onFileSelect(event: any): void {
    const file = event.files[0];
    if (file) {
      this.registrationData.profilePhoto = file;
      this.updateImagePreview(file);
      this.showPhotoAdjustment.set(true);
    }
  }

  savePhoto(): void {
    this.showPhotoAdjustment.set(false);
    this.completeRegistration();
  }

  changePhoto(): void {
    this.showPhotoAdjustment.set(false);
    // Reset file input
    this.registrationData.profilePhoto = undefined;
  }

  completeRegistration(): void {
    this.errorMessage = '';

    // Save current step form into registrationData (in case Complete is used from step 5 or 6)
    this.saveCurrentStepData();

    // Validate all steps before final submission
    if (!this.step1Form.valid) {
      this.errorMessage = 'Please fix all errors in Step 1 before completing registration.';
      this.markAllFieldsAsTouched();
      this.currentStep.set(1);
      return;
    }

    if (!this.step2Form.valid) {
      this.errorMessage = 'Please fix all errors in Step 2 before completing registration.';
      this.markAllFieldsAsTouched();
      this.currentStep.set(2);
      return;
    }

    if (!this.step4Form.valid) {
      this.errorMessage = 'Please fix all errors in Step 4 before completing registration.';
      this.markAllFieldsAsTouched();
      this.currentStep.set(4);
      return;
    }

    // Format birth_date if provided
    let birthDateFormatted = null;
    if (this.registrationData.birth_date) {
      const date = new Date(this.registrationData.birth_date);
      birthDateFormatted = date.toISOString().split('T')[0]; // YYYY-MM-DD format
    }

    // Extract primary education record for required fields
    const primaryEducation =
      this.registrationData.education_records && this.registrationData.education_records.length > 0
        ? this.registrationData.education_records[0]
        : null;

    // Prepare registration data as JSON
    const registrationPayload: any = {
      // Basic info
      first_name: this.registrationData.first_name!,
      last_name: this.registrationData.last_name!,
      email: this.registrationData.email!,
      phoneNumber:
        (this.registrationData.phoneCountryCode || '') + (this.registrationData.phoneNumber || ''),
      birth_date: birthDateFormatted,
      gender: this.registrationData.gender || null,
      role: UserRole.WORKER,

      // Required education fields (from primary education record)
      highestEducation: primaryEducation?.education_level || 'high_school',
      course: primaryEducation?.major || 'Not Specified',
      specialization: primaryEducation?.major || 'Not Specified',
      instituteLocation: primaryEducation?.education_country || 'Not Specified',

      // Education information (full records) - filter out incomplete entries
      education_records:
        this.registrationData.education_records
          ?.filter((record: any) => {
            // Check if all required fields are present and non-empty
            return (
              record.education_level &&
              record.university &&
              record.major &&
              record.education_country
            );
          })
          .map((record: any) => ({
            education_level: record.education_level,
            university: record.university,
            major: record.major,
            education_country: record.education_country,
            graduation_date: record.graduation_date
              ? record.graduation_date.toISOString().split('T')[0]
              : null,
          })) || [],

      // Work experience - filter out incomplete entries (only include entries with all required fields)
      work_experience:
        this.registrationData.work_experiences
          ?.filter((record: any) => {
            // Check if all required fields are present and non-empty
            return (
              record.job_title && record.company_name && record.job_location && record.start_date
            );
          })
          .map((record: any) => ({
            job_title: record.job_title,
            company_name: record.company_name,
            company_industry: record.company_industry || null,
            job_location: record.job_location,
            city: record.city || null,
            start_date: record.start_date
              ? typeof record.start_date === 'string'
                ? record.start_date
                : record.start_date.toISOString().split('T')[0]
              : null,
            end_date: record.end_date
              ? typeof record.end_date === 'string'
                ? record.end_date
                : record.end_date.toISOString().split('T')[0]
              : null,
            is_current_job: record.is_current_job || false,
            description: record.description || null,
          })) || [],

      // Personal information (infer nationality from currentCountry when CV parse returned null)
      nationality:
        this.registrationData.nationality ||
        this.inferNationalityFromCountry(this.registrationData.currentCountry) ||
        null,
      currentCountry: this.registrationData.currentCountry!,
      profession: this.convertProfessionLabelToValue(this.registrationData.profession!),
      experience: this.registrationData.experience || 0,
      has_driver_license: this.registrationData.has_driver_license,
      keyskills: this.registrationData.keyskills || [],
      interests: this.registrationData.interests || [],
      languages: this.registrationData.languages || [],
      bio: this.registrationData.bio || null,

      // Job preferences
      desired_job_titles: this.registrationData.desired_job_titles || [],
      desired_countries: this.registrationData.desired_countries || [],
    };

    // Add password fields only if not from Google OAuth
    if (!this.googleOAuthData) {
      registrationPayload.password = this.registrationData.password!;
      registrationPayload.password_confirmation = this.registrationData.password_confirmation!;
    } else {
      // For Google OAuth, indicate this is a Google registration
      registrationPayload.google_oauth = true;
    }

    this.authService.multiStepRegister(registrationPayload).subscribe({
      next: (response) => {
        // After successful registration, upload profile photo and/or CV if available
        if (this.registrationData.profilePhoto) {
          // Profile photo upload will chain CV upload and then navigate
          this.uploadProfilePhotoAfterRegistration();
        } else {
          // No photo to upload, but we may still have a CV file to upload
          this.uploadCVAfterRegistrationAndNavigate();
        }
      },
      error: (error) => {
        if (error.status === 422 && error.error?.errors) {
          const validationErrors = error.error.errors;
          const errorMessages: string[] = [];

          const emailErrors = validationErrors['email'];
          if (emailErrors && Array.isArray(emailErrors)) {
            const emailControl = this.step1Form.get('email');
            if (emailControl) {
              emailControl.setErrors({ ...(emailControl.errors || {}), emailTaken: true });
              emailControl.markAsTouched();
            }
            this.currentStep.set(1);
          }

          Object.keys(validationErrors).forEach((field) => {
            const messages = validationErrors[field];
            if (Array.isArray(messages)) {
              errorMessages.push(...messages);
            }
          });

          this.errorMessage =
            errorMessages.join(' ') || 'Validation failed. Please check your input.';
        } else {
          this.errorMessage =
            error.error?.message || error.message || 'Registration failed. Please try again.';
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
      },
    });
  }

  private generateNameFromEmail(email: string): string {
    const localPart = email.split('@')[0];
    return localPart.replace(/[._-]/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
  }

  getProgressPercentage(): number {
    return Math.round((this.currentStep() / this.totalSteps) * 100);
  }

  hasFieldValue(form: FormGroup | any, fieldName: string): boolean {
    const control = form.get ? form.get(fieldName) : form;
    const value = control?.value;
    return value !== null && value !== undefined && value !== '';
  }

  isFieldInvalid(form: FormGroup | any, fieldName: string): boolean {
    const field = form.get ? form.get(fieldName) : form[fieldName];
    return !!(field && field.invalid && (field.dirty || field.touched));
  }

  getFieldError(form: FormGroup | any, fieldName: string): string {
    const field = form.get ? form.get(fieldName) : form[fieldName];
    if (field?.hasError('required')) {
      return `${this.capitalize(fieldName)} is required`;
    }
    if (field?.hasError('email')) {
      return 'Please enter a valid email address';
    }
    if (field?.hasError('emailTaken')) {
      return this.translateService.instant('auth.step_by_step.email_already_registered') || 'This email is already registered. Please sign in or use a different email.';
    }
    if (field?.hasError('minlength')) {
      const minLength = field.errors?.['minlength'].requiredLength;
      return `${this.capitalize(fieldName)} must be at least ${minLength} characters`;
    }
    if (fieldName === 'password_confirmation' && form.hasError('passwordMismatch')) {
      return 'Passwords do not match';
    }
    return '';
  }

  getPasswordError(form: FormGroup, fieldName: string): string {
    const field = form.get(fieldName);
    if (field?.hasError('required')) {
      return 'Password is required';
    }
    if (field?.hasError('minlength')) {
      return 'Password must be at least 8 characters';
    }
    if (field?.hasError('pattern')) {
      return 'Password must contain uppercase, lowercase, number, and special character';
    }
    return '';
  }

  // Password validation helper methods
  hasMinLength(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return password.length >= 8;
  }

  hasLowercase(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return /[a-z]/.test(password);
  }

  hasUppercase(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return /[A-Z]/.test(password);
  }

  hasNumber(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return /\d/.test(password);
  }

  hasSpecialChar(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return /[@$!%*?&]/.test(password);
  }

  /**
   * Fisher-Yates shuffle algorithm for truly random shuffling
   */
  private shuffleArray<T>(array: T[]): T[] {
    const shuffled = [...array];
    for (let i = shuffled.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
    }
    return shuffled;
  }

  /**
   * Generate a secure password that meets all requirements
   * Each password is unique with variable length (12-16 characters)
   */
  generateSecurePassword(): string {
    const lowercase = 'abcdefghijklmnopqrstuvwxyz';
    const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    const numbers = '0123456789';
    const specialChars = '@$!%*?&';
    const allChars = lowercase + uppercase + numbers + specialChars;

    // Variable password length between 12-16 characters for more variety
    const passwordLength = 12 + Math.floor(Math.random() * 5); // 12, 13, 14, 15, or 16

    // Ensure at least one of each required character type
    const requiredChars: string[] = [];
    requiredChars.push(lowercase[Math.floor(Math.random() * lowercase.length)]);
    requiredChars.push(uppercase[Math.floor(Math.random() * uppercase.length)]);
    requiredChars.push(numbers[Math.floor(Math.random() * numbers.length)]);
    requiredChars.push(specialChars[Math.floor(Math.random() * specialChars.length)]);

    // Fill the rest with random characters from all character sets
    const remainingLength = passwordLength - requiredChars.length;
    const randomChars: string[] = [];
    for (let i = 0; i < remainingLength; i++) {
      randomChars.push(allChars[Math.floor(Math.random() * allChars.length)]);
    }

    // Combine required and random characters
    const allPasswordChars = [...requiredChars, ...randomChars];

    // Use Fisher-Yates shuffle for truly random character positions
    const shuffled = this.shuffleArray(allPasswordChars);

    return shuffled.join('');
  }

  /**
   * Toggle password visibility for Create Password field
   */
  togglePasswordVisibility(): void {
    this.showPassword.set(!this.showPassword());
  }

  /**
   * Toggle password visibility for Confirm Password field
   */
  toggleConfirmPasswordVisibility(): void {
    this.showConfirmPassword.set(!this.showConfirmPassword());
  }

  /**
   * Check if Step 1 required fields are valid
   */
  isStep1Valid(): boolean {
    return this.step1Form.valid;
  }

  /**
   * Register with only Step 1 required fields and complete profile later
   */
  registerNowCompleteLater(): void {
    this.errorMessage = '';

    // Validate Step 1 required fields
    if (!this.step1Form.valid) {
      this.errorMessage = 'Please fill all required fields before registering.';
      this.markAllFieldsAsTouched();
      return;
    }

    // Save Step 1 data
    this.saveCurrentStepData();

    // Format birth_date if provided
    let birthDateFormatted = null;
    if (this.registrationData.birth_date) {
      const date = new Date(this.registrationData.birth_date);
      birthDateFormatted = date.toISOString().split('T')[0]; // YYYY-MM-DD format
    }

    // Prepare minimal registration payload with only Step 1 required fields
    const registrationPayload: any = {
      // Basic info (required)
      first_name: this.registrationData.first_name!,
      last_name: this.registrationData.last_name!,
      email: this.registrationData.email!,
      phoneNumber:
        (this.registrationData.phoneCountryCode || '') + (this.registrationData.phoneNumber || ''),
      birth_date: birthDateFormatted,
      gender: this.registrationData.gender || null,
      role: UserRole.WORKER,

      // Required fields from Step 1 (infer nationality from currentCountry when empty)
      nationality:
        this.registrationData.nationality ||
        this.inferNationalityFromCountry(this.registrationData.currentCountry) ||
        null,
      profession: this.convertProfessionLabelToValue(this.registrationData.profession!),
      experience: this.registrationData.experience || 0,
      has_driver_license: this.registrationData.has_driver_license,

      // Default values for required fields that will be completed later
      highestEducation: 'high_school', // Default value
      course: 'Not Specified',
      specialization: 'Not Specified',
      instituteLocation: 'Not Specified',
      currentCountry: this.registrationData.currentCountry || 'Not Specified',
      keyskills: ['communication'], // Default skill - user can update later

      // Empty arrays for optional fields
      education_records: [],
      work_experience: [],
      interests: [],
      languages: [],
      bio: null,
      desired_job_titles: [],
      desired_countries: [],

      // Flag to indicate incomplete profile
      complete_profile_later: true,
    };

    // Add password fields only if not from Google OAuth
    if (!this.googleOAuthData) {
      registrationPayload.password = this.registrationData.password!;
      registrationPayload.password_confirmation = this.registrationData.password_confirmation!;
    } else {
      // For Google OAuth, indicate this is a Google registration
      registrationPayload.google_oauth = true;
    }

    this.authService.multiStepRegister(registrationPayload).subscribe({
      next: (response) => {
        // Navigate to dashboard - user can complete profile later
        this.router.navigate(['/worker/dashboard'], {
          queryParams: { profile_incomplete: true },
        });
      },
      error: (error) => {
        if (error.status === 422 && error.error?.errors) {
          const validationErrors = error.error.errors;
          const errorMessages: string[] = [];

          const emailErrors = validationErrors['email'];
          if (emailErrors && Array.isArray(emailErrors)) {
            const emailControl = this.step1Form.get('email');
            if (emailControl) {
              emailControl.setErrors({ ...(emailControl.errors || {}), emailTaken: true });
              emailControl.markAsTouched();
            }
            this.currentStep.set(1);
          }

          Object.keys(validationErrors).forEach((field) => {
            const messages = validationErrors[field];
            if (Array.isArray(messages)) {
              errorMessages.push(...messages);
            }
          });

          this.errorMessage =
            errorMessages.join(' ') || 'Validation failed. Please check your input.';
        } else {
          this.errorMessage =
            error.error?.message || error.message || 'Registration failed. Please try again.';
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
      },
    });
  }

  /**
   * Suggest a password and auto-fill both password fields
   * Generates a new unique password each time it's called
   */
  suggestPassword(): void {
    // Generate a new unique password each time
    let suggestedPassword = this.generateSecurePassword();

    // Ensure the password is different from the current one (if any)
    const currentPassword = this.step1Form.get('password')?.value || '';
    let attempts = 0;
    const maxAttempts = 10;

    // If there's a current password, try to generate a different one
    while (suggestedPassword === currentPassword && attempts < maxAttempts) {
      suggestedPassword = this.generateSecurePassword();
      attempts++;
    }

    // Set both password fields
    this.step1Form.patchValue({
      password: suggestedPassword,
      password_confirmation: suggestedPassword,
    });

    // Mark fields as touched to trigger validation
    this.step1Form.get('password')?.markAsTouched();
    this.step1Form.get('password_confirmation')?.markAsTouched();

    // Update form validity
    this.step1Form.updateValueAndValidity();
  }

  private capitalize(str: string): string {
    return str
      .replace('_', ' ')
      .split(' ')
      .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ');
  }

  updateEmailDomain(domain: string): void {
    const currentEmail = this.step1Form.get('email')?.value || '';
    const localPart = currentEmail.split('@')[0] || '';
    this.step1Form.patchValue({
      email: localPart + '@' + domain,
    });
  }

  getImagePreview(): string | null {
    return this.imagePreviewUrl;
  }

  updateImagePreview(file: File | null): void {
    // Clean up previous blob URL
    if (this.imagePreviewUrl) {
      URL.revokeObjectURL(this.imagePreviewUrl);
      this.imagePreviewUrl = null;
    }

    // Create new blob URL if file exists
    if (file) {
      this.imagePreviewUrl = URL.createObjectURL(file);
    }
  }

  ngOnDestroy(): void {
    this.emailCheckSubscription?.unsubscribe();
    if (this.imagePreviewUrl) {
      URL.revokeObjectURL(this.imagePreviewUrl);
    }
  }

  // Education Records Management
  get educationRecordsArray(): FormArray {
    return this.step2Form.get('education_records') as FormArray;
  }

  private createEducationRecordForm(record: any = {}): FormGroup {
    return this.fb.group({
      education_level: [record.education_level || '', Validators.required],
      university: [record.university || '', Validators.required],
      major: [record.major || '', Validators.required],
      education_country: [record.education_country || '', Validators.required],
      graduation_date: [
        record.graduation_date ? new Date(record.graduation_date) : null,
        Validators.required,
      ],
    });
  }

  addEducationRecord(): void {
    const educationArray = this.step2Form.get('education_records') as FormArray;
    educationArray.push(this.createEducationRecordForm());
  }

  removeEducationRecord(index: number): void {
    const educationArray = this.step2Form.get('education_records') as FormArray;
    if (educationArray.length > 1) {
      educationArray.removeAt(index);
    }
  }

  // Work Experience Records Management
  get workExperienceArray(): FormArray {
    return this.step3Form.get('work_experiences') as FormArray;
  }

  private createWorkExperienceForm(record: any = {}): FormGroup {
    return this.fb.group({
      job_title: [record.job_title || ''], // Optional
      company_name: [record.company_name || ''], // Optional
      company_industry: [record.company_industry || ''], // Optional
      job_location: [record.job_location || ''], // Optional
      city: [record.city || ''], // Optional
      start_date: [record.start_date ? new Date(record.start_date) : null], // Optional
      end_date: [record.end_date ? new Date(record.end_date) : null], // Optional
      is_current_job: [record.is_current_job || false],
      description: [record.description || ''],
    });
  }

  addWorkExperienceRecord(): void {
    const workArray = this.step3Form.get('work_experiences') as FormArray;
    workArray.push(this.createWorkExperienceForm());
  }

  removeWorkExperienceRecord(index: number): void {
    const workArray = this.step3Form.get('work_experiences') as FormArray;
    if (workArray.length > 1) {
      workArray.removeAt(index);
    }
  }

  /**
   * Handle Google Sign Up - redirects to Google OAuth with multi-step flag
   * This is a secure OAuth flow - the URL is controlled by the application, not user input
   */
  onGoogleSignUp(event?: Event): void {
    if (event) {
      event.preventDefault();
      event.stopPropagation();
    }

    try {
      // Verify environment API URL is set (security check)
      if (!environment.apiUrl) {
        // console.error('Environment API URL is not set!');
        this.errorMessage = 'Configuration error. Please contact support.';
        return;
      }

      // Validate that the API URL is from a trusted source (not user input)
      // This prevents open redirect vulnerabilities
      const apiUrl = environment.apiUrl.trim();

      // Basic URL validation - ensure it's a valid URL format
      try {
        new URL(apiUrl);
      } catch {
        // console.error('Invalid API URL format!');
        this.errorMessage = 'Configuration error. Please contact support.';
        return;
      }

      // Construct OAuth URL - all parts are controlled by the application
      // role=worker and from_multi_step=1 are safe, predefined values
      const googleOAuthUrl = `${apiUrl}/auth/google?role=worker&from_multi_step=1`;

      // Use window.location.assign() instead of .href for better security
      // This is the recommended way for programmatic navigation
      window.location.assign(googleOAuthUrl);
    } catch (error) {
      //console.error('Error initiating Google OAuth:', error);
      this.errorMessage = 'Failed to initiate Google sign up. Please try again.';
    }
  }

  /**
   * Handle voice data extraction
   */
  onVoiceDataExtracted(data: any): void {
    if (!data) return;
    // Kept for backward compatibility if needed in the future
  }

  /**
   * Voice handlers for individual fields (First Name, Last Name, Nationality, Profession)
   * Each recorder will only update its corresponding field.
   * Falls back to parsing raw_text if extraction fails.
   */
  onVoiceFirstName(data: any): void {
    const rawText = data?.raw_text || '';

    let firstName: string | null = null;

    // First try to use extracted data
    if (data?.first_name) {
      firstName = data.first_name;
    }

    // Fallback: Try to extract first name from raw_text
    // For first name field, we ONLY want the first name, even if user says full name
    if (!firstName && rawText) {
      // Extract first name only - take the first word or first part of the text
      firstName = this.extractFirstNameFromText(rawText);
    }

    // Update ONLY the first_name field
    if (firstName && this.isValidName(firstName)) {
      this.step1Form.patchValue({ first_name: firstName });

      // Show success message
      try {
        this.messageService.add({
          severity: 'success',
          summary: 'First Name Updated',
          detail: `First name set to: ${firstName}`,
          life: 3000,
        });
      } catch (e) {}
    } else {
      // console.warn('Could not extract first name from data:', data);
      // Show the raw text to user so they can manually enter it
      if (rawText) {
        try {
          this.messageService.add({
            severity: 'info',
            summary: 'Transcription',
            detail: `Heard: "${rawText}". Please enter your first name manually.`,
            life: 5000,
          });
        } catch (e) {}
      }
    }
  }

  onVoiceLastName(data: any): void {
    const rawText = data?.raw_text || '';
    let lastName: string | null = null;

    // First try to use extracted data
    if (data?.last_name) {
      lastName = data.last_name;
    }

    // Fallback: Try to extract last name from raw_text
    // For last name field, we ONLY want the last name
    if (!lastName && rawText) {
      lastName = this.extractLastNameFromText(rawText);
    }

    // Update ONLY the last_name field
    if (lastName && this.isValidName(lastName)) {
      this.step1Form.patchValue({ last_name: lastName });

      // Show success message
      try {
        this.messageService.add({
          severity: 'success',
          summary: 'Last Name Updated',
          detail: `Last name set to: ${lastName}`,
          life: 3000,
        });
      } catch (e) {}
    } else if (rawText) {
      try {
        this.messageService.add({
          severity: 'info',
          summary: 'Transcription',
          detail: `Heard: "${rawText}". Please enter your last name manually.`,
          life: 5000,
        });
      } catch (e) {}
    }
  }

  /**
   * Extract full name (first + last) from text
   */
  private extractFullNameFromText(
    text: string
  ): { firstName: string | null; lastName: string | null } | null {
    if (!text) return null;

    // Pattern: "my name is [first] [last]" or "اسمي [first] [last]"
    const patterns = [
      /(?:my\s+name\s+is|اسمي|اسمي هو|my name)\s+([a-z\u0600-\u06FF]+)\s+([a-z\u0600-\u06FF]+)/i,
      /^([a-z\u0600-\u06FF]+)\s+([a-z\u0600-\u06FF]+)$/i, // Two words: first and last
    ];

    for (const pattern of patterns) {
      const match = text.match(pattern);
      if (match && match[1] && match[2]) {
        return {
          firstName: this.capitalizeFirst(match[1].trim()),
          lastName: this.capitalizeFirst(match[2].trim()),
        };
      }
    }

    // If text has 2-3 words, assume first is first name, last is last name
    const words = text
      .trim()
      .split(/\s+/)
      .filter((w) => w.length > 0);
    if (words.length >= 2) {
      return {
        firstName: this.capitalizeFirst(words[0]),
        lastName: this.capitalizeFirst(words[words.length - 1]),
      };
    }

    return null;
  }

  /**
   * Extract first name from text using common patterns
   * This method extracts ONLY the first name, even if a full name is spoken
   */
  private extractFirstNameFromText(text: string): string | null {
    if (!text) return null;

    const trimmedText = text.trim();
    if (!trimmedText) return null;

    // Pattern: "my name is [first]" or "اسمي [first]" - extract just the first name
    const patterns = [/(?:my\s+name\s+is|اسمي|اسمي هو|my name)\s+([a-z\u0600-\u06FF]+)/i];

    for (const pattern of patterns) {
      const match = trimmedText.match(pattern);
      if (match && match[1]) {
        return this.capitalizeFirst(match[1].trim());
      }
    }

    // If text contains multiple words, take the first word only
    const words = trimmedText.split(/\s+/).filter((w) => w.length > 0);
    if (words.length >= 1) {
      // Always take the first word as the first name
      return this.capitalizeFirst(words[0]);
    }

    return null;
  }

  /**
   * Extract last name from text using common patterns
   */
  private extractLastNameFromText(text: string): string | null {
    if (!text) return null;

    const lowerText = text.toLowerCase().trim();

    // Pattern: "my name is [first] [last]" or "اسمي [first] [last]"
    const patterns = [
      /(?:my\s+name\s+is|اسمي|اسمي هو|my name)\s+[a-z\u0600-\u06FF]+\s+([a-z\u0600-\u06FF]+)/i,
    ];

    for (const pattern of patterns) {
      const match = text.match(pattern);
      if (match && match[1]) {
        return this.capitalizeFirst(match[1].trim());
      }
    }

    // If text is simple (2-3 words), take the last word
    const words = text.trim().split(/\s+/);
    if (words.length >= 2 && words.length <= 3) {
      return this.capitalizeFirst(words[words.length - 1]);
    }

    return null;
  }

  /**
   * Extract profession from text
   */
  private extractProfessionFromText(text: string): string | null {
    if (!text) return null;

    const trimmedText = text.trim().toLowerCase();

    // Remove common phrases
    const cleanedText = trimmedText
      .replace(/^(my|the|a|an|i am|i'm|i work as|my profession is|مهنتي|أنا)\s+/i, '')
      .trim();

    // Return the cleaned text (could be multiple words like "software engineer")
    return cleanedText || null;
  }

  /**
   * Extract nationality from text
   */
  private extractNationalityFromText(text: string): string | null {
    if (!text) return null;

    const trimmedText = text.trim().toLowerCase();

    // Remove common phrases
    const cleanedText = trimmedText
      .replace(/^(my|i am|i'm|from|nationality is|جنسيتي|أنا من)\s+/i, '')
      .trim();

    // Return the cleaned text
    return cleanedText || null;
  }

  /**
   * Infer nationality enum value from current country string (e.g. from CV: "Saudi Arabia" -> "saudi").
   * Used when CV parse returns nationality: null but current_country is set.
   */
  private inferNationalityFromCountry(country: string | null | undefined): string | null {
    if (!country || typeof country !== 'string') return null;
    const c = country.toLowerCase().trim();
    const found = this.nationalities.find(
      (n) =>
        n.label.toLowerCase().includes(c) ||
        c.includes(n.label.toLowerCase()) ||
        n.value.toLowerCase() === c.replace(/\s+/g, '_')
    );
    return found ? found.value : null;
  }

  /**
   * Capitalize first letter of a string
   */
  private capitalizeFirst(str: string): string {
    if (!str) return str;
    return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
  }

  /**
   * Validate if transcription text makes sense for a name
   */
  private isValidNameTranscription(text: string): boolean {
    if (!text || text.trim().length === 0) {
      return false;
    }

    const lowerText = text.toLowerCase().trim();

    // Reject common phrases that are clearly not names
    const invalidPhrases = [
      'اشتركوا في القناة', // Subscribe to the channel
      'subscribe to the channel',
      'subscribe',
      'اشترك',
      'في القناة',
      'القناة',
      'channel',
      'click',
      'اضغط',
      'like',
      'اعجاب',
      'share',
      'شارك',
      'comment',
      'تعليق',
    ];

    for (const phrase of invalidPhrases) {
      if (lowerText.includes(phrase.toLowerCase())) {
        // console.warn('Rejected transcription - contains invalid phrase:', phrase);
        return false;
      }
    }

    // Check if text is too long (names are usually short)
    if (text.length > 50) {
      // console.warn('Rejected transcription - too long for a name:', text.length);
      return false;
    }

    // Check if it contains name-like patterns
    const namePatterns = [
      /(?:my\s+name\s+is|اسمي|اسمي هو|my name|اسم)/i,
      /^[a-z\u0600-\u06FF]{2,20}\s+[a-z\u0600-\u06FF]{2,20}$/i, // Two words that look like names
    ];

    for (const pattern of namePatterns) {
      if (pattern.test(text)) {
        return true;
      }
    }

    // If it's just 1-3 words and doesn't match invalid phrases, accept it
    const words = text
      .trim()
      .split(/\s+/)
      .filter((w) => w.length > 0);
    if (words.length >= 1 && words.length <= 3) {
      // Check if words are reasonable length for names (2-20 characters)
      const allWordsValid = words.every((w) => w.length >= 2 && w.length <= 20);
      if (allWordsValid) {
        return true;
      }
    }

    // console.warn('Rejected transcription - does not match name patterns:', text);
    return false;
  }

  /**
   * Validate if a string is a valid name
   */
  private isValidName(name: string): boolean {
    if (!name || name.trim().length === 0) {
      return false;
    }

    // Names should be 2-30 characters
    if (name.length < 2 || name.length > 30) {
      return false;
    }

    // Should contain only letters (English or Arabic) and possibly spaces/hyphens
    const nameRegex = /^[a-z\u0600-\u06FF\s\-']+$/i;
    return nameRegex.test(name);
  }

  /**
   * Show transcription preview to user before auto-filling
   */
  private showTranscriptionPreview(text: string, field: string): void {
    // For now, just log it. You could show a dialog or toast here
    //console.warn(`Transcription preview for ${field}:`, text);
    //console.warn('This transcription does not appear to be a valid name. Please try recording again or type manually.');
    // You could show a toast notification here if MessageService is available
    // this.messageService?.add({
    //   severity: 'warn',
    //   summary: 'Invalid Transcription',
    //   detail: 'The recorded text does not appear to be a name. Please try again or type manually.',
    //   life: 5000
    // });
  }

  onVoiceProfession(data: any): void {
    const rawText = data?.raw_text || '';
    let professionValue: string | null = null;

    // First try to use extracted data
    if (data?.profession) {
      professionValue = String(data.profession);
    }

    // Fallback: Try to extract profession from raw_text
    // For profession field, we ONLY want the profession
    if (!professionValue && rawText) {
      professionValue = this.extractProfessionFromText(rawText);
    }

    // Try to match with profession options from dropdown
    if (professionValue) {
      const professionSpoken = professionValue.toLowerCase().trim();

      // Find best match from dropdown options
      // Try exact match first, then partial match, then fuzzy match
      let profession = this.professions.find((p) => {
        const labelLower = p.label.toLowerCase();
        const valueLower = p.value.toLowerCase();
        return (
          labelLower === professionSpoken ||
          valueLower === professionSpoken ||
          labelLower.replace(/\s+/g, '_') === professionSpoken ||
          valueLower.replace(/_/g, ' ') === professionSpoken
        );
      });

      // If no exact match, try partial match
      if (!profession) {
        profession = this.professions.find((p) => {
          const labelLower = p.label.toLowerCase();
          const valueLower = p.value.toLowerCase();
          return (
            labelLower.includes(professionSpoken) ||
            professionSpoken.includes(labelLower) ||
            valueLower.includes(professionSpoken) ||
            professionSpoken.includes(valueLower) ||
            labelLower.replace(/\s+/g, ' ').includes(professionSpoken) ||
            valueLower.replace(/_/g, ' ').includes(professionSpoken)
          );
        });
      }

      // If still no match, try word-by-word matching
      if (!profession && professionSpoken.split(/\s+/).length > 1) {
        const spokenWords = professionSpoken.split(/\s+/);
        profession = this.professions.find((p) => {
          const labelWords = p.label.toLowerCase().split(/\s+/);
          // Check if all spoken words appear in label
          return spokenWords.every((word) =>
            labelWords.some((labelWord) => labelWord.includes(word) || word.includes(labelWord))
          );
        });
      }

      if (profession) {
        this.step1Form.patchValue({ profession: profession.value });

        // Show success message
        try {
          this.messageService.add({
            severity: 'success',
            summary: 'Profession Updated',
            detail: `Profession set to: ${profession.label}`,
            life: 3000,
          });
        } catch (e) {}
      } else {
        // If no match found, allow custom profession
        this.step1Form.patchValue({ profession: professionValue });

        try {
          this.messageService.add({
            severity: 'success',
            summary: 'Custom Profession Set',
            detail: `Profession set to: "${professionValue}". It will be automatically classified as skilled or unskilled.`,
            life: 4000,
          });
        } catch (e) {}
      }
    } else if (rawText) {
      // Try to extract and use the raw text as custom profession
      const extracted = this.extractProfessionFromText(rawText);
      if (extracted) {
        this.step1Form.patchValue({ profession: extracted });
        try {
          this.messageService.add({
            severity: 'info',
            summary: 'Profession Set',
            detail: `Profession set to: "${extracted}". It will be automatically classified.`,
            life: 4000,
          });
        } catch (e) {}
      } else {
        try {
          this.messageService.add({
            severity: 'info',
            summary: 'No Profession Detected',
            detail: `Heard: "${rawText}". Please try speaking your profession clearly or type it manually.`,
            life: 5000,
          });
        } catch (e) {}
      }
    }
  }

  /**
   * Filter professions for autocomplete
   */
  filterProfessions(event: any): void {
    const query = event.query?.toLowerCase() || '';

    if (!query) {
      this.filteredProfessions = this.professions.slice(0, 20);
      return;
    }

    // Filter professions that match the query
    this.filteredProfessions = this.professions
      .filter((p) => {
        const label = p.label.toLowerCase();
        const value = p.value.toLowerCase();
        return label.includes(query) || value.includes(query);
      })
      .slice(0, 20);
  }

  /**
   * Get profession display value for autocomplete
   */
  getProfessionDisplayValue(value: string): string {
    if (!value) return '';

    // Check if it's an enum value
    const profession = this.professions.find((p) => p.value === value);
    if (profession) {
      return profession.label;
    }

    // Otherwise return the custom value
    return value;
  }

  /**
   * Handle profession selection from autocomplete
   */
  onProfessionSelect(event: any): void {
    if (event && typeof event === 'object' && 'value' in event) {
      // Selected from dropdown list - store the enum value
      this.step1Form.patchValue({ profession: event.value });
    } else if (typeof event === 'string') {
      // Custom typed profession - store the string directly
      this.step1Form.patchValue({ profession: event });
    } else if (event && typeof event === 'object' && 'label' in event) {
      // Fallback: if object has label but no value, use label as custom profession
      this.step1Form.patchValue({ profession: event.label });
    }
  }

  /**
   * Handle profession clear
   */
  onProfessionClear(): void {
    this.step1Form.patchValue({ profession: '' });
    this.filteredProfessions = [];
  }

  onVoiceNationality(data: any): void {
    const rawText = data?.raw_text || '';
    let nationalityValue: string | null = null;

    // First try to use extracted data
    if (data?.nationality) {
      nationalityValue = String(data.nationality);
    }

    // Fallback: Try to extract nationality from raw_text
    // For nationality field, we ONLY want the nationality
    if (!nationalityValue && rawText) {
      nationalityValue = this.extractNationalityFromText(rawText);
    }

    // Try to match with nationality options from dropdown
    if (nationalityValue) {
      const nationalitySpoken = nationalityValue.toLowerCase().trim();

      // Find best match from dropdown options
      // Try exact match first, then partial match
      let nationality = this.nationalities.find((n) => {
        const labelLower = n.label.toLowerCase();
        const valueLower = n.value.toLowerCase();
        return (
          labelLower === nationalitySpoken ||
          valueLower === nationalitySpoken ||
          labelLower === nationalitySpoken + 'i' || // Handle "Saudi" vs "Saudi"
          labelLower === nationalitySpoken + 'an' || // Handle "Jordan" vs "Jordanian"
          labelLower === nationalitySpoken + 'ese'
        ); // Handle "China" vs "Chinese"
      });

      // If no exact match, try partial match
      if (!nationality) {
        nationality = this.nationalities.find((n) => {
          const labelLower = n.label.toLowerCase();
          const valueLower = n.value.toLowerCase();
          return (
            labelLower.includes(nationalitySpoken) ||
            nationalitySpoken.includes(labelLower) ||
            valueLower.includes(nationalitySpoken) ||
            nationalitySpoken.includes(valueLower) ||
            // Handle common variations
            labelLower.replace(/ian$|ese$|i$|an$/, '') === nationalitySpoken ||
            nationalitySpoken.replace(/ian$|ese$|i$|an$/, '') === labelLower
          );
        });
      }

      // Try matching country names to nationalities (e.g., "Saudi Arabia" -> "Saudi")
      if (!nationality) {
        const countryToNationality: { [key: string]: string } = {
          'saudi arabia': 'saudi',
          'united arab emirates': 'emirati',
          uae: 'emirati',
          qatar: 'qatari',
          kuwait: 'kuwaiti',
          bahrain: 'bahraini',
          oman: 'omani',
          yemen: 'yemeni',
          lebanon: 'lebanese',
          jordan: 'jordanian',
          syria: 'syrian',
          iraq: 'iraqi',
          iran: 'iranian',
          turkey: 'turkish',
          israel: 'israeli',
          palestine: 'palestinian',
          egypt: 'egyptian',
          libya: 'libyan',
          tunisia: 'tunisian',
          algeria: 'algerian',
          morocco: 'moroccan',
          sudan: 'sudanese',
          india: 'indian',
          pakistan: 'pakistani',
          bangladesh: 'bangladeshi',
          philippines: 'filipino',
          'sri lanka': 'sri lankan',
          nepal: 'nepalese',
          'united states': 'american',
          usa: 'american',
          'united kingdom': 'british',
          uk: 'british',
          canada: 'canadian',
          australia: 'australian',
          germany: 'german',
          france: 'french',
        };

        const normalizedSpoken = nationalitySpoken.toLowerCase();
        const mappedNationality = countryToNationality[normalizedSpoken];

        if (mappedNationality) {
          nationality = this.nationalities.find(
            (n) =>
              n.value.toLowerCase() === mappedNationality ||
              n.label.toLowerCase() === mappedNationality
          );
        }
      }

      if (nationality) {
        this.step1Form.patchValue({ nationality: nationality.value });

        // Show success message
        try {
          this.messageService.add({
            severity: 'success',
            summary: 'Nationality Updated',
            detail: `Nationality set to: ${nationality.label}`,
            life: 3000,
          });
        } catch (e) {}
      } else {
        // Show helpful message
        try {
          this.messageService.add({
            severity: 'warn',
            summary: 'Nationality Not Found',
            detail: `Heard: "${rawText}". Please select your nationality from the dropdown.`,
            life: 6000,
          });
        } catch (e) {}
      }
    } else if (rawText) {
      try {
        this.messageService.add({
          severity: 'info',
          summary: 'No Nationality Detected',
          detail: `Heard: "${rawText}". Please try speaking your nationality clearly or select from the dropdown.`,
          life: 5000,
        });
      } catch (e) {}
    }
  }

  /**
   * Handle CV file selection and parsing
   */
  onCVSelected(event: any): void {
    // PrimeNG FileUpload passes files in event.files array
    const file = event.files?.[0] || event.currentFiles?.[0];

    if (!file) {
      this.cvParseError.set('No file selected. Please try again.');
      return;
    }

    // Store selected file name for display
    this.selectedCVFileName.set(file.name);
    // Keep a reference to the actual file so we can upload it after registration
    this.selectedCVFile = file;

    // Validate file type - accept PDF and also check file extension as fallback
    const validTypes = ['application/pdf'];
    const validExtensions = ['.pdf'];
    const fileName = file.name.toLowerCase();
    const hasValidExtension = validExtensions.some((ext) => fileName.endsWith(ext));

    if (!validTypes.includes(file.type) && !hasValidExtension) {
      const errorMsg = 'Please upload a PDF file (.pdf)';
      this.cvParseError.set(errorMsg);
      this.messageService.add({
        severity: 'error',
        summary: 'Invalid File Type',
        detail: errorMsg,
        life: 5000,
      });
      return;
    }

    // Validate file size (10MB max)
    const maxSize = 10485760; // 10MB in bytes
    if (file.size > maxSize) {
      const errorMsg = `File size must be less than 10MB. Your file is ${(
        file.size /
        1024 /
        1024
      ).toFixed(2)}MB`;
      this.cvParseError.set(errorMsg);
      this.messageService.add({
        severity: 'error',
        summary: 'File Too Large',
        detail: errorMsg,
        life: 5000,
      });
      return;
    }

    // Clear previous errors and start parsing
    this.isParsingCV.set(true);
    this.cvParseError.set('');

    this.messageService.add({
      severity: 'info',
      summary: 'Parsing CV',
      detail: 'Please wait while we extract information from your CV...',
      life: 3000,
    });

    this.cvParseService.parseCV(file).subscribe({
      next: (parsedData: ParsedCVData) => {
        this.fillFormFromCVData(parsedData);
        this.isParsingCV.set(false);

        // Count how many fields were filled
        const fieldsFilled = this.countFilledFields(parsedData);

        this.messageService.add({
          severity: 'success',
          summary: 'CV Parsed Successfully',
          detail: `Extracted ${fieldsFilled} field(s) from your CV. Please review and complete any missing information.`,
          life: 5000,
        });
      },
      error: (error) => {
        // console.error('CV parsing error:', error);
        const errorMessage =
          error.error?.message ||
          error.message ||
          'Failed to parse CV. Please ensure the file is readable and try again.';

        this.cvParseError.set(errorMessage);
        this.isParsingCV.set(false);

        this.messageService.add({
          severity: 'error',
          summary: 'CV Parsing Failed',
          detail: errorMessage,
          life: 7000,
        });
      },
    });
  }

  /**
   * Handle CV upload errors from PrimeNG FileUpload component
   */
  onCVUploadError(event: any): void {
    // console.error('CV upload error event:', event);
    let errorMessage = 'Failed to upload CV file.';

    if (event.error) {
      if (event.error.message) {
        errorMessage = event.error.message;
      } else if (typeof event.error === 'string') {
        errorMessage = event.error;
      }
    }

    this.cvParseError.set(errorMessage);
    this.isParsingCV.set(false);

    this.messageService.add({
      severity: 'error',
      summary: 'Upload Error',
      detail: errorMessage,
      life: 5000,
    });
  }

  /**
   * Count how many fields were extracted from CV
   */
  private countFilledFields(data: ParsedCVData): number {
    let count = 0;
    if (data.first_name) count++;
    if (data.last_name) count++;
    if (data.email) count++;
    if (data.phone_number) count++;
    if (data.nationality) count++;
    if (data.current_country) count++;
    if (data.birth_date) count++;
    if (data.gender) count++;
    if (data.experience !== null && data.experience !== undefined) count++;
    if (data.keyskills && data.keyskills.length > 0) count++;
    if (data.work_experiences && data.work_experiences.length > 0) count++;
    if (data.education_records && data.education_records.length > 0) count++;
    if (data.bio) count++;
    return count;
  }

  /**
   * Fill all form steps with parsed CV data
   */
  private fillFormFromCVData(data: ParsedCVData): void {
    // Step 1: Basic Information
    if (data.first_name) {
      this.step1Form.patchValue({ first_name: data.first_name });
    }
    if (data.last_name) {
      this.step1Form.patchValue({ last_name: data.last_name });
    }
    if (data.email) {
      this.step1Form.patchValue({ email: data.email });
    }
    if (data.phone_number) {
      this.step1Form.patchValue({ phoneNumber: data.phone_number });
    }
    if (data.phone_country_code) {
      this.step1Form.patchValue({ phoneCountryCode: data.phone_country_code });
    }
    if (data.birth_date) {
      this.step1Form.patchValue({ birth_date: new Date(data.birth_date) });
    }
    if (data.gender) {
      this.step1Form.patchValue({ gender: data.gender });
    }
    if (data.nationality) {
      const nationality = this.nationalities.find(
        (n) =>
          n.label.toLowerCase().includes(data.nationality!.toLowerCase()) ||
          n.value.toLowerCase().includes(data.nationality!.toLowerCase())
      );
      if (nationality) {
        this.step1Form.patchValue({ nationality: nationality.value });
      }
    }
    if (data.experience !== null && data.experience !== undefined) {
      this.step1Form.patchValue({ experience: data.experience });
    }
    if (data.has_driver_license !== null && data.has_driver_license !== undefined) {
      this.step1Form.patchValue({ has_driver_license: data.has_driver_license });
    }

    // Step 2: Education
    if (data.education_records && data.education_records.length > 0) {
      const educationArray = this.step2Form.get('education_records') as FormArray;
      educationArray.clear();

      data.education_records.forEach((record) => {
        educationArray.push(
          this.fb.group({
            education_level: [
              record.education_level || data.highest_education || '',
              Validators.required,
            ],
            university: [record.university || '', Validators.required],
            major: [record.major || data.specialization || '', Validators.required],
            education_country: [
              record.education_country || data.institute_location || '',
              Validators.required,
            ],
            graduation_date: [record.graduation_date ? new Date(record.graduation_date) : null],
          })
        );
      });
    } else if (data.highest_education || data.course || data.specialization) {
      // Fill single education record
      const educationArray = this.step2Form.get('education_records') as FormArray;
      if (educationArray.length > 0) {
        educationArray.at(0).patchValue({
          education_level: data.highest_education || '',
          university: data.institute_location || '',
          major: data.specialization || data.course || '',
          education_country: data.current_country || '',
        });
      }
    }

    // Step 3: Work Experience
    if (data.work_experiences && data.work_experiences.length > 0) {
      const workArray = this.step3Form.get('work_experiences') as FormArray;
      workArray.clear();

      data.work_experiences.forEach((exp) => {
        workArray.push(
          this.fb.group({
            job_title: [exp.job_title || '', Validators.required],
            company_name: [exp.company_name || '', Validators.required],
            company_industry: [exp.company_industry || ''],
            job_location: [exp.job_location || exp.city || ''],
            city: [exp.city || ''],
            start_date: [exp.start_date ? new Date(exp.start_date) : null, Validators.required],
            end_date: [exp.end_date ? new Date(exp.end_date) : null],
            is_current_job: [exp.is_current_job || false],
            description: [exp.description || ''],
          })
        );
      });
    }

    // Step 4: Personal Details
    if (data.current_country) {
      this.step4Form.patchValue({ currentCountry: data.current_country });
    }
    if (data.keyskills && data.keyskills.length > 0) {
      this.step4Form.patchValue({ keyskills: data.keyskills });
    }
    if (data.languages && data.languages.length > 0) {
      this.step4Form.patchValue({ languages: data.languages });
    }
    if (data.bio) {
      this.step4Form.patchValue({ bio: data.bio });
    }
  }

  /**
   * Load countries from API
   */
  private loadCountries(): void {
    this.enumService.getCountries().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          // Update countryOptions signal with all countries from backend
          this.countryOptions.set(response.data);
          // Update countries array for backward compatibility
          this.countries.set(response.data.map((country) => country.label));
        } else {
          // Fallback to static list if API fails
          this.countryOptions.set(COUNTRY_OPTIONS);
          this.countries.set(COUNTRY_OPTIONS.map((country) => country.label));
        }
      },
      error: (error) => {
        // Fallback to static list if API fails
        this.countryOptions.set(COUNTRY_OPTIONS);
        this.countries.set(COUNTRY_OPTIONS.map((country) => country.label));
      },
    });
  }

  /**
   * Upload profile photo after successful registration
   */
  private uploadProfilePhotoAfterRegistration(): void {
    if (!this.registrationData.profilePhoto) {
      // No photo to upload; fall back to CV upload (if any) then navigate
      this.uploadCVAfterRegistrationAndNavigate();
      return;
    }

    this.isUploadingPhoto.set(true);

    this.workerProfileService.uploadProfilePhoto(this.registrationData.profilePhoto).subscribe({
      next: (response) => {
        this.isUploadingPhoto.set(false);
        // After photo upload, try to upload CV (if any), then navigate
        this.uploadCVAfterRegistrationAndNavigate();
      },
      error: (error) => {
        this.isUploadingPhoto.set(false);
        if (error?.status === 413) {
          this.messageService.add({
            severity: 'warn',
            summary: 'Photo too large',
            detail: 'The photo is too large. Please upload a smaller image (under 5 MB) later from your profile. Accepted: JPG, PNG, or WebP.',
          });
        }
        // Even if photo upload fails, still attempt CV upload (if any) then navigate
        this.uploadCVAfterRegistrationAndNavigate();
      },
    });
  }

  /**
   * Upload selected CV file after registration (if any), then navigate to dashboard.
   * This mirrors the behavior of CV upload from the worker profile page.
   */
  private uploadCVAfterRegistrationAndNavigate(): void {
    // If no CV file was selected during registration, just navigate
    if (!this.selectedCVFile) {
      this.router.navigate(['/worker/dashboard']);
      return;
    }

    const cvFile = this.selectedCVFile;

    this.workerProfileService.uploadCV(cvFile).subscribe({
      next: () => {
        // CV uploaded successfully; navigate to dashboard
        this.router.navigate(['/worker/dashboard']);
      },
      error: () => {
        // If CV upload fails, still navigate; user can re-upload from profile
        this.router.navigate(['/worker/dashboard']);
      },
    });
  }

  private syncLanguage(): void {
    // Get language from route first, then fallback to language service
    const routeLang = this.route.snapshot.params['lang'];
    const currentLang =
      routeLang && (routeLang === 'en' || routeLang === 'ar')
        ? routeLang
        : this.languageService.currentLanguage();

    if (currentLang) {
      // Update language service
      this.languageService.setLanguage(currentLang as 'en' | 'ar', false);

      // Update translation service
      this.translationService.setLanguage(currentLang);
      this.translateService.use(currentLang);

      // Force refresh to ensure all translations are loaded
      this.translationService.refreshTranslations();
    }
  }
}
