import { Injectable, inject, signal, effect, PLATFORM_ID } from '@angular/core';
import { DOCUMENT, isPlatformBrowser } from '@angular/common';
import { Router, NavigationEnd } from '@angular/router';
import { filter } from 'rxjs/operators';

export type Language = 'en' | 'ar';

const STORAGE_KEY = 'amaniya_language';
const DEFAULT_LANGUAGE: Language = 'en';

@Injectable({
  providedIn: 'root',
})
export class LanguageService {
  private document = inject(DOCUMENT);
  private router = inject(Router);
  private platformId = inject(PLATFORM_ID);

  // Current language signal
  currentLanguage = signal<Language>(DEFAULT_LANGUAGE);

  private isInitialized = false;

  constructor() {
    // Initialize language immediately
    // Note: Router might not be available immediately, so we use a fallback
    this.initializeLanguage();
    this.isInitialized = true;

    // Watch for language changes and update document direction
    // Note: We don't sync with TranslateService here to avoid circular dependency
    // TranslateService is initialized via APP_INITIALIZER
    // Components should listen to currentLanguage signal and sync TranslateService themselves
    effect(() => {
      const lang = this.currentLanguage();
      this.applyLanguageSettings(lang);
    });
  }

  /**
   * Initialize language from route, localStorage, or browser preference
   * All translations are loaded client-side from /assets/i18n/ JSON files
   */
  private initializeLanguage(): void {
    let langToUse: Language | null = null;

    // First, try to get language from current route (if router is available)
    try {
      if (this.router && this.router.url) {
        const currentPath = this.router.url;
        const langFromRoute = this.extractLanguageFromRoute(currentPath);
        if (langFromRoute) {
          langToUse = langFromRoute;
        }
      }
    } catch {
      // Router not available yet, continue with fallback
    }

    // If no language from route, use localStorage or browser preference (SSR compatible)
    if (!langToUse) {
      if (isPlatformBrowser(this.platformId)) {
        const storedLanguage = localStorage.getItem(STORAGE_KEY) as Language | null;
        if (storedLanguage && (storedLanguage === 'en' || storedLanguage === 'ar')) {
          langToUse = storedLanguage;
        } else {
          // Try to detect browser language
          const browserLang = this.document.defaultView?.navigator.language || '';
          langToUse = browserLang.startsWith('ar') ? 'ar' : 'en';
        }
      } else {
        // SSR: Use default language
        langToUse = DEFAULT_LANGUAGE;
      }
    }

    this.currentLanguage.set(langToUse);
    this.applyLanguageSettings(langToUse);
  }

  /**
   * Set the application language
   * All translations are client-side only (loaded from /assets/i18n/ JSON files)
   * Components listening to currentLanguage signal should sync with TranslateService
   * @param lang - The language to set
   * @param persist - Whether to persist to localStorage (default: true)
   */
  setLanguage(lang: Language, persist: boolean = true): void {
    this.currentLanguage.set(lang);
    this.applyLanguageSettings(lang);

    // Persist to localStorage (SSR compatible)
    if (persist && isPlatformBrowser(this.platformId)) {
      localStorage.setItem(STORAGE_KEY, lang);
    }
  }

  /**
   * Toggle between English and Arabic
   * Updates the URL to include the new language prefix
   */
  toggleLanguage(): void {
    const newLang: Language = this.currentLanguage() === 'en' ? 'ar' : 'en';
    this.setLanguage(newLang);
    this.updateRouteWithLanguage(newLang);
  }

  /**
   * Get route with language prefix
   * @param route - Route path (e.g., '/jobs', '/about')
   * @param lang - Optional language, defaults to current language
   * @returns Route with language prefix (e.g., '/ar/jobs', '/en/jobs')
   */
  getRouteWithLanguage(route: string, lang?: Language): string {
    const currentLang = lang || this.currentLanguage();
    // Remove leading slash if present
    const cleanRoute = route.startsWith('/') ? route.slice(1) : route;
    // Remove existing language prefix if present
    const routeWithoutLang = cleanRoute.replace(/^(en|ar)\//, '');
    // Return route with language prefix (no trailing slash for home route)
    if (routeWithoutLang === '' || routeWithoutLang === '/') {
      return `/${currentLang}`;
    }
    return `/${currentLang}/${routeWithoutLang}`;
  }

  /**
   * Extract language from route
   * @param route - Route path
   * @returns Language code if found, null otherwise
   */
  extractLanguageFromRoute(route: string): Language | null {
    const match = route.match(/^\/(en|ar)(\/|$)/);
    if (match && (match[1] === 'en' || match[1] === 'ar')) {
      return match[1] as Language;
    }
    return null;
  }

  /**
   * Remove language prefix from route
   * @param route - Route path with language prefix
   * @returns Route without language prefix
   */
  removeLanguageFromRoute(route: string): string {
    return route.replace(/^\/(en|ar)(\/|$)/, '/');
  }

  /**
   * Update current route with language prefix
   * @param lang - Language to use in route
   */
  private updateRouteWithLanguage(lang: Language): void {
    const currentUrl = this.router.url;
    const routeWithoutLang = this.removeLanguageFromRoute(currentUrl);
    const newRoute = this.getRouteWithLanguage(routeWithoutLang, lang);

    // Navigate to new route with language prefix
    this.router.navigateByUrl(newRoute).catch((error) => {
     // console.error('Failed to update route with language:', error);
    });
  }

  /**
   * Get current language label (EN / AR)
   */
  getLanguageLabel(): string {
    return this.currentLanguage() === 'en' ? 'EN' : 'AR';
  }

  /**
   * Apply language-specific settings (direction, etc.)
   */
  private applyLanguageSettings(lang: Language): void {
    const htmlElement = this.document.documentElement;
    const bodyElement = this.document.body;

    // Set language attribute
    htmlElement.setAttribute('lang', lang);

    // Set text direction
    const direction = lang === 'ar' ? 'rtl' : 'ltr';
    htmlElement.setAttribute('dir', direction);
    bodyElement.setAttribute('dir', direction);

    // Add/remove RTL class for CSS targeting
    if (lang === 'ar') {
      htmlElement.classList.add('rtl');
      bodyElement.classList.add('rtl');
      htmlElement.classList.remove('ltr');
      bodyElement.classList.remove('ltr');
    } else {
      htmlElement.classList.add('ltr');
      bodyElement.classList.add('ltr');
      htmlElement.classList.remove('rtl');
      bodyElement.classList.remove('rtl');
    }
  }

  /**
   * Get current language for API requests (Accept-Language header)
   * Note: This is only for API responses, not for UI translations.
   * All UI translations are client-side only from /assets/i18n/ JSON files.
   */
  getLanguageForApi(): string {
    return this.currentLanguage();
  }

  /**
   * Get current language (convenience method for SEO service)
   */
  getCurrentLanguage(): string {
    return this.currentLanguage();
  }
}
