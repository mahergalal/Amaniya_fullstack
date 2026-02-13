import { Component, OnInit, inject, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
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
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { AuthService } from '../../../core/services/auth.service';
import { JobService } from '../../../core/services/job.service';
import { ApplicationService } from '../../../core/services/application.service';
import { CompanyService } from '../../../core/services/company.service';
import { LanguageService } from '../../../core/services/language.service';
import { Job, Application } from '../../../core/models';

@Component({
  selector: 'app-company-dashboard',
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
    TranslateModule,
    HeaderComponent,
    FooterComponent,
  ],
  templateUrl: './company-dashboard.component.html',
  styleUrl: './company-dashboard.component.scss',
})
export class CompanyDashboardComponent implements OnInit {
  private authService = inject(AuthService);
  private jobService = inject(JobService);
  private applicationService = inject(ApplicationService);
  private companyService = inject(CompanyService);
  private router = inject(Router);
  private translateService = inject(TranslateService);
  public languageService = inject(LanguageService);

  // Dashboard Data
  totalJobs = signal<number>(0);
  activeJobs = signal<number>(0);
  totalApplications = signal<number>(0);
  pendingApplications = signal<number>(0);
  recentJobs = signal<Job[]>([]);
  recentApplications = signal<Application[]>([]);
  isLoading = signal<boolean>(true);

  // Statistics
  jobsChangePercent = signal<number>(0);
  applicationsChangePercent = signal<number>(0);
  successRate = signal<number>(0);
  successRatePerformance = signal<string>('Needs improvement');

  // Hiring Funnel (Job Views + Applications only)
  jobViews = signal<number>(0);
  applicationsProgress = signal<number>(0);

  // Chart Data
  applicationTrendData: any;
  jobPerformanceData: any;
  chartOptions: any;

  // Quick Actions - computed for dynamic translation
  quickActions = computed(() => [
    {
      title: this.translateService.instant('company_dashboard.action_post_job'),
      description: this.translateService.instant('company_dashboard.action_post_job_desc'),
      icon: 'pi pi-plus',
      color: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
      route: '/company/jobs',
      badge: null,
    },
    {
      title: this.translateService.instant('company_dashboard.action_find_workers'),
      description: this.translateService.instant('company_dashboard.action_find_workers_desc'),
      icon: 'pi pi-users',
      color: 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
      route: '/company/allcvs',
      badge: null,
    },
    {
      title: this.translateService.instant('company_dashboard.action_manage_applications'),
      description: this.translateService.instant(
        'company_dashboard.action_manage_applications_desc',
      ),
      icon: 'pi pi-users',
      color: 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
      route: '/company/applications',
      badge: 'pending',
    },
    {
      title: this.translateService.instant('company_dashboard.action_company_profile'),
      description: this.translateService.instant('company_dashboard.action_company_profile_desc'),
      icon: 'pi pi-building',
      color: 'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
      route: '/company/profile',
      badge: null,
    },
    {
      title: this.translateService.instant('company_dashboard.action_subscription_plans'),
      description: this.translateService.instant(
        'company_dashboard.action_subscription_plans_desc',
      ),
      icon: 'pi pi-shopping-cart',
      color: 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
      route: '/company/products',
      badge: null,
    },
  ]);

