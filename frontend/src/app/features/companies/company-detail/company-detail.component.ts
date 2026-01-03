import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { ChipModule } from 'primeng/chip';
import { DividerModule } from 'primeng/divider';
import { SkeletonModule } from 'primeng/skeleton';
import { ToastModule } from 'primeng/toast';
import { PaginatorModule, PaginatorState } from 'primeng/paginator';
import { MessageService } from 'primeng/api';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { JobCardComponent } from '../../../shared/components/job-card/job-card.component';
import { CompanyService } from '../../../core/services/company.service';
import { AuthService } from '../../../core/services/auth.service';
import { LanguageService } from '../../../core/services/language.service';
import { Company, Job } from '../../../core/models';
import { FormattingUtil } from '../../../core/utils/formatting.util';
import { TranslateModule, TranslateService } from '@ngx-translate/core';

@Component({
  selector: 'app-company-detail',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    CardModule,
    ButtonModule,
    TagModule,
    ChipModule,
    DividerModule,
    SkeletonModule,
    ToastModule,
    PaginatorModule,
    HeaderComponent,
    FooterComponent,
    JobCardComponent,
    TranslateModule
  ],
  providers: [MessageService],
  templateUrl: './company-detail.component.html',
  styleUrl: './company-detail.component.scss'
})
export class CompanyDetailComponent implements OnInit {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private companyService = inject(CompanyService);
  private authService = inject(AuthService);
  private messageService = inject(MessageService);
  private translateService = inject(TranslateService);
  protected languageService = inject(LanguageService);

  company = signal<Company | null>(null);
  jobs = signal<Job[]>([]);
  isLoadingCompany = signal<boolean>(false);
  isLoadingJobs = signal<boolean>(false);
  
  totalRecords = signal<number>(0);
  currentPage = signal<number>(1);
  perPage = signal<number>(12);

  user = this.authService.currentUser;
  isAuthenticated = this.authService.isAuthenticated;

  ngOnInit(): void {
    this.route.params.subscribe(params => {
      const companyId = +params['id'];
      if (companyId) {
        this.loadCompanyDetail(companyId);
        this.loadCompanyJobs(companyId);
      }
    });
  }

  loadCompanyDetail(id: number): void {
    this.isLoadingCompany.set(true);
    this.companyService.getCompany(id).subscribe({
      next: (response: any) => {
        console.log('Company Detail API Response:', response);
        if (response && response.data) {
          this.company.set(response.data);
        }
        this.isLoadingCompany.set(false);
      },
      error: (error) => {
        console.error('Error loading company details:', error);
        this.isLoadingCompany.set(false);
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('company_detail.error'),
          detail: this.translateService.instant('company_detail.failed_load_company')
        });
      }
    });
  }

  loadCompanyJobs(companyId: number): void {
    this.isLoadingJobs.set(true);
    
    const params = {
      page: this.currentPage(),
      per_page: this.perPage()
    };

    this.companyService.getCompanyJobs(companyId, params).subscribe({
      next: (response: any) => {
        console.log('Company Jobs API Response:', response);
        if (response && response.data) {
          // Handle nested data structure from API
          const jobsData = response.data.data || response.data;
          this.jobs.set(jobsData);
          
          // Handle pagination metadata
          const meta = response.data.meta || response.meta;
          const pagination = response.pagination;
          
          if (pagination && pagination.total) {
            this.totalRecords.set(pagination.total);
          } else if (meta) {
            this.totalRecords.set(meta.total || 0);
            this.currentPage.set(meta.current_page || 1);
          }
        }
        this.isLoadingJobs.set(false);
      },
      error: (error) => {
        console.error('Error loading company jobs:', error);
        this.isLoadingJobs.set(false);
      }
    });
  }

  onPageChange(event: PaginatorState): void {
    this.currentPage.set((event.page || 0) + 1);
    this.perPage.set(event.rows || 12);
    const companyId = this.company()?.id;
    if (companyId) {
      this.loadCompanyJobs(companyId);
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  onApplyJob(job: Job): void {
    this.router.navigate(['/jobs', job.id]);
  }

  onViewJob(job: Job): void {
    this.router.navigate(['/jobs', job.id]);
  }

  goBack(): void {
    this.router.navigate(['/companies']);
  }

  hasActiveJobs(): boolean {
    const company = this.company();
    return !!company && !!company.active_jobs_count && company.active_jobs_count > 0;
  }

  getCompanySizeLabel(size: string | undefined): string {
    return FormattingUtil.formatCompanySize(size);
  }

  getCompanySizeColor(size: string): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
    const colors: Record<string, 'success' | 'info' | 'warning' | 'danger' | 'secondary'> = {
      'startup': 'info',
      'small': 'success',
      'medium': 'warning',
      'large': 'danger',
      'enterprise': 'secondary'
    };
    return colors[size] || 'secondary';
  }

  formatIndustry(industry: string | undefined): string {
    return FormattingUtil.formatIndustry(industry);
  }

  /**
   * Get route with language prefix
   */
  getRouteWithLanguage(route: string): string {
    return this.languageService.getRouteWithLanguage(route);
  }
}

