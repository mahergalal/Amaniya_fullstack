import { Injectable } from '@angular/core';
import { environment } from '../../../environments/environment';
import { Job, Company } from '../models';

export interface BreadcrumbItem {
  name: string;
  url: string;
}

@Injectable({
  providedIn: 'root'
})
export class StructuredDataService {
  private readonly siteUrl = environment.siteUrl;
  private readonly siteName = environment.appName;

  /**
   * Generate Organization schema for the website
   */
  generateOrganizationSchema(additionalData?: {
    logo?: string;
    contactPoint?: any;
    sameAs?: string[];
  }): any {
    const schema: any = {
      '@context': 'https://schema.org',
      '@type': 'Organization',
      name: this.siteName,
      url: this.siteUrl,
      logo: additionalData?.logo ? this.getAbsoluteUrl(additionalData.logo) : `${this.siteUrl}/assets/images/logo.png`,
      description: 'Amaniya Job Portal - Find your dream job or the perfect candidate. Connect employers and job seekers across the Middle East.',
    };

    if (additionalData?.contactPoint) {
      schema.contactPoint = additionalData.contactPoint;
    }

    if (additionalData?.sameAs && additionalData.sameAs.length > 0) {
      schema.sameAs = additionalData.sameAs;
    }

    return schema;
  }

  /**
   * Generate WebSite schema with search action
   */
  generateWebSiteSchema(): any {
    return {
      '@context': 'https://schema.org',
      '@type': 'WebSite',
      name: this.siteName,
      url: this.siteUrl,
      potentialAction: {
        '@type': 'SearchAction',
        target: {
          '@type': 'EntryPoint',
          urlTemplate: `${this.siteUrl}/en/jobs?search={search_term_string}`
        },
        'query-input': 'required name=search_term_string'
      }
    };
  }

  /**
   * Generate JobPosting schema
   */
  generateJobPostingSchema(job: Job, company?: Company): any {
    const baseUrl = `${this.siteUrl}/en/jobs/${job.id}`;
    const jobLocation = this.extractJobLocation(job);
    
    const schema: any = {
      '@context': 'https://schema.org',
      '@type': 'JobPosting',
      title: job.title,
      description: this.cleanDescription(job.description || ''),
      identifier: {
        '@type': 'PropertyValue',
        name: this.siteName,
        value: job.id?.toString() || ''
      },
      datePosted: job.created_at || new Date().toISOString(),
      validThrough: undefined, // Job model doesn't have deadline field
      employmentType: this.mapEmploymentType(job.type),
      hiringOrganization: company ? this.generateOrganizationForJob(company) : {
        '@type': 'Organization',
        name: job.company?.name || 'Company'
      },
      jobLocation: {
        '@type': 'Place',
      address: {
        '@type': 'PostalAddress',
        addressCountry: jobLocation.country || 'AE',
        addressLocality: jobLocation.locality || ''
      }
      },
      baseSalary: job.salary_min || job.salary_max ? {
        '@type': 'MonetaryAmount',
        currency: 'AED', // Default currency - Job model doesn't have salary_currency
        value: {
          '@type': 'QuantitativeValue',
          minValue: job.salary_min || undefined,
          maxValue: job.salary_max || undefined,
          unitText: 'MONTH'
        }
      } : undefined,
      url: baseUrl,
      directApply: true
    };

    // Remove undefined fields
    return this.removeUndefinedFields(schema);
  }

  /**
   * Generate Organization schema for a company
   */
  generateCompanySchema(company: Company): any {
    const schema: any = {
      '@context': 'https://schema.org',
      '@type': 'Organization',
      name: company.name,
      url: `${this.siteUrl}/en/companies/${company.id}`,
      description: company.description || '',
      logo: company.logo_url ? this.getAbsoluteUrl(company.logo_url) : (company.logo_path ? this.getAbsoluteUrl(company.logo_path) : undefined),
      foundingDate: undefined, // Company model doesn't have founded_year
      numberOfEmployees: company.size ? this.mapCompanySize(company.size) : undefined,
      address: company.address ? {
        '@type': 'PostalAddress',
        addressCountry: company.country || 'AE',
        addressLocality: company.city || '',
        streetAddress: company.address
      } : undefined,
      contactPoint: company.contact_email ? {
        '@type': 'ContactPoint',
        email: company.contact_email,
        contactType: 'Customer Service'
      } : undefined
    };

    if (company.website_url) {
      schema.url = company.website_url;
      schema.sameAs = [company.website_url];
    }

    return this.removeUndefinedFields(schema);
  }

