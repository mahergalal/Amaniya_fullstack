import { Component, OnInit, inject, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ActivatedRoute, Router } from '@angular/router';
import { DomSanitizer, SafeResourceUrl } from '@angular/platform-browser';
import { TranslateModule, TranslateService } from '@ngx-translate/core';

// PrimeNG Modules
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { AvatarModule } from 'primeng/avatar';
import { ProgressSpinnerModule } from 'primeng/progressspinner';
import { MessageModule } from 'primeng/message';
import { DividerModule } from 'primeng/divider';
import { PanelModule } from 'primeng/panel';
import { BadgeModule } from 'primeng/badge';
import { ChipModule } from 'primeng/chip';
import { ToastModule } from 'primeng/toast';

// Components
import { HeaderComponent } from '../../../../shared/components/header/header.component';
import { FooterComponent } from '../../../../shared/components/footer/footer.component';

// Services
import { WorkerProfileService } from '../../../../core/services/worker-profile.service';
import { ThemeService } from '../../../../core/services/theme.service';
import { LanguageService } from '../../../../core/services/language.service';
import { MessageService } from 'primeng/api';

// Models
import { WorkerProfile } from '../../../../core/models';

@Component({
  selector: 'app-view-worker-profile',
  standalone: true,
  imports: [
    CommonModule,
    CardModule,
    ButtonModule,
    TagModule,
    AvatarModule,
    ProgressSpinnerModule,
    MessageModule,
    DividerModule,
    PanelModule,
    BadgeModule,
    ChipModule,
    ToastModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent
  ],
  templateUrl: './view-worker-profile.component.html',
  styleUrl: './view-worker-profile.component.scss'
})
export class ViewWorkerProfileComponent implements OnInit {
  private workerProfileService = inject(WorkerProfileService);
  public themeService = inject(ThemeService);
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private sanitizer = inject(DomSanitizer);
  private translateService = inject(TranslateService);
  public languageService = inject(LanguageService);
  private messageService = inject(MessageService);

  // Signals
  worker = signal<WorkerProfile | null>(null);
  isLoading = signal<boolean>(false);
  error = signal<string | null>(null);

  ngOnInit(): void {
    const workerId = this.route.snapshot.paramMap.get('id');
    if (workerId) {
      this.loadWorkerProfile(workerId);
    } else {
      this.error.set(this.translateService.instant('view_worker_profile.worker_id_not_provided'));
    }
  }

  loadWorkerProfile(workerId: string): void {
    this.isLoading.set(true);
    this.error.set(null);

    this.workerProfileService.getWorkerProfileById(workerId).subscribe({
      next: (response) => {
        console.log('=== API RESPONSE DEBUG ===');
        console.log('Full API response:', response);
        console.log('Response success:', response.success);
        console.log('Response data:', response.data);
        
        if (response.success && response.data) {
          const workerData = response.data; // REST show returns single object
          console.log('Setting worker data:', workerData);
          console.log('User object in response:', workerData.user);
          console.log('Email in response:', workerData.user?.email);
          console.log('CV Path in response:', workerData.cv_path);
          console.log('CV URL in response:', workerData.cv_url);
          console.log('Has CV in response:', workerData.has_cv);
          
          this.worker.set(workerData);
          
          // Verify the signal was set correctly
          console.log('Worker signal after setting:', this.worker());
        } else {
          this.error.set(response.message || this.translateService.instant('view_worker_profile.worker_profile_not_found'));
        }
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading worker profile:', error);
        // Handle subscription limit (403) distinctly
        if (error?.status === 403) {
          this.error.set(this.translateService.instant('view_worker_profile.plan_limit_reached'));
          const route = this.languageService.getRouteWithLanguage('/company/subscription');
          this.router.navigate([route]);
        } else {
          const errorMsg = error.message || this.translateService.instant('common.error');
          this.error.set(this.translateService.instant('view_worker_profile.error_loading_profile', { error: errorMsg }));
        }
        this.isLoading.set(false);
      }
    });
  }

  goBack(): void {
    const route = this.languageService.getRouteWithLanguage('/company/allcvs');
    this.router.navigate([route]);
  }

