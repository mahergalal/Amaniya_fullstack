import { Component, inject, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, ActivatedRoute, Router } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, FormsModule } from '@angular/forms';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { CardModule } from 'primeng/card';
import { PaginatorModule, PaginatorState } from 'primeng/paginator';
import { SkeletonModule } from 'primeng/skeleton';
import { TagModule } from 'primeng/tag';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { CompanyService } from '../../../core/services/company.service';
import { LanguageService } from '../../../core/services/language.service';
import { SeoService } from '../../../core/services/seo.service';
import { StructuredDataService } from '../../../core/services/structured-data.service';
import { Company } from '../../../core/models';
import { FormattingUtil } from '../../../core/utils/formatting.util';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { environment } from '../../../../environments/environment';

@Component({
  selector: 'app-company-list',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    FormsModule,
    InputTextModule,
    ButtonModule,
    CardModule,
    PaginatorModule,
    SkeletonModule,
    TagModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent
  ],
  templateUrl: './company-list.component.html',
  styleUrl: './company-list.component.scss'
})
export class CompanyListComponent implements OnInit {
  private fb = inject(FormBuilder);
  private companyService = inject(CompanyService);
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private translateService = inject(TranslateService);
  private languageService = inject(LanguageService);
  private seoService = inject(SeoService);
  private structuredDataService = inject(StructuredDataService);

  filterForm: FormGroup;
  companies = signal<Company[]>([]);
  isLoading = signal<boolean>(false);
  
  totalRecords = signal<number>(0);
  currentPage = signal<number>(1);
  perPage = signal<number>(12);

  constructor() {
    this.filterForm = this.fb.group({
      search: ['']
    });
  }

  ngOnInit(): void {
    // Setup SEO
    this.setupSEO();
    
    // Get query params and apply filters
    this.route.queryParams.subscribe(params => {
      if (params['search']) {
        this.filterForm.patchValue({ search: params['search'] });
      }
      
      this.loadCompanies();
    });

    // Load companies initially
    this.loadCompanies();
  }

  setupSEO(): void {
    const currentLang = this.languageService.getCurrentLanguage();
    const companiesUrl = `${environment.siteUrl}/${currentLang}/companies`;
    
    this.seoService.updateSEO({
      title: currentLang === 'ar' ? 'دليل الشركات' : 'Company Directory',
      description: currentLang === 'ar'
        ? 'تصفح آلاف الشركات في الإمارات والخليج. اعثر على أفضل الشركات والفرص الوظيفية.'
        : 'Browse thousands of companies in UAE and GCC. Find the best companies and career opportunities.',
      keywords: currentLang === 'ar'
        ? 'شركات، دليل الشركات، أصحاب العمل، التوظيف، الإمارات، الخليج'
        : 'companies, company directory, employers, hiring, UAE, GCC',
      url: companiesUrl,
      type: 'website',
      image: `${environment.siteUrl}/assets/images/og-companies.jpg`,
      ogType: 'website',
      twitterCard: 'summary_large_image',
      locale: currentLang,
      alternateLocales: currentLang === 'en' ? ['ar'] : ['en']
    });
  }

  updateSEOWithCompanyCount(totalCompanies: number): void {
    const currentLang = this.languageService.getCurrentLanguage();
    const companiesUrl = `${environment.siteUrl}/${currentLang}/companies`;
    
    // Update description with company count
    const description = currentLang === 'ar'
      ? `تصفح ${totalCompanies} شركة في الإمارات والخليج. اعثر على أفضل الشركات والفرص الوظيفية.`
      : `Browse ${totalCompanies} companies in UAE and GCC. Find the best companies and career opportunities.`;
    
    this.seoService.updateSEO({
      description: description,
      url: companiesUrl
    });

    // Add structured data for company listing page
    const companyListingSchema = this.structuredDataService.generateCompanyListingPageSchema(totalCompanies);
    this.seoService.updateSEO({
      structuredData: companyListingSchema
    });
  }

  loadCompanies(): void {
    this.isLoading.set(true);
    
    const formValue = this.filterForm.value;
    const params = {
      search: formValue.search ? formValue.search.trim() : undefined,
      page: this.currentPage(),
      per_page: this.perPage()
    };

    // Remove empty values
    Object.keys(params).forEach(key => {
      const typedKey = key as keyof typeof params;
      if (params[typedKey] === null || params[typedKey] === '' || params[typedKey] === undefined) {
        delete params[typedKey];
      }
    });

    console.log('Loading companies with params:', params);

    this.companyService.getCompanies(params).subscribe({
      next: (response: any) => {
        console.log('API Response:', response);
        if (response && response.data) {
          // Handle nested data structure from API
          const companiesData = response.data.data || response.data;
          this.companies.set(companiesData);
          
          // Handle pagination metadata
          const meta = response.data.meta || response.meta;
          const pagination = response.pagination;
          
          let total = 0;
          if (pagination && pagination.total) {
            total = pagination.total;
            this.totalRecords.set(total);
          } else if (meta) {
            total = meta.total || 0;
            this.totalRecords.set(total);
            this.currentPage.set(meta.current_page || 1);
          }
          
          // Update SEO with company count
          if (total > 0) {
            this.updateSEOWithCompanyCount(total);
          }
        }
        this.isLoading.set(false);
      },
      error: (error) => {
        console.error('Error loading companies:', error);
        this.isLoading.set(false);
      }
    });
  }

  onSearch(): void {
    this.currentPage.set(1); // Reset to first page
    this.loadCompanies();
    
    // Update URL with search params
    this.router.navigate([], {
      relativeTo: this.route,
      queryParams: this.filterForm.value,
      queryParamsHandling: 'merge'
    });
  }

  onClearFilters(): void {
    this.filterForm.reset({
      search: ''
    });
    this.onSearch();
  }

  onPageChange(event: PaginatorState): void {
    this.currentPage.set((event.page || 0) + 1);
    this.perPage.set(event.rows || 12);
    this.loadCompanies();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  onViewCompany(company: Company): void {
    this.router.navigate([this.languageService.getRouteWithLanguage(`/companies/${company.id}`)]);
  }

  hasActiveFilters(): boolean {
    return !!this.filterForm.value.search;
  }

  getCompanySizeLabel(size: string): string {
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
}