  /**
   * Generate BreadcrumbList schema
   */
  generateBreadcrumbSchema(items: BreadcrumbItem[]): any {
    return {
      '@context': 'https://schema.org',
      '@type': 'BreadcrumbList',
      itemListElement: items.map((item, index) => ({
        '@type': 'ListItem',
        position: index + 1,
        name: item.name,
        item: item.url
      }))
    };
  }

  /**
   * Generate CollectionPage schema for job listings
   */
  generateJobListingPageSchema(totalJobs: number, currentPage: number = 1, perPage: number = 20): any {
    return {
      '@context': 'https://schema.org',
      '@type': 'CollectionPage',
      name: 'Job Listings',
      description: `Browse ${totalJobs} job opportunities on ${this.siteName}`,
      url: `${this.siteUrl}/en/jobs`,
      numberOfItems: totalJobs,
      mainEntity: {
        '@type': 'ItemList',
        numberOfItems: totalJobs,
        itemListElement: [] // Can be populated with actual job items if needed
      }
    };
  }

  /**
   * Generate CollectionPage schema for company listings
   */
  generateCompanyListingPageSchema(totalCompanies: number): any {
    return {
      '@context': 'https://schema.org',
      '@type': 'CollectionPage',
      name: 'Company Directory',
      description: `Browse ${totalCompanies} companies on ${this.siteName}`,
      url: `${this.siteUrl}/en/companies`,
      numberOfItems: totalCompanies
    };
  }

  /**
   * Helper: Generate Organization for Job
   */
  private generateOrganizationForJob(company: Company): any {
    const org: any = {
      '@type': 'Organization',
      name: company.name
    };

    if (company.logo_url) {
      org.logo = this.getAbsoluteUrl(company.logo_url);
    } else if (company.logo_path) {
      org.logo = this.getAbsoluteUrl(company.logo_path);
    }

    return org;
  }

  /**
   * Helper: Map employment type
   */
  private mapEmploymentType(jobType?: string): string {
    const typeMap: { [key: string]: string } = {
      'FULL_TIME': 'FULL_TIME',
      'PART_TIME': 'PART_TIME',
      'CONTRACT': 'CONTRACTOR',
      'FREELANCE': 'CONTRACTOR',
      'INTERNSHIP': 'INTERN'
    };

    return typeMap[jobType || ''] || 'FULL_TIME';
  }

  /**
   * Helper: Map company size
   */
  private mapCompanySize(size?: string): any {
    // Return as string representation
    return size;
  }

  /**
   * Helper: Extract job location
   */
  private extractJobLocation(job: Job): { country?: string; locality?: string } {
    return {
      country: job.country || 'AE',
      locality: job.city || ''
    };
  }

  /**
   * Helper: Clean description for schema
   */
  private cleanDescription(description: string): string {
    // Remove HTML tags
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = description;
    let text = tempDiv.textContent || tempDiv.innerText || '';
    
    // Remove extra whitespace
    text = text.replace(/\s+/g, ' ').trim();
    
    // Limit length to 5000 characters (schema.org recommendation)
    if (text.length > 5000) {
      text = text.substring(0, 4997) + '...';
    }
    
    return text;
  }

  /**
   * Helper: Get absolute URL
   */
  private getAbsoluteUrl(url: string): string {
    if (url.startsWith('http://') || url.startsWith('https://')) {
      return url;
    }
    if (url.startsWith('//')) {
      return `https:${url}`;
    }
    if (url.startsWith('/')) {
      return `${this.siteUrl}${url}`;
    }
    return `${this.siteUrl}/${url}`;
  }

  /**
   * Helper: Remove undefined fields from object
   */
  private removeUndefinedFields(obj: any): any {
    if (Array.isArray(obj)) {
      return obj.map(item => this.removeUndefinedFields(item));
    } else if (obj !== null && typeof obj === 'object') {
      const cleaned: any = {};
      Object.keys(obj).forEach(key => {
        const value = obj[key];
        if (value !== undefined) {
          cleaned[key] = this.removeUndefinedFields(value);
        }
      });
      return cleaned;
    }
    return obj;
  }
}