  contactViaWhatsApp(): void {
    const worker = this.worker();
    if (!worker) return;

    const countryCode = worker.phone_country_code || '';
    const phoneNumber = worker.phone_number || '';
    
    let fullNumber = '';
    if (countryCode && phoneNumber) {
      const cleanCountryCode = countryCode.replace(/^\+/, '');
      fullNumber = `+${cleanCountryCode}${phoneNumber}`;
    } else if (phoneNumber) {
      fullNumber = phoneNumber;
    } else {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('toasts.warning'),
        detail: this.translateService.instant('view_worker_profile.phone_not_available'),
        life: 5000
      });
      return;
    }
    
    const cleanNumber = fullNumber.replace(/[^\d+]/g, '');
    const message = `Hello ${this.getWorkerDisplayName()}, I'm interested in your services. Could we discuss further?`;
    const whatsappUrl = `https://wa.me/${cleanNumber.replace(/\D/g, '')}?text=${encodeURIComponent(message)}`;
    
    window.open(whatsappUrl, '_blank');
  }

  async downloadCV(): Promise<void> {
    const worker = this.worker();
    if (!worker) {
      console.error('No worker data available');
      return;
    }

    console.log('=== CV DOWNLOAD DEBUG ===');
    console.log('Worker data:', {
      has_cv: worker.has_cv,
      cv_url: worker.cv_url,
      cv_path: worker.cv_path,
      user_id: worker.user_id
    });

    // Check if worker has a CV
    if (!worker.has_cv) {
      console.log('Worker has no CV according to has_cv field');
      // Still try to download the known CV file as fallback
    }

    try {
      let cvUrl: string;
      
      if (worker.cv_url) {
        // Use direct CV URL if available
        cvUrl = worker.cv_url;
        console.log('Using CV URL from API:', cvUrl);
      } else if (worker.cv_path) {
        // Construct URL from CV path (use backend URL)
        cvUrl = `http://localhost:8000/storage/${worker.cv_path}`;
        console.log('Using CV path from API:', cvUrl);
      } else {
        // Fallback: try to construct a generic CV URL based on user ID
        // This should not happen if the API is working correctly
        console.warn('No CV URL or path available from API - this indicates an API issue');
        this.messageService.add({
          severity: 'warn',
          summary: this.translateService.instant('toasts.warning'),
          detail: this.translateService.instant('view_worker_profile.cv_not_available'),
          life: 5000
        });
        return;
      }
      
      console.log('Final CV URL:', cvUrl);
      
      // Method 1: Try to download using fetch first (most reliable for direct download)
      try {
        const response = await fetch(cvUrl, {
          method: 'GET',
          headers: {
            'Accept': 'application/pdf,application/octet-stream,*/*'
          }
        });
        
        if (response.ok) {
          const blob = await response.blob();
          
          // Create a blob URL for download
          const url = window.URL.createObjectURL(blob);
          
          const link = document.createElement('a');
          link.href = url;
          link.download = `${this.getWorkerDisplayName()}_CV.pdf`;
          link.style.display = 'none';
          
          // Ensure the download attribute is set
          link.setAttribute('download', `${this.getWorkerDisplayName()}_CV.pdf`);
          
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
          
          // Clean up the object URL
          window.URL.revokeObjectURL(url);
          
          console.log('Download initiated successfully via fetch');
          return;
        }
      } catch (fetchError) {
        console.log('Fetch download failed, trying fallback method:', fetchError);
      }
      
      // Method 2: Fallback method - Create a temporary link element to trigger download
      const link = document.createElement('a');
      link.href = cvUrl;
      link.download = `${this.getWorkerDisplayName()}_CV.pdf`;
      link.style.display = 'none';
      
      // Force download by setting download attribute and removing any target
      link.setAttribute('download', `${this.getWorkerDisplayName()}_CV.pdf`);
      link.removeAttribute('target'); // Remove target to prevent opening in new tab
      
      // Append to body, click, and remove
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      
      console.log('Download initiated successfully via fallback method');
      
      // Method 3: If still not working, try with a different approach
      setTimeout(() => {
        try {
          const iframe = document.createElement('iframe');
          iframe.style.display = 'none';
          iframe.src = cvUrl;
          document.body.appendChild(iframe);
          
          setTimeout(() => {
            document.body.removeChild(iframe);
          }, 1000);
          
          console.log('Download initiated via iframe method');
        } catch (iframeError) {
          console.log('Iframe method also failed:', iframeError);
        }
      }, 100);
      
    } catch (error) {
      console.error('Error downloading CV:', error);
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('toasts.error'),
        detail: this.translateService.instant('view_worker_profile.failed_download_cv'),
        life: 5000
      });
    }
  }

  // Helper methods
  getWorkerDisplayName(): string {
    const worker = this.worker();
    if (!worker) return 'Unknown';
    
    if (worker.full_name) {
      return worker.full_name;
    }
    return `${worker.first_name || ''} ${worker.last_name || ''}`.trim() || 'Unknown';
  }

  getWorkerLocation(): string {
    const worker = this.worker();
    return worker?.country_of_residence || this.translateService.instant('view_worker_profile.location_not_specified');
  }

  getWorkerExperience(): number {
    const worker = this.worker();
    return worker?.experience || 0;
  }

  getWorkerLanguages(): string {
    const worker = this.worker();
    if (!worker) return '';

    // Handle languages as object with proficiency levels
    if (worker.languages && typeof worker.languages === 'object') {
      const languageEntries = Object.entries(worker.languages);
      if (languageEntries.length > 0) {
        return languageEntries
          .map(([language, proficiency]) => language)
          .join(', ');
      }
    }
    
    // Handle languages as array (fallback)
    if (worker.languages && Array.isArray(worker.languages) && worker.languages.length > 0) {
      return worker.languages.join(', ');
    }
    
    // Also check personal_information.languages
    if (worker.personal_information?.languages) {
      if (typeof worker.personal_information.languages === 'object' && !Array.isArray(worker.personal_information.languages)) {
        const languageEntries = Object.entries(worker.personal_information.languages);
        if (languageEntries.length > 0) {
          return languageEntries
            .map(([language, proficiency]) => language)
            .join(', ');
        }
      } else if (Array.isArray(worker.personal_information.languages) && worker.personal_information.languages.length > 0) {
        return worker.personal_information.languages.join(', ');
      }
    }
    
    return '';
  }

  getWorkerSkills(): string[] {
    const worker = this.worker();
    if (!worker) return [];

    if (worker.skills && worker.skills.length > 0) {
      return worker.skills;
    }
    if (worker.keyskills && worker.keyskills.length > 0) {
      return worker.keyskills;
    }
    return [];
  }

  getProfilePhotoUrl(): string {
    const worker = this.worker();
    if (!worker) return this.createDefaultAvatar();

    if (worker.profile_photo_url) {
      return worker.profile_photo_url;
    }
    return this.createDefaultAvatar();
  }

  private createDefaultAvatar(): string {
    const name = this.getWorkerDisplayName();
    const initials = this.getInitials(name);
    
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

  private getInitials(name: string): string {
    const words = name.trim().split(' ');
    if (words.length >= 2) {
      return (words[0][0] + words[1][0]).toUpperCase();
    } else if (words.length === 1) {
      return words[0].substring(0, 2).toUpperCase();
    }
    return 'W';
  }

  getWorkerJobTitle(): string {
    const worker = this.worker();
    if (!worker) return 'Professional Worker';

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
      return worker.skills[0];
    }
    return 'Professional Worker';
  }

  getNationality(): string {
    const worker = this.worker();
    return worker?.nationality || this.translateService.instant('view_worker_profile.not_specified');
  }

  getBio(): string {
    const worker = this.worker();
    return worker?.bio || this.translateService.instant('view_worker_profile.no_summary');
  }

  getWorkExperienceRecords(): any[] {
    const worker = this.worker();
    if (!worker) return [];

    if (worker.work_experiences && worker.work_experiences.length > 0) {
      return worker.work_experiences;
    }
    if (worker.work_experience && worker.work_experience.length > 0) {
      return worker.work_experience;
    }
    return [];
  }

  getEducationRecords(): any[] {
    const worker = this.worker();
    if (worker?.education_records && Array.isArray(worker.education_records)) {
      return worker.education_records;
    }
    // Fallback to education field if education_records doesn't exist
    if (worker?.education && Array.isArray(worker.education)) {
      return worker.education;
    }
    return [];
  }

  getPersonalInformation(): any {
    const worker = this.worker();
    return worker?.personal_information || null;
  }

  getJobPreferences(): any[] {
    const worker = this.worker();
    if (worker?.job_preferences && Array.isArray(worker.job_preferences)) {
      return worker.job_preferences;
    }
    // If no job_preferences array, create a single object from individual fields
    if (worker) {
      const preferences: any = {};
      if (worker.desired_professional_level) preferences.professional_level = worker.desired_professional_level;
      if (worker.desired_work_type) preferences.work_type = worker.desired_work_type;
      if (worker.expected_salary) preferences.expected_salary = worker.expected_salary;
      if (worker.desired_job_titles) preferences.job_titles = worker.desired_job_titles;
      if (worker.desired_countries) preferences.countries = worker.desired_countries;
      
      // Only return array if we have at least one preference
      if (Object.keys(preferences).length > 0) {
        return [preferences];
      }
    }
    return [];
  }

  onImageError(event: any): void {
    const img = event.target;
    const workerName = img.alt || 'Worker';
    const initials = this.getInitials(workerName);
    
    const canvas = document.createElement('canvas');
    canvas.width = 100;
    canvas.height = 100;
    const ctx = canvas.getContext('2d');
    
    if (ctx) {
      const gradient = ctx.createLinearGradient(0, 0, 100, 100);
      gradient.addColorStop(0, '#C7A76E');
      gradient.addColorStop(1, '#B8965A');
      
      ctx.fillStyle = gradient;
      ctx.fillRect(0, 0, 100, 100);
      
      ctx.fillStyle = 'white';
      ctx.font = 'bold 32px Arial, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(initials, 50, 50);
      
      img.src = canvas.toDataURL();
    }
  }

  // Human-readable data transformation methods
  getHumanReadableJobTitle(jobTitle?: string): string {
    if (!jobTitle) return 'Professional Worker';
    
    // Convert snake_case to Title Case
    return jobTitle
      .split('_')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ');
  }

  getHumanReadableLocation(): string {
    const worker = this.worker();
    if (!worker?.country_of_residence) return this.translateService.instant('view_worker_profile.location_not_specified');
    
    return this.getHumanReadableCountry(worker.country_of_residence);
  }

  getHumanReadableNationality(nationality?: string): string {
    if (!nationality) return this.translateService.instant('view_worker_profile.not_specified');
    return this.getHumanReadableCountry(nationality);
  }

  getHumanReadableCountry(country?: string): string {
    if (!country) return this.translateService.instant('view_worker_profile.not_specified');
    
    // Map enum values to country names
    const countryMap: { [key: string]: string } = {
      'saudi_arabia': 'Saudi Arabia',
      'uae': 'UAE',
      'qatar': 'Qatar',
      'kuwait': 'Kuwait',
      'bahrain': 'Bahrain',
      'oman': 'Oman',
      'yemen': 'Yemen',
      'jordan': 'Jordan',
      'lebanon': 'Lebanon',
      'syria': 'Syria',
      'iraq': 'Iraq',
      'iran': 'Iran',
      'turkey': 'Turkey',
      'egypt': 'Egypt',
      'morocco': 'Morocco',
      'tunisia': 'Tunisia',
      'algeria': 'Algeria',
      'libya': 'Libya',
      'sudan': 'Sudan',
      'usa': 'United States',
      'uk': 'United Kingdom',
      'canada': 'Canada',
      'australia': 'Australia',
      'germany': 'Germany',
      'france': 'France',
      'italy': 'Italy',
      'spain': 'Spain',
      'netherlands': 'Netherlands',
      'sweden': 'Sweden',
      'norway': 'Norway',
      'denmark': 'Denmark',
      'finland': 'Finland',
      'singapore': 'Singapore',
      'malaysia': 'Malaysia',
      'thailand': 'Thailand',
      'india': 'India',
      'china': 'China',
      'japan': 'Japan',
      'south_korea': 'South Korea',
      'brazil': 'Brazil',
      'argentina': 'Argentina',
      'mexico': 'Mexico',
      'remote': 'Remote'
    };
    
    const mappedCountry = countryMap[country.toLowerCase()];
    if (mappedCountry) {
      return mappedCountry;
    }
    
    // Convert snake_case to Title Case as fallback
    return country
      .split('_')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ');
  }

  getHumanReadableExperience(): string {
    const experience = this.getWorkerExperience();
    if (experience === 0) return this.translateService.instant('view_worker_profile.entry_level');
    if (experience === 1) return this.translateService.instant('view_worker_profile.year_experience');
    return this.translateService.instant('view_worker_profile.years_experience_text', { years: experience });
  }

  getHumanReadableBio(): string {
    const bio = this.getBio();
    if (bio === this.translateService.instant('view_worker_profile.no_summary')) {
      return this.translateService.instant('view_worker_profile.no_summary_text');
    }
    return bio;
  }

  getHumanReadableSkill(skill: string): string {
    // Map enum values to skill names
    const skillMap: { [key: string]: string } = {
      'php': 'PHP',
      'c_sharp': 'C#',
      'cpp': 'C++',
      'python': 'Python',
      'typescript': 'TypeScript',
      'javascript': 'JavaScript',
      'laravel': 'Laravel',
      'asp_net': 'ASP.NET',
      'java': 'Java',
      'react': 'React',
      'vue': 'Vue.js',
      'angular': 'Angular',
      'node': 'Node.js',
      'mysql': 'MySQL',
      'postgresql': 'PostgreSQL',
      'mongodb': 'MongoDB',
      'redis': 'Redis',
      'docker': 'Docker',
      'kubernetes': 'Kubernetes',
      'aws': 'AWS',
      'azure': 'Azure',
      'git': 'Git'
    };
    
    const mappedSkill = skillMap[skill.toLowerCase()];
    if (mappedSkill) {
      return mappedSkill;
    }
    
    // Convert snake_case to Title Case as fallback
    return skill
      .split('_')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ');
  }

  getHumanReadableIndustry(industry?: string): string {
    if (!industry) return this.translateService.instant('view_worker_profile.not_specified');
    return this.getHumanReadableJobTitle(industry);
  }

  getHumanReadableCity(city?: string): string {
    if (!city) return this.translateService.instant('view_worker_profile.not_specified');
    return this.getHumanReadableJobTitle(city);
  }

  getHumanReadableDuration(record: any): string {
    const startDate = new Date(record.start_date);
    const endDate = record.is_current_job ? new Date() : new Date(record.end_date);
    
    const startFormatted = startDate.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
    const endFormatted = record.is_current_job ? this.translateService.instant('view_worker_profile.present') : endDate.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
    
    return `${startFormatted} - ${endFormatted}`;
  }

  getHumanReadableEducationLevel(level?: string): string {
    if (!level) return this.translateService.instant('view_worker_profile.not_specified');
    
    const levelMap: { [key: string]: string } = {
      'bachelor': "Bachelor's Degree",
      'masters': "Master's Degree",
      'phd': 'PhD',
      'high_school': 'High School',
      'associate': 'Associate Degree',
      'certification': 'Professional Certification'
    };
    
    return levelMap[level] || this.getHumanReadableJobTitle(level);
  }

  getHumanReadableDate(date?: string): string {
    if (!date) return this.translateService.instant('view_worker_profile.not_specified');
    
    try {
      const dateObj = new Date(date);
      return dateObj.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
      });
    } catch {
      return date;
    }
  }

  getHumanReadableProfessionalLevel(level?: string): string {
    if (!level) return this.translateService.instant('view_worker_profile.not_specified');
    
    const levelMap: { [key: string]: string } = {
      'entry': 'Entry Level',
      'junior': 'Junior Level',
      'mid': 'Mid Level',
      'senior': 'Senior Level',
      'lead': 'Lead Level',
      'executive': 'Executive Level'
    };
    
    return levelMap[level] || this.getHumanReadableJobTitle(level);
  }

  getHumanReadableWorkType(workType?: string): string {
    if (!workType) return this.translateService.instant('view_worker_profile.not_specified');
    
    const typeMap: { [key: string]: string } = {
      'full_time': 'Full Time',
      'part_time': 'Part Time',
      'contract': 'Contract',
      'freelance': 'Freelance',
      'remote': 'Remote',
      'hybrid': 'Hybrid'
    };
    
    return typeMap[workType] || this.getHumanReadableJobTitle(workType);
  }

  getHumanReadableSalary(salary?: string): string {
    if (!salary) return this.translateService.instant('view_worker_profile.not_specified');
    
    // If it's just a number, add currency
    if (/^\d+$/.test(salary)) {
      return `$${parseInt(salary).toLocaleString()}`;
    }
    
    return salary;
  }

  getHumanReadablePhone(): string {
    const worker = this.worker();
    if (!worker?.phone_number) return this.translateService.instant('view_worker_profile.not_provided');
    
    const countryCode = worker.phone_country_code || '';
    const phoneNumber = worker.phone_number || '';
    
    if (countryCode && phoneNumber) {
      const cleanCountryCode = countryCode.replace(/^\+/, '');
      return `+${cleanCountryCode} ${phoneNumber}`;
    }
    
    return phoneNumber;
  }

  getHumanReadableLanguages(): string {
    const worker = this.worker();
    if (!worker) return this.translateService.instant('view_worker_profile.not_specified');
    
    // Handle languages array from API
    if (worker.languages && Array.isArray(worker.languages)) {
      const mappedLanguages = worker.languages.map(lang => this.mapLanguageEnum(lang));
      return mappedLanguages.join(', ');
    }
    
    // Fallback to existing method
    const languages = this.getWorkerLanguages();
    if (!languages) return this.translateService.instant('view_worker_profile.not_specified');
    
    // Convert to title case
    return languages
      .split(', ')
      .map(lang => lang.charAt(0).toUpperCase() + lang.slice(1))
      .join(', ');
  }

  private mapLanguageEnum(lang: any): string {
    // Map enum values to language names
    const languageMap: { [key: string]: string } = {
      '0': 'English',
      '1': 'Arabic',
      'english': 'English',
      'arabic': 'Arabic',
      'spanish': 'Spanish',
      'french': 'French',
      'german': 'German',
      'chinese': 'Chinese',
      'japanese': 'Japanese',
      'korean': 'Korean',
      'portuguese': 'Portuguese',
      'italian': 'Italian',
      'russian': 'Russian',
      'hindi': 'Hindi'
    };
    
    return languageMap[lang.toString().toLowerCase()] || lang.toString();
  }

  getHumanReadableGender(gender?: string): string {
    if (!gender) return this.translateService.instant('view_worker_profile.not_specified');
    return gender.charAt(0).toUpperCase() + gender.slice(1);
  }

  getWorkerEmail(): string {
    const worker = this.worker();
    console.log('=== EMAIL DEBUG ===');
    console.log('Worker signal value:', worker);
    console.log('Worker type:', typeof worker);
    console.log('Worker is null/undefined:', worker === null || worker === undefined);
    
    if (worker) {
      console.log('User object exists:', !!worker.user);
      console.log('User object:', worker.user);
      console.log('Email field exists:', !!worker.user?.email);
      console.log('Email value:', worker.user?.email);
      console.log('Email type:', typeof worker.user?.email);
      
      if (worker.user?.email) {
        console.log('Returning email:', worker.user.email);
        return worker.user.email;
      }
    }
    
    console.log('Returning "Not provided"');
    return this.translateService.instant('view_worker_profile.not_provided');
  }

  getLastModifiedDate(): string {
    const worker = this.worker();
    if (!worker?.updated_at) return this.translateService.instant('view_worker_profile.not_provided');
    
    try {
      const dateObj = new Date(worker.updated_at);
      return dateObj.toLocaleString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
      });
    } catch {
      return worker.updated_at;
    }
  }

  getCVUrl(): string | null {
    const worker = this.worker();
    if (!worker) return null;

    if (worker.cv_url) {
      return worker.cv_url;
    } else if (worker.cv_path) {
      return `http://localhost:8000/storage/${worker.cv_path}`;
    }
    
    return null;
  }

  hasCV(): boolean {
    const worker = this.worker();
    if (!worker) return false;
    
    return !!(worker.has_cv || worker.cv_url || worker.cv_path);
  }

  getCVFileType(): string | null {
    const cvUrl = this.getCVUrl();
    if (!cvUrl) return null;

    const urlLower = cvUrl.toLowerCase();
    
    // Check file extension
    if (urlLower.endsWith('.pdf')) {
      return 'pdf';
    } else if (urlLower.endsWith('.doc') || urlLower.endsWith('.docx')) {
      return 'word';
    } else if (urlLower.endsWith('.jpg') || urlLower.endsWith('.jpeg') || 
               urlLower.endsWith('.png') || urlLower.endsWith('.gif') || 
               urlLower.endsWith('.webp') || urlLower.endsWith('.bmp')) {
      return 'image';
    }
    
    // Try to detect from content-type if available
    // Default to pdf if unknown
    return 'pdf';
  }

  isCVPDF(): boolean {
    return this.getCVFileType() === 'pdf';
  }

  isCVWord(): boolean {
    return this.getCVFileType() === 'word';
  }

  isCVImage(): boolean {
    return this.getCVFileType() === 'image';
  }

  getCVViewerUrl(): SafeResourceUrl | null {
    const cvUrl = this.getCVUrl();
    if (!cvUrl) return null;

    const fileType = this.getCVFileType();
    
    // For Word documents, use Google Docs Viewer
    if (fileType === 'word') {
      const viewerUrl = `https://docs.google.com/viewer?url=${encodeURIComponent(cvUrl)}&embedded=true`;
      return this.sanitizer.bypassSecurityTrustResourceUrl(viewerUrl);
    }
    
    // For PDFs, return the direct URL (sanitized)
    return this.sanitizer.bypassSecurityTrustResourceUrl(cvUrl);
  }

}