  // Feature Cards - computed for dynamic translation
  featureCards = computed(() => [
    {
      title: this.translateService.instant('company_dashboard.feature_ai_title'),
      description: this.translateService.instant('company_dashboard.feature_ai_desc'),
      icon: 'pi pi-cog',
      features: [
        this.translateService.instant('company_dashboard.feature_ai_1'),
        this.translateService.instant('company_dashboard.feature_ai_2'),
        this.translateService.instant('company_dashboard.feature_ai_3'),
        this.translateService.instant('company_dashboard.feature_ai_4'),
      ],
      actionText: this.translateService.instant('company_dashboard.feature_ai_action'),
      actionRoute: '/company/features/ai-matching',
    },
    {
      title: this.translateService.instant('company_dashboard.feature_talent_title'),
      description: this.translateService.instant('company_dashboard.feature_talent_desc'),
      icon: 'pi pi-globe',
      features: [
        this.translateService.instant('company_dashboard.feature_talent_1'),
        this.translateService.instant('company_dashboard.feature_talent_2'),
        this.translateService.instant('company_dashboard.feature_talent_3'),
        this.translateService.instant('company_dashboard.feature_talent_4'),
      ],
      actionText: this.translateService.instant('company_dashboard.feature_talent_action'),
      actionRoute: '/company/talent-pool',
    },
    {
      title: this.translateService.instant('company_dashboard.feature_analytics_title'),
      description: this.translateService.instant('company_dashboard.feature_analytics_desc'),
      icon: 'pi pi-chart-bar',
      features: [
        this.translateService.instant('company_dashboard.feature_analytics_1'),
        this.translateService.instant('company_dashboard.feature_analytics_2'),
        this.translateService.instant('company_dashboard.feature_analytics_3'),
        this.translateService.instant('company_dashboard.feature_analytics_4'),
      ],
      actionText: this.translateService.instant('company_dashboard.feature_analytics_action'),
      actionRoute: '/company/analytics',
    },
  ]);

  // Learning Resources - computed for dynamic translation
  learningResources = computed(() => [
    {
      title: this.translateService.instant('company_dashboard.learning_best_practices_title'),
      description: this.translateService.instant('company_dashboard.learning_best_practices_desc'),
      icon: 'pi pi-play-circle',
      duration: '15 min',
      type: 'video',
    },
    {
      title: this.translateService.instant('company_dashboard.learning_interview_title'),
      description: this.translateService.instant('company_dashboard.learning_interview_desc'),
      icon: 'pi pi-file',
      duration: '10 min',
      type: 'guide',
    },
    {
      title: this.translateService.instant('company_dashboard.learning_salary_title'),
      description: this.translateService.instant('company_dashboard.learning_salary_desc'),
      icon: 'pi pi-chart-pie',
      duration: '5 min',
      type: 'tool',
    },
  ]);

  ngOnInit(): void {
    this.loadDashboardData();
    this.initializeCharts();
  }

