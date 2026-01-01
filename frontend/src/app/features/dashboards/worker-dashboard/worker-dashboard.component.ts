import { Component, inject, OnInit, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup } from '@angular/forms';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TableModule } from 'primeng/table';
import { TagModule } from 'primeng/tag';
import { ChartModule } from 'primeng/chart';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { ProgressBarModule } from 'primeng/progressbar';
import { AvatarModule } from 'primeng/avatar';
import { BadgeModule } from 'primeng/badge';
import { DividerModule } from 'primeng/divider';
import { TabViewModule } from 'primeng/tabview';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { ProfessionalSubscriptionCardsComponent } from '../../worker/professional-subscription-cards/professional-subscription-cards.component';
import { AuthService } from '../../../core/services/auth.service';
import { JobService } from '../../../core/services/job.service';
import { ApplicationService } from '../../../core/services/application.service';
import { WorkerProfileService } from '../../../core/services/worker-profile.service';
import { NotificationService, Notification } from '../../../core/services/notification.service';
import { CompanyService } from '../../../core/services/company.service';
import { LanguageService } from '../../../core/services/language.service';
import { Job, Application, WorkerProfile, JobCategory } from '../../../core/models';
import { FormattingUtil } from '../../../core/utils/formatting.util';
import { calculateProfileCompletionPercentage } from '../../../core/utils/profile-completion.util';

@Component({
  selector: 'app-worker-dashboard',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    FormsModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    TableModule,
    TagModule,
    ChartModule,
    InputTextModule,
    DropdownModule,
    ProgressBarModule,
    AvatarModule,
    BadgeModule,
    DividerModule,
    TabViewModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent,
    ProfessionalSubscriptionCardsComponent
  ],
  templateUrl: './worker-dashboard.component.html',
  styleUrl: './worker-dashboard.component.scss'
})
export class WorkerDashboardComponent implements OnInit {
  private fb = inject(FormBuilder);
  private router = inject(Router);
  authService = inject(AuthService);
  jobService = inject(JobService);
  applicationService = inject(ApplicationService);
  profileService = inject(WorkerProfileService);
  notificationService = inject(NotificationService);
  companyService = inject(CompanyService);
  languageService = inject(LanguageService);
  translateService = inject(TranslateService);

  user = this.authService.currentUser;
  profile = this.profileService.profile;
  recentApplications = signal<Application[]>([]);
  recommendedJobs = signal<Job[]>([]);
  profileBasedJobs = signal<Job[]>([]);
  appliedJobs = signal<Job[]>([]);
  alertJobs = signal<Job[]>([]);
  notifications = signal<Notification[]>([]);
  statistics = signal<any>(null);
  isLoading = signal<boolean>(false);
  
  // Search functionality
  searchQuery = signal<string>('');
  searchForm!: FormGroup;
  
  // Popular locations for dropdown - will be translated dynamically
  popularLocations = computed(() => [
    { label: this.translateService.instant('locations.uae'), value: 'UAE' },
    { label: this.translateService.instant('locations.saudi_arabia'), value: 'Saudi Arabia' },
    { label: this.translateService.instant('locations.qatar'), value: 'Qatar' },
    { label: this.translateService.instant('locations.kuwait'), value: 'Kuwait' },
    { label: this.translateService.instant('locations.oman'), value: 'Oman' },
    { label: this.translateService.instant('locations.bahrain'), value: 'Bahrain' },
    { label: this.translateService.instant('locations.yemen'), value: 'Yemen' }
  ]);

