import { Injectable, inject } from '@angular/core';
import { Meta, Title } from '@angular/platform-browser';
import { Router, ActivatedRoute } from '@angular/router';
import { DOCUMENT } from '@angular/common';
import { environment } from '../../../environments/environment';

export interface SEOData {
  title?: string;
  description?: string;
  keywords?: string;
  image?: string;
  url?: string;
  type?: string;
  author?: string;
  publishedTime?: string;
  modifiedTime?: string;
  locale?: string;
  alternateLocales?: string[];
  noindex?: boolean;
  nofollow?: boolean;
  canonical?: string;
  ogTitle?: string;
  ogDescription?: string;
  ogImage?: string;
  ogType?: string;
  ogUrl?: string;
  ogSiteName?: string;
  twitterCard?: 'summary' | 'summary_large_image' | 'app' | 'player';
  twitterTitle?: string;
  twitterDescription?: string;
  twitterImage?: string;
  twitterSite?: string;
  twitterCreator?: string;
  structuredData?: any;
}

@Injectable({
  providedIn: 'root'
})
export class SeoService {
  private title = inject(Title);
  private meta = inject(Meta);
  private router = inject(Router);
  private document = inject(DOCUMENT);
  private readonly defaultImage = '/assets/images/og-image.jpg';
  private readonly defaultSiteName = environment.appName;
  private readonly defaultLocale = 'en_US';

  /**
   * Update SEO meta tags for the current page
   */
  updateSEO(data: SEOData): void {
    const currentUrl = data.url || this.getCurrentUrl();
    const locale = data.locale || this.getCurrentLocale() || 'en';
    const localeAlternate = locale === 'en' ? 'ar' : 'en';
    
    // Set title
    if (data.title) {
      const fullTitle = data.title.includes(this.defaultSiteName) 
        ? data.title 
        : `${data.title} | ${this.defaultSiteName}`;
      this.title.setTitle(fullTitle);
    }

    // Remove existing meta tags
    this.removeExistingMetaTags();

    // Basic Meta Tags
    if (data.description) {
      this.meta.updateTag({ name: 'description', content: data.description });
    }
    
    if (data.keywords) {
      this.meta.updateTag({ name: 'keywords', content: data.keywords });
    }
    
    if (data.author) {
      this.meta.updateTag({ name: 'author', content: data.author });
    }

    // Robots Meta
    const robots = this.buildRobotsMeta(data.noindex, data.nofollow);
    if (robots) {
      this.meta.updateTag({ name: 'robots', content: robots });
    }

    // Canonical URL
    const canonicalUrl = data.canonical || currentUrl;
    this.updateCanonicalUrl(canonicalUrl);

    // Open Graph Tags
    this.updateOpenGraphTags(data, currentUrl, locale);

    // Twitter Card Tags
    this.updateTwitterCardTags(data);

    // Language Alternatives
    if (data.alternateLocales || locale) {
      this.updateAlternateLanguages(currentUrl, locale, localeAlternate, data.alternateLocales);
    }

    // Structured Data (JSON-LD)
    if (data.structuredData) {
      this.updateStructuredData(data.structuredData);
    }

    // Article specific meta tags
    if (data.publishedTime) {
      this.meta.updateTag({ property: 'article:published_time', content: data.publishedTime });
    }
    if (data.modifiedTime) {
      this.meta.updateTag({ property: 'article:modified_time', content: data.modifiedTime });
    }
  }

  /**
   * Set title only (quick update)
   */
  setTitle(title: string): void {
    const fullTitle = title.includes(this.defaultSiteName) 
      ? title 
      : `${title} | ${this.defaultSiteName}`;
    this.title.setTitle(fullTitle);
  }