  private async loadDashboardData(): Promise<void> {
    let applicationTrendsSet = false;
    try {
      this.isLoading.set(true);

      // Load dashboard statistics
      try {
        const statsResponse = await this.companyService.getCompanyStatistics().toPromise();
        if (statsResponse?.success && statsResponse?.data) {
          const stats = statsResponse.data;
          this.totalJobs.set(stats.total_jobs || 0);
          this.totalApplications.set(stats.total_applications || 0);
          this.pendingApplications.set(stats.pending_applications || 0);
          this.activeJobs.set(stats.active_jobs || 0);
          this.jobsChangePercent.set(stats.jobs_change_percent || 0);
          this.applicationsChangePercent.set(stats.applications_change_percent || 0);
          this.successRate.set(stats.success_rate || 0);
          // Set success rate performance from API or use default translated value
          const performance = stats.success_rate_performance || 'Needs improvement';
          this.successRatePerformance.set(
            performance === 'Needs improvement'
              ? this.translateService.instant('company_dashboard.performance_needs_improvement')
              : performance,
          );

          // Hiring Funnel (Job Views + Applications only)
          if (stats.hiring_funnel) {
            this.jobViews.set(stats.hiring_funnel.job_views || 0);
            this.applicationsProgress.set(stats.hiring_funnel.applications_progress ?? 0);
          }

          // Application Trends Chart (dynamic from API)
          if (stats.application_trends && Array.isArray(stats.application_trends)) {
            this.updateApplicationTrendsChart(stats.application_trends);
            applicationTrendsSet = true;
          }
        }
      } catch (statsError) {
        // console.warn('Error loading statistics, using fallback:', statsError);
      }

      // Load jobs - use getCompanyJobsWithCursor same as company/jobs page
      try {
        const jobsResponse = await this.jobService
          .getCompanyJobsWithCursor({ per_page: 10 })
          .toPromise();
        if (jobsResponse && jobsResponse.data) {
          // Handle nested data structure from API (same as company-jobs component)
          let jobsData: Job[] = [];

          // Check if data is directly an array
          if (Array.isArray(jobsResponse.data)) {
            jobsData = jobsResponse.data;
          }
          // Check if data is an object with a data property (nested structure)
          else if (
            jobsResponse.data &&
            typeof jobsResponse.data === 'object' &&
            'data' in jobsResponse.data
          ) {
            const dataObj = jobsResponse.data as any;
            if (Array.isArray(dataObj.data)) {
              jobsData = dataObj.data;
            }
          }

          if (jobsData.length > 0) {
            // Sort by created_at descending to get most recent first
            const sortedJobs = jobsData.sort((a: Job, b: Job) => {
              const dateA = new Date(a.created_at || 0).getTime();
              const dateB = new Date(b.created_at || 0).getTime();
              return dateB - dateA;
            });
            // Get the last 5 posted jobs (most recent)
            this.recentJobs.set(sortedJobs.slice(0, 5));

            // Only update totalJobs if statistics API didn't return it
            if (!this.totalJobs()) {
              this.totalJobs.set(jobsData.length || 0);
              this.activeJobs.set(
                jobsData.filter((job: Job) => job.status === 'active').length || 0,
              );
            }
          }
        }
      } catch (jobsError) {
        // console.error('Error loading company jobs:', jobsError);
      }

      // Load applications - use getCompanyApplications for company users
      try {
        const applicationsResponse = await this.applicationService
          .getCompanyApplications({ per_page: 10 })
          .toPromise();
        if (applicationsResponse && applicationsResponse.data) {
          // Handle different response structures
          let applications: Application[] = [];

          // Check if data is directly an array
          if (Array.isArray(applicationsResponse.data)) {
            applications = applicationsResponse.data;
          }
          // Check if data is an object with applications property
          else if (
            applicationsResponse.data &&
            typeof applicationsResponse.data === 'object' &&
            'applications' in applicationsResponse.data
          ) {
            const dataObj = applicationsResponse.data as {
              applications: Application[];
              job_id?: number;
              count?: number;
            };
            if (Array.isArray(dataObj.applications)) {
              applications = dataObj.applications;
            }
          }

          // Sort by created_at descending to get most recent first
          const sortedApplications = applications.sort((a: Application, b: Application) => {
            const dateA = new Date(a.created_at || 0).getTime();
            const dateB = new Date(b.created_at || 0).getTime();
            return dateB - dateA;
          });

          this.recentApplications.set(sortedApplications.slice(0, 5));

          // Only update totalApplications if statistics API didn't return it
          if (!this.totalApplications()) {
            this.totalApplications.set(applications.length || 0);
            this.pendingApplications.set(
              applications.filter((app: Application) => app.status === 'applied').length || 0,
            );
          }

          // Application Trends fallback: build from loaded applications if API didn't return trends
          if (!applicationTrendsSet && applications.length > 0) {
            const trend = this.buildApplicationTrendsFromApplications(applications);
            this.updateApplicationTrendsChart(trend);
          }
        }
      } catch (applicationsError) {
        // console.error('Error loading company applications:', applicationsError);
      }
    } catch (error) {
      //  console.error('Error loading dashboard data:', error);
    } finally {
      this.isLoading.set(false);
    }
  }