  // Job categories for dropdown - will be translated dynamically
  jobCategories = computed(() => [
    { label: this.translateService.instant('job_categories.all_categories'), value: null },
    { label: this.translateService.instant('job_categories.top_management'), value: JobCategory.TOP_MANAGEMENT },
    { label: this.translateService.instant('job_categories.accounts_tax'), value: JobCategory.ACCOUNTS_TAX },
    { label: this.translateService.instant('job_categories.banking_financial'), value: JobCategory.BANKING_FINANCIAL },
    { label: this.translateService.instant('job_categories.construction'), value: JobCategory.CONSTRUCTION },
    { label: this.translateService.instant('job_categories.hr_industrial'), value: JobCategory.HR_INDUSTRIAL },
    { label: this.translateService.instant('job_categories.it_software'), value: JobCategory.IT_SOFTWARE },
    { label: this.translateService.instant('job_categories.sales_business'), value: JobCategory.SALES_BUSINESS },
    { label: this.translateService.instant('job_categories.marketing'), value: JobCategory.MARKETING },
    { label: this.translateService.instant('job_categories.healthcare'), value: JobCategory.HEALTHCARE },
    { label: this.translateService.instant('job_categories.education'), value: JobCategory.EDUCATION },
    { label: this.translateService.instant('job_categories.engineering'), value: JobCategory.ENGINEERING },
    { label: this.translateService.instant('job_categories.customer_service'), value: JobCategory.CUSTOMER_SERVICE }
  ]);
  
  // Mock data for demonstration
  topEmployers = signal<any[]>([]);
  isLoadingEmployers = signal<boolean>(false);

  careerTips = [
    {
      title: 'Why Kuwait\'s tourism boom is great news for your career',
      views: 3385,
      date: '02 Sep 2025',
      image: '/assets/career-tips/tourism-boom.jpg'
    },
    {
      title: 'Saudi data center to add 6,875 jobs by 2030',
      views: 3588,
      date: '30 Sep 2025',
      image: '/assets/career-tips/data-center.jpg'
    },
    {
      title: 'Dubai hotels to have 11,000 new rooms, create 16,000 jobs',
      views: 4472,
      date: '29 Sep 2025',
      image: '/assets/career-tips/hotel-jobs.jpg'
    }
  ];

  companiesHiring = [
    { name: 'SEGULA', industry: 'Engineering', location: 'Ile de France', logo: '/assets/companies/segula.png' },
    { name: 'GHOBASH GROUP', industry: 'Banking and Finance', location: 'Dubai', logo: '/assets/companies/ghobash.png' },
    { name: 'Vodafone', industry: 'Telecom', location: 'London', logo: '/assets/companies/vodafone.png' },
    { name: 'inyad.', industry: 'IT', location: 'New York', logo: '/assets/companies/inyad.png' }
  ];

  featuredEmployers = [
    'DM Healthcare', 'Emirates Global Aluminium (EGA)', 'HRI International (Middle East) Ltd',
    'NMC Healthcare LLC', 'Nafico FZE', 'National Contracting Company Limited'
  ];

  featuredConsultants = [
    'Antal International LLC-FZ', 'Brunel India Pvt. Ltd.', 'Reliant HR Consultancy',
    'Soundlines Hr Consultancy', 'TASC Labour Services LLC', 'Ultimate Human Resources Solutions LLC'
  ];

  jobHuntTools = [
    {
      title: 'Boost Your Job Hunt',
      description: 'Get a CV that highlights your profile and increase views by up to 50%',
      icon: 'pi-rocket',
      action: 'Get Started'
    },
    {
      title: 'Resume Writing',
      description: 'Get the attention of employers by effectively highlighting your strengths with the help of a CV Expert',
      icon: 'pi-user',
      action: 'Know More >'
    },
    {
      title: 'Resume Spotlight',
      description: 'Stand out of the crowd! We highlight your profile to get it easily noticed by Employers',
      icon: 'pi-star',
      action: 'Know More >'
    }
  ];

  faqs = [
    { question: 'dashboard.applying_to_jobs', icon: 'pi-file' },
    { question: 'dashboard.jobseeker_profile', icon: 'pi-user' },
    { question: 'dashboard.account_email_settings', icon: 'pi-cog' }
  ];

  pollOptions = [
    'dashboard.poll_option_1',
    'dashboard.poll_option_2',
    'dashboard.poll_option_3',
    'dashboard.poll_option_4'
  ];

