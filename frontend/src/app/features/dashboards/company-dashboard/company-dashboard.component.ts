import { Component, OnInit, inject, signal } from '@angular/core';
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
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { AuthService } from '../../../core/services/auth.service';
import { JobService } from '../../../core/services/job.service';
import { ApplicationService } from '../../../core/services/application.service';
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
    HeaderComponent,
    FooterComponent
  ],
  templateUrl: './company-dashboard.component.html',
  styleUrl: './company-dashboard.component.scss'
})
export class CompanyDashboardComponent implements OnInit {
  private authService = inject(AuthService);
  private jobService = inject(JobService);
  private applicationService = inject(ApplicationService);
  private router = inject(Router);

  // Dashboard Data
  totalJobs = signal<number>(0);
  activeJobs = signal<number>(0);
  totalApplications = signal<number>(0);
  pendingApplications = signal<number>(0);
  recentJobs = signal<Job[]>([]);
  recentApplications = signal<Application[]>([]);
  isLoading = signal<boolean>(true);

  // Chart Data
  applicationTrendData: any;
  jobPerformanceData: any;
  chartOptions: any;

  // Quick Actions
  quickActions = [
    {
      title: 'Post New Job',
      description: 'Create and publish a new job posting',
      icon: 'pi pi-plus',
      color: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
      route: '/company/jobs',
      badge: null
    },
    {
      title: 'Find Workers',
      description: 'Browse through qualified worker profiles',
      icon: 'pi pi-users',
      color: 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
      route: '/company/workers',
      badge: null
    },
    {
      title: 'Manage Applications',
      description: 'Review and manage job applications',
      icon: 'pi pi-users',
      color: 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
      route: '/company/applications',
      badge: 'pending'
    },
    {
      title: 'Company Profile',
      description: 'Update your company information',
      icon: 'pi pi-building',
      color: 'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
      route: '/company/profile',
      badge: null
    },
    {
      title: 'Analytics Dashboard',
      description: 'View detailed hiring analytics',
      icon: 'pi pi-chart-line',
      color: 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
      route: '/company/analytics',
      badge: null
    },
    {
      title: 'HR Resources',
      description: 'Access HR tools and templates',
      icon: 'pi pi-book',
      color: 'linear-gradient(135deg, #a8edea 0%, #fed6e3 100%)',
      route: '/company/resources',
      badge: null
    }
  ];

  // Feature Cards
  featureCards = [
    {
      title: 'AI-Powered Matching',
      description: 'Our advanced AI algorithm matches the best candidates to your job requirements automatically.',
      icon: 'pi pi-cog',
      features: ['Smart candidate scoring', 'Skill-based matching', 'Cultural fit analysis', 'Automated shortlisting'],
      actionText: 'Learn More',
      actionRoute: '/company/features/ai-matching'
    },
    {
      title: 'Global Talent Pool',
      description: 'Access millions of qualified professionals from around the world.',
      icon: 'pi pi-globe',
      features: ['6M+ active candidates', '160+ nationalities', 'Remote work options', 'International expertise'],
      actionText: 'Explore Talent',
      actionRoute: '/company/talent-pool'
    },
    {
      title: 'Advanced Analytics',
      description: 'Get insights into your hiring performance with detailed analytics and reports.',
      icon: 'pi pi-chart-bar',
      features: ['Hiring metrics', 'Time-to-hire tracking', 'Source effectiveness', 'ROI analysis'],
      actionText: 'View Reports',
      actionRoute: '/company/analytics'
    }
  ];

  // Learning Resources
  learningResources = [
    {
      title: 'Hiring Best Practices',
      description: 'Learn how to optimize your recruitment process',
      icon: 'pi pi-play-circle',
      duration: '15 min',
      type: 'video'
    },
    {
      title: 'Interview Techniques',
      description: 'Master the art of conducting effective interviews',
      icon: 'pi pi-file',
      duration: '10 min',
      type: 'guide'
    },
    {
      title: 'Salary Benchmarking',
      description: 'Understand market rates for different positions',
      icon: 'pi pi-chart-pie',
      duration: '5 min',
      type: 'tool'
    }
  ];

  ngOnInit(): void {
    this.loadDashboardData();
    this.initializeCharts();
  }

  private async loadDashboardData(): Promise<void> {
    try {
      this.isLoading.set(true);
      
      // Load jobs - using the correct method name
      const jobsResponse = await this.jobService.getJobs().toPromise();
      const jobs = jobsResponse?.data || [];
      this.recentJobs.set(jobs?.slice(0, 5) || []);
      this.totalJobs.set(jobs?.length || 0);
      this.activeJobs.set(jobs?.filter((job: Job) => job.status === 'active').length || 0);
      
      // Load applications - using the correct method name
      const applicationsResponse = await this.applicationService.getApplications().toPromise();
      const applications = Array.isArray(applicationsResponse?.data) 
        ? applicationsResponse.data 
        : applicationsResponse?.data?.applications || [];
      this.recentApplications.set(applications?.slice(0, 5) || []);
      this.totalApplications.set(applications?.length || 0);
      this.pendingApplications.set(applications?.filter((app: Application) => app.status === 'applied').length || 0);
      
    } catch (error) {
      console.error('Error loading dashboard data:', error);
    } finally {
      this.isLoading.set(false);
    }
  }

  private initializeCharts(): void {
    // Application Trend Chart
    this.applicationTrendData = {
      labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
      datasets: [
        {
          label: 'Applications',
          data: [65, 59, 80, 81, 56, 55],
          borderColor: '#667eea',
          backgroundColor: 'rgba(102, 126, 234, 0.1)',
          tension: 0.4
        }
      ]
    };

    // Job Performance Chart
    this.jobPerformanceData = {
      labels: ['Views', 'Applications', 'Interviews', 'Hires'],
      datasets: [
        {
          data: [300, 50, 100, 25],
          backgroundColor: [
            '#667eea',
            '#f093fb',
            '#4facfe',
            '#43e97b'
          ]
        }
      ]
    };

    this.chartOptions = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false
        }
      }
    };
  }

  getGreeting(): string {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good Morning';
    if (hour < 18) return 'Good Afternoon';
    return 'Good Evening';
  }

  getCurrentUser(): any {
    return this.authService.getCurrentUser();
  }

  navigateTo(route: string): void {
    console.log('CompanyDashboardComponent: Navigating to route:', route);
    this.router.navigate([route]).then(success => {
      console.log('CompanyDashboardComponent: Navigation result:', success);
    }).catch(error => {
      console.error('CompanyDashboardComponent: Navigation error:', error);
    });
  }

  getStatusSeverity(status: string): 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast' | undefined {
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
}

