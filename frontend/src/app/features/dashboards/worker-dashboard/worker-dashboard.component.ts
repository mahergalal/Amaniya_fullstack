import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TableModule } from 'primeng/table';
import { TagModule } from 'primeng/tag';
import { ChartModule } from 'primeng/chart';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { JobCardComponent } from '../../../shared/components/job-card/job-card.component';
import { AuthService } from '../../../core/services/auth.service';
import { JobService } from '../../../core/services/job.service';
import { ApplicationService } from '../../../core/services/application.service';
import { WorkerProfileService } from '../../../core/services/worker-profile.service';
import { Job, Application } from '../../../core/models';

@Component({
  selector: 'app-worker-dashboard',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    CardModule,
    ButtonModule,
    TableModule,
    TagModule,
    ChartModule,
    HeaderComponent,
    FooterComponent,
    JobCardComponent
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
  recentApplications = signal<Application[]>([]);
  recommendedJobs = signal<Job[]>([]);
  statistics = signal<any>(null);
  isLoading = signal<boolean>(false);

  ngOnInit(): void {
    this.loadDashboardData();
  }

  loadDashboardData(): void {
    this.isLoading.set(true);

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
}