  ngOnInit(): void {
    this.initializeForm();
    
    // Load dashboard data after a delay to allow cookie propagation
    // Session validation will happen naturally through API calls
    // If session is invalid, error interceptor will handle it
    if (this.authService.isAuthenticated()) {
      // Delay to allow cookie propagation after login
      // The interceptor will retry automatically if cookies aren't ready yet
      // This initial delay gives cookies time to be set by the browser
      setTimeout(() => {
        this.loadDashboardData();
        this.loadTopEmployers(); // Load top employers
      }, 500);
    } else {
      // Not authenticated, auth guard should redirect
      console.warn('Dashboard: User not authenticated');
    }
  }

  initializeForm(): void {
    this.searchForm = this.fb.group({
      keyword: [''],
      location: [''],
      category: [null]
    });
  }

  loadDashboardData(): void {
    this.isLoading.set(true);
    let completedRequests = 0;
    const totalRequests = 6;

    const checkCompletion = () => {
      completedRequests++;
      if (completedRequests >= totalRequests) {
        this.isLoading.set(false);
      }
    };

    // Load user profile (service handles this automatically)
    // The interceptor will automatically retry if cookies aren't ready yet
    this.profileService.getMyProfile().subscribe({
      next: (response) => {
        console.log('Profile loaded in dashboard:', response.data);
        checkCompletion();
      },
      error: (error) => {
        // Only log non-initialization errors
        const errorMessage = error?.message || '';
        if (!errorMessage.includes('Session may be initializing')) {
          console.error('Error loading profile:', error);
        }
        checkCompletion();
      }
    });

    // Load recent applications
    this.applicationService.getMyApplications({ per_page: 5 }).subscribe({
      next: (response) => {
        if (response.success && response.data) {
          const applications = Array.isArray(response.data) 
            ? response.data 
            : response.data?.applications || [];
          this.recentApplications.set(applications);
          console.log('Recent applications loaded:', applications);
        }
        checkCompletion();
      },
      error: (error) => {
        console.error('Error loading applications:', error);
        checkCompletion();
      }
    });

    // Load recommended jobs
    this.jobService.getRecommendedJobs().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.recommendedJobs.set(response.data.slice(0, 3));
          console.log('Recommended jobs loaded:', response.data);
        }
        checkCompletion();
      },
      error: (error) => {
        console.error('Error loading recommended jobs:', error);
        checkCompletion();
      }
    });

    // Load matching jobs for personalized recommendations
    this.profileService.getMatchingJobs().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          const matchingJobs = Array.isArray(response.data) ? response.data : [];
          this.profileBasedJobs.set(matchingJobs);
          console.log('Matching jobs loaded:', matchingJobs);
        }
        checkCompletion();
      },
      error: (error) => {
        console.error('Error loading matching jobs:', error);
        // Check if error is a 401 (session expired) - don't retry in that case
        // The error interceptor will handle clearing auth and redirecting
        const httpError = error?.error || error;
        const isUnauthorized = httpError?.status === 401;
        
        // Only fallback to recommended jobs if it's not an auth error
        // For auth errors, the error interceptor will handle logout/redirect
        if (!isUnauthorized) {
          // Fallback to recommended jobs if matching jobs fail (non-auth errors)
          this.jobService.getRecommendedJobs().subscribe({
            next: (fallbackResponse) => {
              if (fallbackResponse.success && fallbackResponse.data) {
                this.profileBasedJobs.set(fallbackResponse.data.slice(0, 5));
              }
            },
            error: (fallbackError) => {
              console.error('Error loading fallback recommended jobs:', fallbackError);
            }
          });
        }
        checkCompletion();
      }
    });

    // Load applied jobs
    this.applicationService.getMyApplications({ per_page: 20 }).subscribe({
      next: (response) => {
        if (response.success && response.data) {
          const applications = Array.isArray(response.data) 
            ? response.data 
            : response.data?.applications || [];
          const jobs = applications.map((app: Application) => app.job).filter((job): job is Job => job !== undefined);
          this.appliedJobs.set(jobs);
          console.log('Applied jobs loaded:', jobs);
        }
        checkCompletion();
      },
      error: (error) => {
        console.error('Error loading applied jobs:', error);
        checkCompletion();
      }
    });

    // Load statistics
    this.applicationService.getApplicationStatistics().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.statistics.set(response.data);
          console.log('Statistics loaded:', response.data);
          console.log('Profile Views:', response.data.search_appearances);
          console.log('Employer Actions:', response.data.employer_actions);
        } else {
          // Set default statistics if response is invalid
          this.statistics.set({
            total: 0,
            search_appearances: 0,
            employer_actions: 0
          });
        }
        checkCompletion();
      },
      error: (error) => {
        console.error('Error loading statistics:', error);
        // Set default statistics if API fails
        this.statistics.set({
          total: 0,
          search_appearances: 0,
          employer_actions: 0
        });
        checkCompletion();
      }
    });

    // Load notifications
    this.notificationService.getNotifications({ per_page: 50 }).subscribe({
      next: (response) => {
        if (response.success && response.data) {
          const notifications = Array.isArray(response.data) ? response.data : [];
          this.notifications.set(notifications);
          this.notificationService.notifications.set(notifications);
          // Update unread count
          const unreadCount = notifications.filter(n => !n.is_read).length;
          this.notificationService.unreadCount.set(unreadCount);
          console.log('Notifications loaded:', notifications);
        }
        checkCompletion();
      },
      error: (error) => {
        console.error('Error loading notifications:', error);
        checkCompletion();
      }
    });
  }

  /**
   * Load top employers with most active jobs
   */
  loadTopEmployers(): void {
    this.isLoadingEmployers.set(true);
    
    // Fetch companies with limit and sort by active jobs count
    this.companyService.getCompanies({ per_page: 10, sort_by: 'active_jobs_count', sort_direction: 'desc' }).subscribe({
      next: (response: any) => {
        console.log('Top employers API response:', response);
        if (response && response.data) {
          // Handle nested data structure from API (same as company-list component)
          const companiesData = response.data.data || response.data;
          this.topEmployers.set(companiesData);
          console.log('Top employers loaded:', companiesData);
        }
        this.isLoadingEmployers.set(false);
      },
      error: (error) => {
        console.error('Error loading top employers:', error);
        this.isLoadingEmployers.set(false);
      }
    });
  }

  viewJobDetails(jobId: number): void {
    this.router.navigate(['/jobs', jobId]);
  }

  onSearch(): void {
    if (this.searchForm.valid) {
      const searchData = this.searchForm.value;
      const queryParams: any = {};
      
      if (searchData.keyword?.trim()) {
        queryParams.q = searchData.keyword;
      }
      if (searchData.location) {
        queryParams.location = searchData.location;
      }
      if (searchData.category) {
        queryParams.category = searchData.category;
      }
      
      if (Object.keys(queryParams).length > 0) {
        console.log('Searching for:', searchData);
        const jobsRoute = this.languageService.getRouteWithLanguage('/jobs');
        this.router.navigate([jobsRoute], { queryParams });
      }
    }
  }

  onSearchJobs(searchData: { query: string; location?: string }): void {
    if (searchData.query.trim()) {
      // Navigate to job search with query
      // This would typically use a router navigation
      console.log('Searching for:', searchData);
      // Example: this.router.navigate(['/jobs'], { queryParams: { q: searchData.query, location: searchData.location } });
    }
  }

  getProfileCompletionPercentage(): number {
    return calculateProfileCompletionPercentage(this.profile());
  }

  getSearchAppearances(): number {
    const stats = this.statistics();
    if (stats?.search_appearances !== undefined) {
      return stats.search_appearances;
    }
    // Fallback: calculate based on profile completeness and applications
    const profileCompletion = this.getProfileCompletionPercentage();
    const applications = this.statistics()?.total || 0;
    return Math.max(0, Math.floor((profileCompletion / 10) + (applications * 2)));
  }

  getEmployerActions(): number {
    const stats = this.statistics();
    if (stats?.employer_actions !== undefined) {
      return stats.employer_actions;
    }
    // Fallback: calculate based on profile completeness
    const profileCompletion = this.getProfileCompletionPercentage();
    return Math.max(0, Math.floor(profileCompletion / 20));
  }

  getTotalApplications(): number {
    return this.statistics()?.total || this.appliedJobs().length;
  }

  getRecentApplicationsCount(): number {
    return this.recentApplications().length;
  }

  getProfileBasedJobsCount(): number {
    return this.profileBasedJobs().length;
  }

  getFirstWorkExperience(): any {
    const profile = this.profile();
    return profile?.work_experience?.[0] || profile?.work_experiences?.[0] || null;
  }

  hasWorkExperience(): boolean {
    const profile = this.profile();
    return !!(profile?.work_experience?.length || profile?.work_experiences?.length);
  }

  hasSkills(): boolean {
    const profile = this.profile();
    return !!(profile?.skills?.length);
  }

  getSkills(): string[] {
    const profile = this.profile();
    const skills = profile?.skills || profile?.keyskills || [];
    return skills.map(skill => this.formatSkillName(skill));
  }

  // Transform skill enum values to human-readable names
  private formatSkillName(skill: string): string {
    const skillNameMap: { [key: string]: string } = {
      // Programming Languages
      'c_sharp': 'C#',
      'cpp': 'C++',
      'c': 'C',
      'javascript': 'JavaScript',
      'typescript': 'TypeScript',
      'python': 'Python',
      'java': 'Java',
      'php': 'PHP',
      'ruby': 'Ruby',
      'go': 'Go',
      'rust': 'Rust',
      'swift': 'Swift',
      'kotlin': 'Kotlin',
      'scala': 'Scala',
      'r': 'R',
      'matlab': 'MATLAB',
      'perl': 'Perl',
      'haskell': 'Haskell',
      'clojure': 'Clojure',
      'erlang': 'Erlang',
      'elixir': 'Elixir',
      'dart': 'Dart',
      'lua': 'Lua',
      'powershell': 'PowerShell',
      'bash': 'Bash',
      'sql': 'SQL',
      
      // Frameworks & Libraries
      'laravel': 'Laravel',
      'asp_net': 'ASP.NET',
      'dotnet': '.NET',
      'spring': 'Spring',
      'django': 'Django',
      'flask': 'Flask',
      'rails': 'Ruby on Rails',
      'express': 'Express.js',
      'node_js': 'Node.js',
      'react': 'React',
      'angular': 'Angular',
      'vue': 'Vue.js',
      'ember': 'Ember.js',
      'backbone': 'Backbone.js',
      'jquery': 'jQuery',
      'bootstrap': 'Bootstrap',
      'tailwind': 'Tailwind CSS',
      'sass': 'Sass',
      'less': 'Less',
      'webpack': 'Webpack',
      'vite': 'Vite',
      'next_js': 'Next.js',
      'nuxt_js': 'Nuxt.js',
      'gatsby': 'Gatsby',
      
      // Databases
      'mysql': 'MySQL',
      'postgresql': 'PostgreSQL',
      'mongodb': 'MongoDB',
      'redis': 'Redis',
      'elasticsearch': 'Elasticsearch',
      'oracle': 'Oracle',
      'sqlite': 'SQLite',
      'mariadb': 'MariaDB',
      'cassandra': 'Cassandra',
      'dynamodb': 'DynamoDB',
      'firebase': 'Firebase',
      
      // Cloud & DevOps
      'aws': 'AWS',
      'azure': 'Azure',
      'gcp': 'Google Cloud',
      'docker': 'Docker',
      'kubernetes': 'Kubernetes',
      'jenkins': 'Jenkins',
      'gitlab': 'GitLab',
      'github': 'GitHub',
      'terraform': 'Terraform',
      'ansible': 'Ansible',
      'chef': 'Chef',
      'puppet': 'Puppet',
      
      // Mobile Development
      'react_native': 'React Native',
      'flutter': 'Flutter',
      'xamarin': 'Xamarin',
      'ionic': 'Ionic',
      'cordova': 'Cordova',
      'phonegap': 'PhoneGap',
      
      // Other Technologies
      'git': 'Git',
      'linux': 'Linux',
      'windows': 'Windows',
      'macos': 'macOS',
      'android': 'Android',
      'ios': 'iOS',
      'html': 'HTML',
      'css': 'CSS',
      'xml': 'XML',
      'json': 'JSON',
      'yaml': 'YAML',
      'rest': 'REST',
      'graphql': 'GraphQL',
      'soap': 'SOAP',
      'microservices': 'Microservices',
      'api': 'API Development',
      'websockets': 'WebSockets',
      'jwt': 'JWT',
      'oauth': 'OAuth',
      'ssl': 'SSL/TLS',
      'tcp': 'TCP/IP',
      'http': 'HTTP/HTTPS'
    };

    // Return formatted name if found, otherwise return the original with basic formatting
    if (skillNameMap[skill.toLowerCase()]) {
      return skillNameMap[skill.toLowerCase()];
    }
    
    // Basic formatting for unknown skills (convert underscores to spaces and capitalize)
    return skill
      .split('_')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
      .join(' ');
  }

  // Format job title to be human-readable
  formatJobTitle(jobTitle: string): string {
    return jobTitle
      .split('_')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
      .join(' ');
  }

  // Format languages to be human-readable
  formatLanguages(languages: string[] | { [key: string]: string } | undefined): string {
    if (!languages) return 'Not specified';
    
    // Handle object format with proficiency levels - extract only language names
    if (typeof languages === 'object' && !Array.isArray(languages)) {
      const languageEntries = Object.entries(languages);
      if (languageEntries.length === 0) return 'Not specified';
      
      return languageEntries
        .map(([language, proficiency]) => language.charAt(0).toUpperCase() + language.slice(1).toLowerCase()) // Only get language names, ignore proficiency
        .join(', ');
    }
    
    // Handle array format
    if (Array.isArray(languages) && languages.length > 0) {
      return languages
        .map(lang => lang.charAt(0).toUpperCase() + lang.slice(1).toLowerCase())
        .join(', ');
    }
    
    return 'Not specified';
  }

  // Public method to format individual skill names (used in template)
  formatSkill(skill: string): string {
    return this.formatSkillName(skill);
  }

  getStatusSeverity(status: string): 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast' {
    const severities: Record<string, 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast'> = {
      'applied': 'info',
      'under_review': 'warning',
      'accepted': 'success',
      'rejected': 'danger'
    };
    return severities[status] || 'secondary';
  }

  getStatusLabel(status: string): string {
    const labels: Record<string, string> = {
      'applied': 'Applied',
      'under_review': 'Under Review',
      'accepted': 'Accepted',
      'rejected': 'Rejected'
    };
    return labels[status] || status;
  }

  getUserInitials(): string {
    const user = this.user();
    if (!user?.name) return 'U';
    
    const names = user.name.split(' ');
    if (names.length >= 2) {
      return (names[0].charAt(0) + names[names.length - 1].charAt(0)).toUpperCase();
    }
    return user.name.charAt(0).toUpperCase();
  }

  getFullName(): string {
    const user = this.user();
    const profile = this.profile();
    
    if (profile?.first_name && profile?.last_name) {
      return `${profile.first_name} ${profile.last_name}`;
    }
    
    return user?.name || 'User';
  }

  getProfession(): string {
    const profile = this.profile();
    
    if (profile?.profession) {
      // Convert profession from snake_case to Title Case
      return profile.profession
        .split('_')
        .map(word => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
    }
    
    return 'Profession not specified';
  }

  getCVCompletionPercentage(): number {
    const profile = this.profile();
    if (profile?.cv_path || profile?.cv_url || profile?.has_cv) {
      return 0; // CV is uploaded, no need to add
    }
    return 8; // Percentage to add if CV is missing
  }

  hasCV(): boolean {
    const profile = this.profile();
    return !!(profile?.cv_path || profile?.cv_url || profile?.has_cv);
  }

  getProfilePhotoUrl(): string | undefined {
    const profile = this.profile();
    if (profile?.profile_photo_url) {
      return profile.profile_photo_url;
    }
    if (profile?.profile_photo_path) {
      // Generate URL from path if URL is not available
      // Add cache buster to ensure fresh image loading
      const cacheBuster = Date.now();
      return `http://localhost:8000/storage/${profile.profile_photo_path}?t=${cacheBuster}`;
    }
    return undefined;
  }

  getCVStatus(): { hasCV: boolean; status: string; statusColor: string } {
    const hasCV = this.hasCV();
    return {
      hasCV,
      status: hasCV ? 'Uploaded' : 'Missing',
      statusColor: hasCV ? 'text-green-600' : 'text-red-500'
    };
  }

  onUploadCV(): void {
    // Navigate to profile page for CV upload
    console.log('CV upload clicked - navigating to profile page');
    // You can implement direct CV upload here or navigate to profile page
    // For now, we'll navigate to the profile page where CV upload is available
    window.location.href = '/worker/profile';
  }

  onUploadPhoto(): void {
    // Navigate to profile page for photo upload
    console.log('Photo upload clicked - navigating to profile page');
    window.location.href = '/worker/profile';
  }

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
        profile_photo_url: newUrl
      };
      this.profileService.profile.set(updatedProfile);
    }
  }

  formatIndustry(industry: string | undefined): string {
    return FormattingUtil.formatIndustry(industry);
  }

  onCompanyLogoError(event: any, employer: any): void {
    // Set logo_url to null so the fallback avatar is shown
    employer.logo_url = null;
  }

  onViewAllCompanies(): void {
    this.router.navigate(['/companies']);
  }

  onViewCompany(companyId: number): void {
    this.router.navigate(['/companies', companyId]);
  }

  getNotificationsCount(): number {
    return this.notifications().length;
  }

  getUnreadNotificationsCount(): number {
    return this.notifications().filter(n => !n.is_read).length;
  }

  markNotificationAsRead(notification: Notification): void {
    if (!notification.is_read) {
      this.notificationService.markAsRead(notification.id).subscribe({
        next: () => {
          // Update local state
          this.notifications.update(notifications => 
            notifications.map(n => n.id === notification.id ? { ...n, is_read: true } : n)
          );
          // Update service state
          this.notificationService.notifications.update(notifications => 
            notifications.map(n => n.id === notification.id ? { ...n, is_read: true } : n)
          );
          // Update unread count
          const unreadCount = this.notifications().filter(n => !n.is_read).length;
          this.notificationService.unreadCount.set(unreadCount);
        },
        error: (error) => {
          console.error('Error marking notification as read:', error);
        }
      });
    }
  }

  getNotificationIcon(type: string): string {
    const iconMap: { [key: string]: string } = {
      'application_status_update': 'pi-check-circle',
      'new_job_posting': 'pi-briefcase',
      'job_match': 'pi-star',
      'welcome': 'pi-info-circle',
      'system_maintenance': 'pi-cog',
      'job_closed': 'pi-times-circle'
    };
    return iconMap[type] || 'pi-bell';
  }

  formatNotificationType(type: string): string {
    return type
      .replace(/_/g, ' ')
      .replace(/\b\w/g, (char) => char.toUpperCase());
  }

  getNotificationSeverity(type: string): 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast' {
    const severityMap: { [key: string]: 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast' } = {
      'application_status_update': 'success',
      'new_job_posting': 'info',
      'job_match': 'warning',
      'welcome': 'info',
      'system_maintenance': 'warning',
      'job_closed': 'danger'
    };
    return severityMap[type] || 'secondary';
  }

  handleNotificationClick(notification: Notification): void {
    this.markNotificationAsRead(notification);
    if (notification.action_url) {
      this.router.navigateByUrl(notification.action_url);
    }
  }
}

