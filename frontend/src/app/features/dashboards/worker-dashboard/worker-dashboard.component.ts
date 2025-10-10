import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { FormsModule } from '@angular/forms';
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
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { JobCardComponent } from '../../../shared/components/job-card/job-card.component';
import { JobSearchBannerComponent } from '../../../shared/components/job-search-banner/job-search-banner.component';
import { CompanyGridComponent } from '../../../shared/components/company-grid/company-grid.component';
import { CareerTipsComponent } from '../../../shared/components/career-tips/career-tips.component';
import { AuthService } from '../../../core/services/auth.service';
import { JobService } from '../../../core/services/job.service';
import { ApplicationService } from '../../../core/services/application.service';
import { WorkerProfileService } from '../../../core/services/worker-profile.service';
import { Job, Application, WorkerProfile } from '../../../core/models';

@Component({
  selector: 'app-worker-dashboard',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    FormsModule,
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
    HeaderComponent,
    FooterComponent,
    JobCardComponent,
    JobSearchBannerComponent,
    CompanyGridComponent,
    CareerTipsComponent
  ],
  templateUrl: './worker-dashboard.component.html',
  styleUrl: './worker-dashboard.component.scss'
})
export class WorkerDashboardComponent implements OnInit {
  authService = inject(AuthService);
  jobService = inject(JobService);
  applicationService = inject(ApplicationService);
  profileService = inject(WorkerProfileService);

  user = this.authService.currentUser;
  profile = signal<WorkerProfile | null>(null);
  recentApplications = signal<Application[]>([]);
  recommendedJobs = signal<Job[]>([]);
  profileBasedJobs = signal<Job[]>([]);
  appliedJobs = signal<Job[]>([]);
  alertJobs = signal<Job[]>([]);
  statistics = signal<any>(null);
  isLoading = signal<boolean>(false);
  
  // Search functionality
  searchQuery = signal<string>('');
  
  // Mock data for demonstration
  topEmployers = [
    { name: 'Duncan & Ross', logo: '/assets/logos/duncan-ross.png' },
    { name: 'Raqmiyat', logo: '/assets/logos/raqmiyat.png' },
    { name: 'Wipro', logo: '/assets/logos/wipro.png' },
    { name: 'Sundus', logo: '/assets/logos/sundus.png' },
    { name: 'KBC', logo: '/assets/logos/kbc.png' },
    { name: 'Archirodon', logo: '/assets/logos/archirodon.png' },
    { name: 'Maandag', logo: '/assets/logos/maandag.png' },
    { name: 'Salam', logo: '/assets/logos/salam.png' },
    { name: 'MPH', logo: '/assets/logos/mph.png' },
    { name: 'Innovations', logo: '/assets/logos/innovations.png' }
  ];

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
    { question: 'Applying to Jobs', icon: 'pi-file' },
    { question: 'Jobseeker Profile', icon: 'pi-user' },
    { question: 'Account & Email Settings', icon: 'pi-cog' }
  ];

  pollOptions = [
    'Discussing annual bonus/benefits',
    'Stating your expected figure first',
    'Justifying your current salary',
    'Pushing back on a low offer'
  ];

  ngOnInit(): void {
    this.loadDashboardData();
  }

  loadDashboardData(): void {
    this.isLoading.set(true);

    // Load user profile
    this.profileService.getMyProfile().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.profile.set(response.data);
        }
      }
    });

    // Load recent applications
    this.applicationService.getMyApplications({ per_page: 5 }).subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.recentApplications.set(response.data);
        }
      }
    });

    // Load recommended jobs
    this.jobService.getRecommendedJobs().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.recommendedJobs.set(response.data.slice(0, 3));
          this.profileBasedJobs.set(response.data.slice(0, 5));
        }
      }
    });

    // Load applied jobs
    this.applicationService.getMyApplications({ per_page: 20 }).subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.appliedJobs.set(response.data.map(app => app.job).filter((job): job is Job => job !== undefined));
        }
      }
    });

    // Load statistics
    this.applicationService.getApplicationStatistics().subscribe({
      next: (response) => {
        if (response.success && response.data) {
          this.statistics.set(response.data);
        }
        this.isLoading.set(false);
      }
    });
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
    const profile = this.profile();
    if (!profile) return 0;
    
    let completed = 0;
    const total = 8; // Total fields to check
    
    if (profile.first_name) completed++;
    if (profile.last_name) completed++;
    if (profile.phone_number) completed++;
    if (profile.birth_date) completed++;
    if (profile.education_records && profile.education_records.length > 0) completed++;
    if (profile.work_experiences && profile.work_experiences.length > 0) completed++;
    if (profile.skills && profile.skills.length > 0) completed++;
    if (profile.cv_path || profile.cv_url) completed++;
    
    return Math.round((completed / total) * 100);
  }

  getSearchAppearances(): number {
    return this.statistics()?.search_appearances || 0;
  }

  getEmployerActions(): number {
    return this.statistics()?.employer_actions || 0;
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
    return profile?.skills || [];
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

  getEducationInfo(): string {
    const profile = this.profile();
    
    if (profile?.education_records && profile.education_records.length > 0) {
      const latestEducation = profile.education_records[0];
      return `${latestEducation.education_level.replace('_', ' ')} in ${latestEducation.major}`;
    }
    
    if (profile?.highest_education && profile?.specialization) {
      return `${profile.highest_education} in ${profile.specialization}`;
    }
    
    if (profile?.education) {
      return profile.education;
    }
    
    return 'Add your education';
  }

  getCVCompletionPercentage(): number {
    const profile = this.profile();
    if (profile?.cv_path || profile?.cv_url) {
      return 0; // CV is uploaded, no need to add
    }
    return 8; // Percentage to add if CV is missing
  }

  onUploadCV(): void {
    // TODO: Implement CV upload functionality
    console.log('CV upload clicked');
  }
}

