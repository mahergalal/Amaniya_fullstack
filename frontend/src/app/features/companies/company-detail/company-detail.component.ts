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
import { SeoService } from '../../../core/services/seo.service';
import { StructuredDataService } from '../../../core/services/structured-data.service';
import { Company, Job } from '../../../core/models';
import { FormattingUtil } from '../../../core/utils/formatting.util';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { environment } from '../../../../environments/environment';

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
  private seoService = inject(SeoService);
  private structuredDataService = inject(StructuredDataService);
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
          const companyData = response.data;
          this.company.set(companyData);
          
          // Setup SEO after company is loaded
          this.setupSEO(companyData);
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

  setupSEO(company: Company): void {
    const currentLang = this.languageService.getCurrentLanguage();
    const companyUrl = `${environment.siteUrl}/${currentLang}/companies/${company.id}`;
    const companyDescription = this.truncateDescription(company.description || '', 160);
    const companyName = company.name || 'Company';
    
    // Set SEO meta tags
    this.seoService.updateSEO({
      title: companyName,
      description: companyDescription || `${companyName} - View company profile, jobs, and career opportunities`,
      keywords: this.generateCompanyKeywords(company),
      url: companyUrl,
      type: 'website',
      image: company.logo_url ? `${environment.siteUrl}${company.logo_url}` : (company.logo_path ? `${environment.siteUrl}${company.logo_path}` : `${environment.siteUrl}/assets/images/og-company.jpg`),
      ogTitle: companyName,
      ogDescription: companyDescription,
      ogType: 'website',
      ogUrl: companyUrl,
      twitterCard: 'summary_large_image',
      twitterTitle: companyName,
      twitterDescription: companyDescription,
      locale: currentLang,
      alternateLocales: currentLang === 'en' ? ['ar'] : ['en']
    });

    // Generate structured data
    const companySchema = this.structuredDataService.generateCompanySchema(company);
    this.seoService.updateSEO({
      structuredData: companySchema
    });

    // Generate breadcrumb schema
    const breadcrumbSchema = this.structuredDataService.generateBreadcrumbSchema([
      { name: 'Home', url: `${environment.siteUrl}/${currentLang}` },
      { name: 'Companies', url: `${environment.siteUrl}/${currentLang}/companies` },
      { name: companyName, url: companyUrl }
    ]);
    setTimeout(() => {
      const script = document.createElement('script');
      script.type = 'application/ld+json';
      script.text = JSON.stringify(breadcrumbSchema);
      document.head.appendChild(script);
    }, 0);
  }

  private truncateDescription(description: string, maxLength: number): string {
    // Remove HTML tags
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = description;
    let text = tempDiv.textContent || tempDiv.innerText || '';
    text = text.replace(/\s+/g, ' ').trim();
    
    if (text.length <= maxLength) {
      return text;
    }
    return text.substring(0, maxLength - 3) + '...';
  }

  private generateCompanyKeywords(company: Company): string {
    const keywords: string[] = [];
    
    if (company.name) keywords.push(company.name);
    if (company.industry) keywords.push(company.industry);
    if (company.city) keywords.push(`companies in ${company.city}`);
    if (company.country) keywords.push(`companies in ${company.country}`);
    
    keywords.push('company', 'employer', 'jobs', 'career', 'hiring');
    
    return keywords.join(', ');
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

