import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule, FormsModule } from '@angular/forms';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { DropdownModule } from 'primeng/dropdown';
import { InputNumberModule } from 'primeng/inputnumber';
import { TagModule } from 'primeng/tag';
import { BadgeModule } from 'primeng/badge';
import { DividerModule } from 'primeng/divider';
import { SkeletonModule } from 'primeng/skeleton';
import { ToastModule } from 'primeng/toast';
import { AvatarModule } from 'primeng/avatar';
import { MessageService } from 'primeng/api';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { HeaderComponent } from '../../../../shared/components/header/header.component';
import { FooterComponent } from '../../../../shared/components/footer/footer.component';
import { JobService } from '../../../../core/services/job.service';
import { ApplicationService } from '../../../../core/services/application.service';
import { AuthService } from '../../../../core/services/auth.service';
import { SubscriptionPermissionService } from '../../../../core/services/subscription-permission.service';
import { EnumService, EnumOption } from '../../../../core/services/enum.service';
import { LanguageService } from '../../../../core/services/language.service';
import { Job, JobType, JobStatus } from '../../../../core/models';
import { Application } from '../../../../core/models/application.model';

@Component({
  selector: 'app-view-job',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    FormsModule,
    CardModule,
    ButtonModule,
    InputTextModule,
    InputTextareaModule,
    DropdownModule,
    InputNumberModule,
    TagModule,
    BadgeModule,
    DividerModule,
    SkeletonModule,
    ToastModule,
    AvatarModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent
  ],
  providers: [MessageService],
  templateUrl: './view-job.component.html',
  styleUrl: './view-job.component.scss'
})
export class ViewJobComponent implements OnInit {
  private route = inject(ActivatedRoute);
  public router = inject(Router);
  private fb = inject(FormBuilder);
  private jobService = inject(JobService);
  private applicationService = inject(ApplicationService);
  private authService = inject(AuthService);
  private subscriptionPermissionService = inject(SubscriptionPermissionService);
  private enumService = inject(EnumService);
  private messageService = inject(MessageService);
  protected translateService = inject(TranslateService);
  private languageService = inject(LanguageService);

  // Signals
  job = signal<Job | null>(null);
  applications = signal<Application[]>([]);
  isLoading = signal<boolean>(true);
  isLoadingApplications = signal<boolean>(false);
  isEditing = signal<boolean>(false);
  isSaving = signal<boolean>(false);
  isUpdatingStatus = signal<boolean>(false);
  countries = signal<EnumOption[]>([]);
  canViewApplications = signal<boolean>(false);

  // Form
  jobForm!: FormGroup;

  // Dropdown options
  jobTypes = signal([
    { label: 'Full Time', value: JobType.FULL_TIME },
    { label: 'Part Time', value: JobType.PART_TIME },
    { label: 'Contract', value: JobType.CONTRACT },
    { label: 'Freelance', value: JobType.FREELANCE },
    { label: 'Internship', value: JobType.INTERNSHIP }
  ]);

  jobStatuses = signal([
    { label: 'Active', value: JobStatus.ACTIVE },
    { label: 'Inactive', value: JobStatus.INACTIVE },
    { label: 'Closed', value: JobStatus.CLOSED }
  ]);

  jobLocationModes = signal([
    { label: 'Remote', value: 'Remote' },
    { label: 'On-Site', value: 'On-Site' },
    { label: 'Hybrid', value: 'Hybrid' }
  ]);

  statusOptions = [
    { label: 'Applied', value: 'applied' },
    { label: 'Under Review', value: 'under_review' },
    { label: 'Rejected', value: 'rejected' }
  ];

  ngOnInit(): void {
    this.initializeForm();
    this.loadCountries();
    this.loadJob();
    // Check subscription permission before loading applications
    this.checkApplicationPermission();
    this.updateDropdownLabels();
    this.translateService.onLangChange.subscribe(() => {
      this.updateDropdownLabels();
    });
  }