  /**
   * Update Open Graph tags
   */
  private updateOpenGraphTags(data: SEOData, url: string, locale: string): void {
    const ogImage = this.getAbsoluteUrl(data.ogImage || data.image || this.defaultImage);
    const ogTitle = data.ogTitle || data.title || this.defaultSiteName;
    const ogDescription = data.ogDescription || data.description || '';
    const ogType = data.ogType || data.type || 'website';
    const ogUrl = data.ogUrl || url;
    const ogSiteName = data.ogSiteName || this.defaultSiteName;

    this.meta.updateTag({ property: 'og:title', content: ogTitle });
    this.meta.updateTag({ property: 'og:description', content: ogDescription });
    this.meta.updateTag({ property: 'og:image', content: ogImage });
    this.meta.updateTag({ property: 'og:type', content: ogType });
    this.meta.updateTag({ property: 'og:url', content: ogUrl });
    this.meta.updateTag({ property: 'og:site_name', content: ogSiteName });
    this.meta.updateTag({ property: 'og:locale', content: this.getLocaleCode(locale) });
    
    if (data.alternateLocales) {
      data.alternateLocales.forEach(loc => {
        this.meta.updateTag({ property: 'og:locale:alternate', content: this.getLocaleCode(loc) });
      });
    }
  }

  /**
   * Update Twitter Card tags
   */
  private updateTwitterCardTags(data: SEOData): void {
    const twitterCard = data.twitterCard || 'summary_large_image';
    const twitterTitle = data.twitterTitle || data.title || this.defaultSiteName;
    const twitterDescription = data.twitterDescription || data.description || '';
    const twitterImage = this.getAbsoluteUrl(data.twitterImage || data.image || this.defaultImage);
    const twitterSite = data.twitterSite || '@amaniya'; // Update with actual Twitter handle
    const twitterCreator = data.twitterCreator || '@amaniya';

    this.meta.updateTag({ name: 'twitter:card', content: twitterCard });
    this.meta.updateTag({ name: 'twitter:title', content: twitterTitle });
    this.meta.updateTag({ name: 'twitter:description', content: twitterDescription });
    this.meta.updateTag({ name: 'twitter:image', content: twitterImage });
    if (twitterSite) {
      this.meta.updateTag({ name: 'twitter:site', content: twitterSite });
    }
    if (twitterCreator) {
      this.meta.updateTag({ name: 'twitter:creator', content: twitterCreator });
    }
  }

  /**
   * Update alternate language links
   */
  private updateAlternateLanguages(
    currentUrl: string, 
    currentLocale: string, 
    alternateLocale: string,
    customAlternates?: string[]
  ): void {
    // Remove existing alternate links
    const existingLinks = this.document.querySelectorAll('link[rel="alternate"][hreflang]');
    existingLinks.forEach(link => link.remove());

    // Add current locale
    const currentLink = this.document.createElement('link');
    currentLink.setAttribute('rel', 'alternate');
    currentLink.setAttribute('hreflang', currentLocale);
    currentLink.setAttribute('href', currentUrl);
    this.document.head.appendChild(currentLink);

    // Add alternate locale
    const alternateUrl = this.replaceLocaleInUrl(currentUrl, alternateLocale);
    const alternateLink = this.document.createElement('link');
    alternateLink.setAttribute('rel', 'alternate');
    alternateLink.setAttribute('hreflang', alternateLocale);
    alternateLink.setAttribute('href', alternateUrl);
    this.document.head.appendChild(alternateLink);

    // Add x-default
    const defaultLink = this.document.createElement('link');
    defaultLink.setAttribute('rel', 'alternate');
    defaultLink.setAttribute('hreflang', 'x-default');
    defaultLink.setAttribute('href', this.replaceLocaleInUrl(currentUrl, 'en'));
    this.document.head.appendChild(defaultLink);

    // Add custom alternates if provided
    if (customAlternates) {
      customAlternates.forEach(locale => {
        const link = this.document.createElement('link');
        link.setAttribute('rel', 'alternate');
        link.setAttribute('hreflang', locale);
        link.setAttribute('href', this.replaceLocaleInUrl(currentUrl, locale));
        this.document.head.appendChild(link);
      });
    }
  }

  /**
   * Update canonical URL
   */
  private updateCanonicalUrl(url: string): void {
    let canonicalLink = this.document.querySelector('link[rel="canonical"]') as HTMLLinkElement;
    
    if (!canonicalLink) {
      canonicalLink = this.document.createElement('link');
      canonicalLink.setAttribute('rel', 'canonical');
      this.document.head.appendChild(canonicalLink);
    }
    
    canonicalLink.setAttribute('href', url);
  }