  private initializeCharts(): void {
    // Application Trend Chart - will be updated with real data
    this.applicationTrendData = {
      labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
      datasets: [
        {
          label: 'Applications',
          data: [0, 0, 0, 0, 0, 0],
          borderColor: '#667eea',
          backgroundColor: 'rgba(102, 126, 234, 0.1)',
          tension: 0.4,
          fill: true,
        },
      ],
    };

    // Job Performance Chart
    this.jobPerformanceData = {
      labels: ['Views', 'Applications', 'Interviews', 'Hires'],
      datasets: [
        {
          data: [300, 50, 100, 25],
          backgroundColor: ['#667eea', '#f093fb', '#4facfe', '#43e97b'],
        },
      ],
    };

    this.chartOptions = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false,
        },
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            precision: 0,
          },
        },
      },
    };
  }

  private updateApplicationTrendsChart(trends: { label: string; count: number }[]): void {
    const labels = trends.map((t) => t.label);
    const data = trends.map((t) => t.count);

    this.applicationTrendData = {
      labels: labels,
      datasets: [
        {
          label: this.translateService.instant('company_dashboard.stat_applications'),
          data: data,
          borderColor: '#667eea',
          backgroundColor: 'rgba(102, 126, 234, 0.1)',
          tension: 0.4,
          fill: true,
        },
      ],
    };
  }

  /** Build application trends (last 6 months) from application list when API doesn't return trends. */
  private buildApplicationTrendsFromApplications(
    applications: Application[],
  ): { label: string; count: number }[] {
    const now = new Date();
    const monthNames = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'May',
      'Jun',
      'Jul',
      'Aug',
      'Sep',
      'Oct',
      'Nov',
      'Dec',
    ];
    const result: { label: string; count: number }[] = [];
    for (let i = 5; i >= 0; i--) {
      const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
      const monthStart = new Date(d.getFullYear(), d.getMonth(), 1).getTime();
      const monthEnd = new Date(d.getFullYear(), d.getMonth() + 1, 0, 23, 59, 59).getTime();
      const count = applications.filter((app) => {
        const t = new Date(app.created_at || 0).getTime();
        return t >= monthStart && t <= monthEnd;
      }).length;
      result.push({ label: monthNames[d.getMonth()], count });
    }
    return result;
  }

  getGreeting(): string {
    const hour = new Date().getHours();
    if (hour < 12) return this.translateService.instant('company_dashboard.greeting_morning');
    if (hour < 18) return this.translateService.instant('company_dashboard.greeting_afternoon');
    return this.translateService.instant('company_dashboard.greeting_evening');
  }

  getCurrentUser(): any {
    return this.authService.currentUser();
  }

  getCompanyName(): string {
    const user = this.authService.currentUser();
    return user?.company?.name || 'Company';
  }

  navigateTo(route: string): void {
    const routeWithLanguage = this.languageService.getRouteWithLanguage(route);
    this.router
      .navigate([routeWithLanguage])
      .then((success) => {})
      .catch((error) => {
        // console.error('CompanyDashboardComponent: Navigation error:', error);
      });
  }

  getStatusSeverity(
    status: string,
  ): 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast' | undefined {
    switch (status?.toLowerCase()) {
      case 'applied':
        return 'warning';
      case 'accepted':
        return 'success';
      case 'rejected':
        return 'danger';
      default:
        return 'info';
    }
  }

  formatNumber(num: number): string {
    if (num >= 1000) {
      return (num / 1000).toFixed(1) + 'K';
    }
    return num.toString();
  }

  onJobClick(job: Job): void {
    const route = this.languageService.getRouteWithLanguage(`/company/jobs/view/${job.id}`);
    this.router.navigate([route]);
  }

  getJobTypeLabel(type: string): string {
    if (!type) return '';
    const key = `company_jobs.job_types.${type}`;
    const translated = this.translateService.instant(key);
    return translated !== key ? translated : type;
  }

  getJobStatusLabel(status: string): string {
    if (!status) return '';
    const key = `company_jobs.job_statuses.${status}`;
    const translated = this.translateService.instant(key);
    return translated !== key ? translated : status;
  }
}