  private updateDropdownLabels(): void {
    this.jobTypes.set([
      { label: this.translateService.instant('company_jobs.job_types.full_time'), value: JobType.FULL_TIME },
      { label: this.translateService.instant('company_jobs.job_types.part_time'), value: JobType.PART_TIME },
      { label: this.translateService.instant('company_jobs.job_types.contract'), value: JobType.CONTRACT },
      { label: this.translateService.instant('company_jobs.job_types.freelance'), value: JobType.FREELANCE },
      { label: this.translateService.instant('company_jobs.job_types.internship'), value: JobType.INTERNSHIP }
    ]);

    this.jobStatuses.set([
      { label: this.translateService.instant('company_jobs.job_statuses.active'), value: JobStatus.ACTIVE },
      { label: this.translateService.instant('company_jobs.job_statuses.inactive'), value: JobStatus.INACTIVE },
      { label: this.translateService.instant('company_jobs.job_statuses.closed'), value: JobStatus.CLOSED }
    ]);

    this.jobLocationModes.set([
      {
        label: this.translateService.instant('company_jobs.update_dialog.location_remote'),
        value: this.translateService.instant('company_jobs.update_dialog.location_remote')
      },
      {
        label: this.translateService.instant('company_jobs.update_dialog.location_onsite'),
        value: this.translateService.instant('company_jobs.update_dialog.location_onsite')
      },
      {
        label: this.translateService.instant('company_jobs.update_dialog.location_hybrid'),
        value: this.translateService.instant('company_jobs.update_dialog.location_hybrid')
      }
    ]);
  }

  private checkApplicationPermission(): void {
    this.subscriptionPermissionService.canViewApplications().subscribe({
      next: (canView) => {
        this.canViewApplications.set(canView);
        if (canView) {
          this.loadApplications();
        } else {
          this.messageService.add({
            severity: 'warn',
            summary: 'Subscription Required',
            detail: 'You need an active subscription to view job applications. Please subscribe to access this feature.',
            life: 5000
          });
        }
      },
      error: () => {
        this.canViewApplications.set(false);
      }
    });
  }

  private initializeForm(): void {
    this.jobForm = this.fb.group({
      title: ['', [Validators.required, Validators.minLength(3)]],
      description: [''],
      requirements: [''],
      salary_min: [null],
      salary_max: [null],
      location: ['', [Validators.required, Validators.minLength(2)]],
      country: ['', [Validators.required]],
      city: ['', [Validators.required]],
      type: ['', [Validators.required]],
      status: ['', [Validators.required]]
    });
  }

