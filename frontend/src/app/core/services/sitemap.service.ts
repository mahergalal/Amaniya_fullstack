import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, of, forkJoin } from 'rxjs';
import { map, catchError } from 'rxjs/operators';
import { environment } from '../../../environments/environment';
import { JobService } from './job.service';
import { CompanyService } from './company.service';

export interface SitemapUrl {
  loc: string;
  lastmod?: string;
  changefreq?: 'always' | 'hourly' | 'daily' | 'weekly' | 'monthly' | 'yearly' | 'never';
  priority?: number;
}

@Injectable({
  providedIn: 'root'
})
export class SitemapService {
  private http = inject(HttpClient);
  private jobService = inject(JobService);
  private companyService = inject(CompanyService);
  private readonly siteUrl = environment.siteUrl;
  private readonly supportedLocales = ['en', 'ar'];

  /**
   * Generate sitemap XML string
   */
  generateSitemap(urls: SitemapUrl[]): string {
    const urlsXml = urls.map(url => this.generateUrlElement(url)).join('\n');
    
    return `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
${urlsXml}
</urlset>`;
  }

  /**
   * Generate sitemap for all public pages
   */
  generateFullSitemap(): Observable<string> {
    const staticUrls: SitemapUrl[] = this.getStaticUrls();
    
    // Fetch dynamic content (jobs and companies)
    return this.getDynamicUrls().pipe(
      map(dynamicUrls => {
        const allUrls = [...staticUrls, ...dynamicUrls];
        return this.generateSitemap(allUrls);
      }),
      catchError(error => {
        console.error('Error generating sitemap:', error);
        // Return sitemap with static URLs only if dynamic fetch fails
        return of(this.generateSitemap(staticUrls));
      })
    );
  }

  /**
   * Get static URLs (pages that don't change frequently)
   */
  private getStaticUrls(): SitemapUrl[] {
    const urls: SitemapUrl[] = [];
    const today = new Date().toISOString().split('T')[0];

    // Home pages for each locale
    this.supportedLocales.forEach(locale => {
      urls.push({
        loc: `${this.siteUrl}/${locale}`,
        lastmod: today,
        changefreq: 'daily',
        priority: 1.0
      });
    });

    // Static pages for each locale
    const staticPages = [
      { path: '/jobs', priority: 0.9, changefreq: 'hourly' as const },
      { path: '/companies', priority: 0.8, changefreq: 'daily' as const },
      { path: '/about', priority: 0.5, changefreq: 'monthly' as const },
      { path: '/contact', priority: 0.5, changefreq: 'monthly' as const },
      { path: '/privacy', priority: 0.3, changefreq: 'yearly' as const },
      { path: '/terms', priority: 0.3, changefreq: 'yearly' as const }
    ];

    this.supportedLocales.forEach(locale => {
      staticPages.forEach(page => {
        urls.push({
          loc: `${this.siteUrl}/${locale}${page.path}`,
          lastmod: today,
          changefreq: page.changefreq,
          priority: page.priority
        });
      });
    });

    return urls;
  }

  /**
   * Get dynamic URLs (jobs and companies)
   */
  private getDynamicUrls(): Observable<SitemapUrl[]> {
    const urls: SitemapUrl[] = [];

    // Fetch jobs and companies in parallel
    const jobsObs = this.jobService.getJobs({ per_page: 10000 }).pipe(
      map(response => {
        // API response structure: ApiResponse<Job[]> = { success, message, data: Job[] }
        const jobs = response?.data || [];
        if (Array.isArray(jobs) && jobs.length > 0) {
          return jobs.map((job: any) => this.supportedLocales.map(locale => ({
            loc: `${this.siteUrl}/${locale}/jobs/${job.id}`,
            lastmod: job.updated_at ? new Date(job.updated_at).toISOString().split('T')[0] : undefined,
            changefreq: 'weekly' as const,
            priority: 0.7
          }))).flat();
        }
        return [];
      }),
      catchError(() => of([]))
    );

    const companiesObs = this.companyService.getCompanies({ per_page: 10000 }).pipe(
      map(response => {
        // API response structure: ApiResponse<Company[]> = { success, message, data: Company[] }
        const companies = response?.data || [];
        if (Array.isArray(companies) && companies.length > 0) {
          return companies.map((company: any) => this.supportedLocales.map(locale => ({
            loc: `${this.siteUrl}/${locale}/companies/${company.id}`,
            lastmod: company.updated_at ? new Date(company.updated_at).toISOString().split('T')[0] : undefined,
            changefreq: 'monthly' as const,
            priority: 0.6
          }))).flat();
        }
        return [];
      }),
      catchError(() => of([]))
    );

    // Combine both observables using forkJoin
    return forkJoin({
      jobs: jobsObs,
      companies: companiesObs
    }).pipe(
      map(({ jobs, companies }) => {
        urls.push(...(jobs || []), ...(companies || []));
        return urls;
      })
    );
  }

  /**
   * Generate XML element for a single URL
   */
  private generateUrlElement(url: SitemapUrl): string {
    let xml = '  <url>\n';
    xml += `    <loc>${this.escapeXml(url.loc)}</loc>\n`;
    
    if (url.lastmod) {
      xml += `    <lastmod>${url.lastmod}</lastmod>\n`;
    }
    
    if (url.changefreq) {
      xml += `    <changefreq>${url.changefreq}</changefreq>\n`;
    }
    
    if (url.priority !== undefined) {
      xml += `    <priority>${url.priority}</priority>\n`;
    }
    
    // Add alternate language links
    const locale = this.extractLocale(url.loc);
    if (locale) {
      const alternateLocale = locale === 'en' ? 'ar' : 'en';
      const alternateUrl = url.loc.replace(`/${locale}/`, `/${alternateLocale}/`);
      xml += `    <xhtml:link rel="alternate" hreflang="${alternateLocale}" href="${this.escapeXml(alternateUrl)}" />\n`;
      xml += `    <xhtml:link rel="alternate" hreflang="x-default" href="${this.escapeXml(url.loc.replace(`/${locale}/`, '/en/'))}" />\n`;
    }
    
    xml += '  </url>';
    return xml;
  }

  /**
   * Extract locale from URL
   */
  private extractLocale(url: string): string | null {
    const match = url.match(/\/\/(?:[^/]+)\/(en|ar)\//);
    return match ? match[1] : null;
  }

  /**
   * Escape XML special characters
   */
  private escapeXml(unsafe: string): string {
    return unsafe
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&apos;');
  }

  /**
   * Download sitemap as XML file
   */
  downloadSitemap(): void {
    this.generateFullSitemap().subscribe(sitemapXml => {
      const blob = new Blob([sitemapXml], { type: 'application/xml' });
      const url = window.URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'sitemap.xml';
      link.click();
      window.URL.revokeObjectURL(url);
    });
  }
}