  /**
   * Update structured data (JSON-LD)
   */
  private updateStructuredData(data: any): void {
    // Remove existing structured data scripts
    const existingScripts = this.document.querySelectorAll('script[type="application/ld+json"]');
    existingScripts.forEach(script => script.remove());

    // Add new structured data
    const script = this.document.createElement('script');
    script.type = 'application/ld+json';
    script.text = JSON.stringify(data);
    this.document.head.appendChild(script);
  }

  /**
   * Remove existing meta tags
   */
  private removeExistingMetaTags(): void {
    // Don't remove all meta tags as some are essential (charset, viewport, etc.)
    // Only remove SEO-related meta tags that we manage
    const metaTagsToRemove = [
      'description',
      'keywords',
      'author',
      'robots',
      'og:title',
      'og:description',
      'og:image',
      'og:type',
      'og:url',
      'og:site_name',
      'og:locale',
      'twitter:card',
      'twitter:title',
      'twitter:description',
      'twitter:image',
      'twitter:site',
      'twitter:creator'
    ];

    metaTagsToRemove.forEach(tag => {
      if (tag.startsWith('og:') || tag.startsWith('twitter:') || tag.startsWith('article:')) {
        this.meta.removeTag(`property="${tag}"`);
      } else {
        this.meta.removeTag(`name="${tag}"`);
      }
    });

    // Remove og:locale:alternate tags
    const ogAlternateTags = this.document.querySelectorAll('meta[property^="og:locale:alternate"]');
    ogAlternateTags.forEach(tag => tag.remove());
  }

  /**
   * Get current URL
   */
  private getCurrentUrl(): string {
    const url = this.router.url;
    return `${environment.siteUrl}${url}`;
  }

  /**
   * Get current locale from URL
   */
  private getCurrentLocale(): string | null {
    const urlSegments = this.router.url.split('/').filter(segment => segment);
    return urlSegments[0] === 'en' || urlSegments[0] === 'ar' ? urlSegments[0] : null;
  }

  /**
   * Replace locale in URL
   */
  private replaceLocaleInUrl(url: string, newLocale: string): string {
    const urlObj = new URL(url);
    const pathSegments = urlObj.pathname.split('/').filter(segment => segment);
    
    if (pathSegments.length > 0 && (pathSegments[0] === 'en' || pathSegments[0] === 'ar')) {
      pathSegments[0] = newLocale;
    } else {
      pathSegments.unshift(newLocale);
    }
    
    urlObj.pathname = '/' + pathSegments.join('/');
    return urlObj.toString();
  }

  /**
   * Get absolute URL
   */
  private getAbsoluteUrl(url: string): string {
    if (url.startsWith('http://') || url.startsWith('https://')) {
      return url;
    }
    if (url.startsWith('//')) {
      return `https:${url}`;
    }
    if (url.startsWith('/')) {
      return `${environment.siteUrl}${url}`;
    }
    return `${environment.siteUrl}/${url}`;
  }

  /**
   * Build robots meta content
   */
  private buildRobotsMeta(noindex?: boolean, nofollow?: boolean): string | null {
    if (noindex === undefined && nofollow === undefined) {
      return null;
    }

    const directives: string[] = [];
    
    if (noindex) {
      directives.push('noindex');
    } else {
      directives.push('index');
    }
    
    if (nofollow) {
      directives.push('nofollow');
    } else {
      directives.push('follow');
    }

    return directives.join(', ');
  }

  /**
   * Get locale code for Open Graph (e.g., 'en' -> 'en_US')
   */
  private getLocaleCode(locale: string): string {
    const localeMap: { [key: string]: string } = {
      'en': 'en_US',
      'ar': 'ar_AE'
    };
    return localeMap[locale] || locale;
  }

  /**
   * Clear all SEO meta tags (useful for error pages)
   */
  clearSEO(): void {
    this.removeExistingMetaTags();
    const canonicalLink = this.document.querySelector('link[rel="canonical"]');
    if (canonicalLink) {
      canonicalLink.remove();
    }
    const structuredDataScripts = this.document.querySelectorAll('script[type="application/ld+json"]');
    structuredDataScripts.forEach(script => script.remove());
  }
}