  private loadCountries(): void {
    this.enumService.getCountries().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.countries.set(response.data);
        }
      },
      error: (error) => {
        //console.error('Error loading countries:', error);
      }
    });
  }

  private loadJob(): void {
    const jobId = this.route.snapshot.paramMap.get('id');
    if (!jobId) {
      this.router.navigate(['/company/jobs']);
      return;
    }

    this.isLoading.set(true);
    this.jobService.getJob(+jobId).subscribe({
      next: (response: any) => {
        if (response && response.data) {
          const job = response.data;
          this.job.set(job);
          this.populateForm(job);
        }
        this.isLoading.set(false);
      },
      error: (error) => {
       // console.error('Error loading job:', error);
        this.isLoading.set(false);
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('common.error'),
          detail: this.translateService.instant('company_jobs.view_job.loading_error')
        });
        this.router.navigate(['/company/jobs']);
      }
    });
  }

  private populateForm(job: Job): void {
    this.jobForm.patchValue({
      title: job.title,
      description: job.description,
      requirements: job.requirements,
      salary_min: job.salary_min,
      salary_max: job.salary_max,
      location: job.location,
      country: job.country,
      city: job.city,
      type: job.type,
      status: job.status
    });
  }

  onEdit(): void {
    this.isEditing.set(true);
  }

  onCancel(): void {
    this.isEditing.set(false);
    // Reset form to original values
    if (this.job()) {
      this.populateForm(this.job()!);
    }
  }

  onSave(): void {
    if (this.jobForm.invalid) {
      this.markFormGroupTouched();
      return;
    }

    const jobId = this.route.snapshot.paramMap.get('id');
    if (!jobId || !this.job()) {
      return;
    }

    this.isSaving.set(true);
    const formValue = this.jobForm.value;

    // Prepare job data with proper handling of optional fields
    const jobData = {
      ...formValue,
      // Send 0 as number for empty salary fields
      salary_min: formValue.salary_min || 0,
      salary_max: formValue.salary_max || 0,
      // Send null for empty optional text fields
      requirements: formValue.requirements || null,
      description: formValue.description || null
    };

    this.jobService.updateJob(+jobId, jobData).subscribe({
      next: (response: any) => {
        if (response && response.data) {
          this.job.set(response.data);
          this.isEditing.set(false);
          this.messageService.add({
            severity: 'success',
            summary: this.translateService.instant('common.success'),
            detail: this.translateService.instant('company_jobs.view_job.updated_success')
          });
        }
        this.isSaving.set(false);
      },
      error: (error) => {
        //console.error('Error updating job:', error);
        this.isSaving.set(false);
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('common.error'),
          detail: this.translateService.instant('company_jobs.view_job.update_error')
        });
      }
    });
  }

  // Delete method commented out as delete button is hidden
  // onDelete(): void {
  //   // This would typically open a confirmation dialog
  //   // For now, we'll just navigate back
  //   this.router.navigate(['/company/jobs']);
  // }

  onBack(): void {
    this.router.navigate(['/company/jobs']);
  }


  onViewWorkerProfile(application: any): void {
    // Use the worker_profile ID if available, otherwise fall back to worker_id
    const workerProfileId = application?.worker_profile?.id || application?.worker_id;
    
    if (workerProfileId) {
      const route = this.languageService.getRouteWithLanguage(`/company/allcvs/view/${workerProfileId}`);
      this.router.navigateByUrl(route);
    } else {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('common.error'),
        detail: this.translateService.instant('view_worker_profile.worker_id_not_provided'),
        life: 3000
      });
    }
  }

  onViewProducts(): void {
    const route = this.languageService.getRouteWithLanguage('/company/products');
    this.router.navigateByUrl(route);
  }

  private loadApplications(): void {
    const jobId = this.route.snapshot.paramMap.get('id');
    if (!jobId) {
      return;
    }

    // Check subscription permission first
    if (!this.canViewApplications()) {
      return;
    }

    // Check if user is authenticated and has company role
    const currentUser = this.authService.currentUser();
    
    if (!this.authService.isAuthenticated()) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Authentication Required',
        detail: 'Please log in as a company admin to view applications.',
        life: 5000
      });
      return;
    }
    
    if (!currentUser?.role || !['company_admin', 'hr_company', 'super_admin'].includes(currentUser.role)) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Access Denied',
        detail: 'You need to be logged in as a company admin to view applications.',
        life: 5000
      });
      return;
    }

    this.isLoadingApplications.set(true);
    // Match scores are automatically calculated when applications are created
    this.applicationService.getJobApplications(+jobId).subscribe({
      next: (response) => {
        if (response.success && response.data) {
          const applications = Array.isArray(response.data) 
            ? response.data 
            : response.data?.applications || [];
          this.applications.set(applications);
        }
        this.isLoadingApplications.set(false);
      },
      error: (error) => {
       // console.error('Error loading applications:', error);
       //console.error('Error status:', error.status);
       //console.error('Error message:', error.message);
        this.isLoadingApplications.set(false);
        
        let errorMessage = 'Failed to load applications. Please try again.';
        if (error.status === 401) {
          errorMessage = 'You are not authorized to view applications. Please log in as a company admin.';
        } else if (error.status === 403) {
          errorMessage = 'You do not have permission to view applications for this job.';
        } else if (error.status === 404) {
          errorMessage = 'No applications found for this job or the job does not exist.';
        } else if (error.status === 0) {
          errorMessage = 'Unable to connect to the server. Please check your internet connection.';
        }
        
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: errorMessage
        });
      }
    });
  }

  private markFormGroupTouched(): void {
    Object.keys(this.jobForm.controls).forEach(key => {
      const control = this.jobForm.get(key);
      control?.markAsTouched();
    });
  }

  // Helper methods
  getJobTypeLabel(value: string): string {
    const type = this.jobTypes().find(t => t.value === value);
    return type ? type.label : value;
  }

  getJobStatusLabel(value: string): string {
    const status = this.jobStatuses().find(s => s.value === value);
    return status ? status.label : value;
  }

  getJobStatusSeverity(value: string): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
    switch (value) {
      case JobStatus.ACTIVE: return 'success';
      case JobStatus.INACTIVE: return 'warning';
      case JobStatus.CLOSED: return 'danger';
      default: return 'secondary';
    }
  }

  getStatusSeverity(status: string): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
    switch (status?.toLowerCase()) {
      case 'applied': return 'info';
      case 'under_review': return 'warning';
      case 'rejected': return 'danger';
      default: return 'secondary';
    }
  }

  getLanguages(workerProfile: any): string {
    if (!workerProfile) return 'Not specified';
    
    let languages: string[] = [];
    
    // Check if languages is an array or string
    if (Array.isArray(workerProfile.languages)) {
      languages = workerProfile.languages;
    } else if (typeof workerProfile.languages === 'string' && workerProfile.languages.trim()) {
      // Split comma-separated string into array
      languages = workerProfile.languages.split(',').map((lang: string) => lang.trim());
    }
    
    if (languages.length === 0) return 'Not specified';
    
    // Convert to human-readable format
    const humanReadableLanguages = languages.map(lang => this.getHumanReadableLanguage(lang));
    return humanReadableLanguages.join(', ');
  }

  private getHumanReadableLanguage(language: string): string {
    if (!language) return '';
    
    // Convert common language codes/names to proper case
    const languageMap: { [key: string]: string } = {
      'arabic': 'Arabic',
      'english': 'English',
      'french': 'French',
      'spanish': 'Spanish',
      'german': 'German',
      'italian': 'Italian',
      'portuguese': 'Portuguese',
      'russian': 'Russian',
      'chinese': 'Chinese',
      'japanese': 'Japanese',
      'korean': 'Korean',
      'hindi': 'Hindi',
      'urdu': 'Urdu',
      'turkish': 'Turkish',
      'persian': 'Persian',
      'dutch': 'Dutch',
      'swedish': 'Swedish',
      'norwegian': 'Norwegian',
      'danish': 'Danish',
      'finnish': 'Finnish',
      'polish': 'Polish',
      'czech': 'Czech',
      'hungarian': 'Hungarian',
      'romanian': 'Romanian',
      'bulgarian': 'Bulgarian',
      'greek': 'Greek',
      'hebrew': 'Hebrew',
      'thai': 'Thai',
      'vietnamese': 'Vietnamese',
      'indonesian': 'Indonesian',
      'malay': 'Malay',
      'tagalog': 'Tagalog',
      'swahili': 'Swahili',
      'amharic': 'Amharic',
      'hausa': 'Hausa',
      'yoruba': 'Yoruba',
      'zulu': 'Zulu',
      'afrikaans': 'Afrikaans'
    };
    
    const lowerLang = language.toLowerCase().trim();
    return languageMap[lowerLang] || this.capitalizeFirstLetter(language);
  }

  private capitalizeFirstLetter(str: string): string {
    return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
  }

  getProfilePhotoUrl(application: any): string {
    if (application?.worker_profile?.profile_photo_url) {
      return application.worker_profile.profile_photo_url;
    }
    // Return a data URI for a simple default avatar
    return this.createDefaultAvatar(application?.worker_profile);
  }

  private createDefaultAvatar(workerProfile: any): string {
    const name = this.getWorkerDisplayName(workerProfile);
    const initials = this.getInitials(name);
    
    // Create a simple SVG data URI
    const svg = `
      <svg width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient id="grad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" style="stop-color:#C7A76E;stop-opacity:1" />
            <stop offset="100%" style="stop-color:#8B7355;stop-opacity:1" />
          </linearGradient>
        </defs>
        <circle cx="50" cy="50" r="50" fill="url(#grad)"/>
        <text x="50" y="50" font-family="Arial, sans-serif" font-size="32" font-weight="bold" text-anchor="middle" dy=".3em" fill="white">${initials}</text>
      </svg>
    `;
    
    return 'data:image/svg+xml;base64,' + btoa(svg);
  }

  getWorkerDisplayName(workerProfile: any): string {
    if (!workerProfile) return 'Unknown';
    
    const firstName = workerProfile.first_name || '';
    const lastName = workerProfile.last_name || '';
    
    if (firstName && lastName) {
      return `${firstName} ${lastName}`.trim();
    } else if (firstName) {
      return firstName;
    } else if (lastName) {
      return lastName;
    } else if (workerProfile.full_name) {
      return workerProfile.full_name;
    }
    
    return 'Unknown Worker';
  }

  private getInitials(name: string): string {
    if (!name || name === 'Unknown') return 'U';
    
    const words = name.trim().split(' ');
    if (words.length >= 2) {
      return (words[0][0] + words[1][0]).toUpperCase();
    } else if (words.length === 1) {
      return words[0][0].toUpperCase();
    }
    
    return 'U';
  }

  getSkills(workerProfile: any): string[] {
    if (!workerProfile) return [];
    
    const skills = [];
    if (workerProfile.skill_1) skills.push(workerProfile.skill_1);
    if (workerProfile.skill_2) skills.push(workerProfile.skill_2);
    if (workerProfile.skill_3) skills.push(workerProfile.skill_3);
    if (workerProfile.skill_4) skills.push(workerProfile.skill_4);
    if (workerProfile.skill_5) skills.push(workerProfile.skill_5);
    
    return skills.filter(skill => skill && skill.trim() !== '');
  }

  getExperienceYears(workerProfile: any): number {
    return (workerProfile as any)?.experience || 0;
  }

  getWorkerCity(workerProfile: any): string {
    return (workerProfile as any)?.city || 'Not specified';
  }

  getWorkerCountry(workerProfile: any): string {
    return (workerProfile as any)?.country_of_residence || 'Not specified';
  }

  // Human-readable data transformation methods
  getHumanReadableNationality(workerProfile: any): string {
    if (!workerProfile) return 'Not specified';
    return workerProfile.nationality || 'Not specified';
  }

  getHumanReadableProfession(workerProfile: any): string {
    if (!workerProfile) return 'Not specified';
    
    const profession = workerProfile.profession;
    if (!profession) return 'Not specified';
    
    return this.getHumanReadableProfessionName(profession);
  }

  private getHumanReadableProfessionName(profession: string): string {
    if (!profession) return 'Not specified';
    
    // Convert underscore-separated profession names to proper case
    const professionMap: { [key: string]: string } = {
      'software_developer': 'Software Developer',
      'software_engineer': 'Software Engineer',
      'web_developer': 'Web Developer',
      'frontend_developer': 'Frontend Developer',
      'backend_developer': 'Backend Developer',
      'full_stack_developer': 'Full Stack Developer',
      'mobile_developer': 'Mobile Developer',
      'ios_developer': 'iOS Developer',
      'android_developer': 'Android Developer',
      'devops_engineer': 'DevOps Engineer',
      'data_scientist': 'Data Scientist',
      'data_analyst': 'Data Analyst',
      'machine_learning_engineer': 'Machine Learning Engineer',
      'ai_engineer': 'AI Engineer',
      'cybersecurity_analyst': 'Cybersecurity Analyst',
      'network_administrator': 'Network Administrator',
      'system_administrator': 'System Administrator',
      'database_administrator': 'Database Administrator',
      'cloud_architect': 'Cloud Architect',
      'solutions_architect': 'Solutions Architect',
      'product_manager': 'Product Manager',
      'project_manager': 'Project Manager',
      'scrum_master': 'Scrum Master',
      'business_analyst': 'Business Analyst',
      'ui_ux_designer': 'UI/UX Designer',
      'graphic_designer': 'Graphic Designer',
      'digital_marketer': 'Digital Marketer',
      'content_writer': 'Content Writer',
      'social_media_manager': 'Social Media Manager',
      'sales_manager': 'Sales Manager',
      'marketing_manager': 'Marketing Manager',
      'hr_manager': 'HR Manager',
      'financial_analyst': 'Financial Analyst',
      'accountant': 'Accountant',
      'lawyer': 'Lawyer',
      'doctor': 'Doctor',
      'nurse': 'Nurse',
      'teacher': 'Teacher',
      'professor': 'Professor',
      'researcher': 'Researcher',
      'consultant': 'Consultant',
      'freelancer': 'Freelancer',
      'contractor': 'Contractor',
      'intern': 'Intern',
      'student': 'Student'
    };
    
    const lowerProfession = profession.toLowerCase().trim();
    
    // Check if it's in our mapping
    if (professionMap[lowerProfession]) {
      return professionMap[lowerProfession];
    }
    
    // If not in mapping, convert underscores to spaces and capitalize
    return profession
      .split('_')
      .map(word => this.capitalizeFirstLetter(word))
      .join(' ');
  }

  getHumanReadableWorkerType(workerProfile: any): string {
    if (!workerProfile) return 'Not specified';
    
    const workerType = workerProfile.worker_type;
    if (!workerType) return 'Not specified';
    
    // Convert enum values to human-readable format
    const typeMap: { [key: string]: string } = {
      'employee': 'Employee',
      'contractor': 'Contractor',
      'freelancer': 'Freelancer',
      'consultant': 'Consultant',
      'intern': 'Intern',
      'student': 'Student'
    };
    
    return typeMap[workerType] || workerType;
  }

  getHumanReadableExperience(workerProfile: any): string {
    if (!workerProfile) return 'Not specified';
    
    const experience = workerProfile.experience;
    if (!experience || experience === 0) return 'No experience';
    
    const years = parseInt(experience.toString());
    if (years === 1) return '1 year';
    return `${years} years`;
  }

  getHumanReadableLocation(workerProfile: any): string {
    if (!workerProfile) return 'Not specified';
    
    const city = workerProfile.city || '';
    const country = workerProfile.country_of_residence || '';
    
    if (city && country) {
      return `${city}, ${country}`;
    } else if (city) {
      return city;
    } else if (country) {
      return country;
    }
    
    return 'Not specified';
  }

  getHumanReadableEducation(workerProfile: any): string {
    if (!workerProfile) return 'Not specified';
    
    const education = workerProfile.education || workerProfile.highest_education;
    if (!education) return 'Not specified';
    
    return education;
  }

  onImageError(event: any): void {
    // Fallback to default avatar when image fails to load
    const target = event.target as HTMLImageElement;
    if (target) {
      target.src = this.createDefaultAvatar(null);
    }
  }

  getApplicationMessage(application: any): string {
    return (application as any)?.message || '';
  }

  hasApplicationMessage(application: any): boolean {
    return !!(application as any)?.message;
  }

  getStatusDisplayName(status: string): string {
    const statusMap: { [key: string]: string } = {
      'applied': 'Applied',
      'under_review': 'Under Review',
      'rejected': 'Rejected'
    };
    return statusMap[status] || status;
  }

  onStatusChange(application: Application, newStatus: string): void {
    // Prevent multiple clicks while updating
    if (this.isUpdatingStatus()) {
      return;
    }

    // Set loading state
    this.isUpdatingStatus.set(true);

    // Show loading message
    this.messageService.add({
      severity: 'info',
      summary: 'Updating Status',
      detail: 'Please wait while we update the application status...',
      life: 2000
    });

    // Make API call to update application status
    this.applicationService.updateApplicationStatus(application.id, newStatus).subscribe({
      next: (response) => {
        // Update the application status in the local array
        (application as any).status = newStatus;
        
        this.messageService.add({
          severity: 'success',
          summary: 'Status Updated',
          detail: `Application status successfully changed to ${this.getStatusDisplayName(newStatus)}`,
          life: 3000
        });
        
        // Reset loading state
        this.isUpdatingStatus.set(false);
      },
      error: (error) => {
       // console.error('Error updating application status:', error);
        
        // Revert the status change in the UI
        // You might want to reload the applications or handle this differently
        
        this.messageService.add({
          severity: 'error',
          summary: 'Update Failed',
          detail: 'Failed to update application status. Please try again.',
          life: 5000
        });
        
        // Reset loading state
        this.isUpdatingStatus.set(false);
      }
    });
  }

  onDownloadCV(application: Application): void {
    // TODO: Implement CV download functionality
    this.messageService.add({
      severity: 'info',
      summary: 'Download CV',
      detail: 'CV download functionality will be implemented soon',
      life: 3000
    });
  }

  contactViaWhatsApp(application: Application, event: Event): void {
    event.stopPropagation();
    
    const workerProfile = application.worker_profile;
    const workerId = application.worker_id;
    
    if (!workerId) {
      this.messageService.add({ 
        severity: 'error', 
        summary: 'Error', 
        detail: 'Worker ID not found',
        life: 5000 
      });
      return;
    }

    // Check permission to contact this worker
    this.subscriptionPermissionService.canContactWorker(workerId).subscribe({
      next: (canContact) => {
        if (!canContact) {
          this.messageService.add({ 
            severity: 'warn', 
            summary: 'Subscription Required', 
            detail: 'You are not subscribed to a higher plan. Please upgrade your subscription to access this feature.',
            life: 5000 
          });
          return;
        }
        
        // Permission granted, proceed with WhatsApp contact
        this.openWhatsAppContact(workerProfile, event);
      },
      error: () => {
        this.messageService.add({ 
          severity: 'error', 
          summary: 'Error', 
          detail: 'Failed to check permissions',
          life: 5000 
        });
      }
    });
  }

  private openWhatsAppContact(workerProfile: any, event: Event): void {
    // Get worker's phone number with country code
    const countryCode = workerProfile?.phone_country_code || '';
    const phoneNumber = workerProfile?.phone_number || '';
    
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
      this.showContactError('Sorry, this worker\'s phone number is not available for WhatsApp contact.');
      return;
    }
    
    // Remove all non-digit characters except + for WhatsApp URL
    const cleanNumber = fullNumber.replace(/[^\d+]/g, '');
    
    // Validate phone number
    if (!cleanNumber || cleanNumber.length < 10) {
      this.showContactError('Sorry, this worker\'s phone number is not available for WhatsApp contact.');
      return;
    }
    
    // Open WhatsApp directly
    const whatsappUrl = `https://wa.me/${cleanNumber}`;
    window.open(whatsappUrl, '_blank');
    
    this.messageService.add({
      severity: 'success',
      summary: 'Success',
      detail: 'Opening WhatsApp...',
      life: 3000
    });
  }

  private showContactError(message: string): void {
    this.messageService.add({
      severity: 'error',
      summary: 'Contact Not Available',
      detail: message,
      life: 5000
    });
  }

  formatSalary(min?: number, max?: number): string {
    if (!min && !max) return this.translateService.instant('company_jobs.view_job.not_specified');
    if (!min) return this.translateService.instant('company_jobs.up_to', { amount: max?.toLocaleString() });
    if (!max) return this.translateService.instant('company_jobs.from', { amount: min?.toLocaleString() });
    return this.translateService.instant('company_jobs.range', { min: min?.toLocaleString(), max: max?.toLocaleString() });
  }

  formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  }

  getCountryLabel(value: string): string {
    const country = this.countries().find(c => c.value === value);
    return country ? country.label : value || 'Not specified';
  }

  // Form validation helpers
  isFieldInvalid(fieldName: string): boolean {
    const field = this.jobForm.get(fieldName);
    return !!(field && field.invalid && (field.dirty || field.touched));
  }

  getFieldError(fieldName: string): string {
    const field = this.jobForm.get(fieldName);
    if (field && field.errors) {
      if (field.errors['required']) return `${fieldName} is required`;
      if (field.errors['minlength']) return `${fieldName} is too short`;
      if (field.errors['min']) return `${fieldName} must be greater than 0`;
      if (field.errors['salaryRange']) return 'Maximum salary must be greater than or equal to minimum salary';
    }
    return '';
  }

  // Match Score Helper Methods
  getMatchScoreColor(score: number): string {
    if (score >= 80) return '#10b981'; // green
    if (score >= 60) return '#3b82f6'; // blue
    if (score >= 40) return '#f59e0b'; // orange
    return '#ef4444'; // red
  }

  getScoreColor(score: number): string {
    return this.getMatchScoreColor(score);
  }

  getMatchRecommendationLabel(recommendation: string): string {
    const labels: { [key: string]: string } = {
      'strong_match': 'Strong Match',
      'good_match': 'Good Match',
      'moderate_match': 'Moderate Match',
      'weak_match': 'Weak Match'
    };
    return labels[recommendation] || recommendation;
  }

  getMatchRecommendationSeverity(recommendation: string): 'success' | 'info' | 'warning' | 'danger' {
    const severityMap: { [key: string]: 'success' | 'info' | 'warning' | 'danger' } = {
      'strong_match': 'success',
      'good_match': 'info',
      'moderate_match': 'warning',
      'weak_match': 'danger'
    };
    return severityMap[recommendation] || 'info';
  }
}
