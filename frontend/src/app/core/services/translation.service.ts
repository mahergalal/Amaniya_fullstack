import { Injectable } from '@angular/core';
import { BehaviorSubject, Observable, of } from 'rxjs';
import { TranslateService, LangChangeEvent } from '@ngx-translate/core';
import { environment } from '../../../environments/environment';
import { EN_TRANSLATIONS, AR_TRANSLATIONS } from '../i18n';

export interface Locale {
  lang: string;
  data: any;
}

/**
 * Translation Service
 * 
 * Provides a comprehensive API for translations in Angular components.
 * This service wraps TranslateService and provides:
 * - Dynamic language switching with RTL/LTR support
 * - Loading custom translation objects
 * - HTML attribute management for language direction
 * - Observable stream for language changes
 */
@Injectable({
  providedIn: 'root',
})
export class TranslationService {
  // Private properties
  private langIds: any = [];
  currentLang: BehaviorSubject<string> = new BehaviorSubject(environment.defaultLanguage);

  /**
   * Service Constructor
   *
   * @param translateService: TranslateService
   */
  constructor(private translateService: TranslateService) {
    console.log('[TranslationService] Service created');

    // Subscribe to language changes (translations are already loaded by APP_INITIALIZER)
    this.translateService.onLangChange.subscribe((event: LangChangeEvent) => {
      console.log('[TranslationService] Language changed to:', event.lang);
      this.currentLang.next(event.lang);
      localStorage.setItem('amaniya_language', event.lang);
      this.applyLanguageAttributes(event.lang);
    });

    // Get current language from TranslateService (already initialized by APP_INITIALIZER)
    const currentLang = this.translateService.currentLang || this.translateService.getDefaultLang() || environment.defaultLanguage;
    this.currentLang.next(currentLang);
    this.applyLanguageAttributes(currentLang);
    
    console.log('[TranslationService] Current language:', currentLang);
    console.log('[TranslationService] Test translation:', this.translateService.instant('common.home'));
  }

  /**
   * Load Translation - Add or merge custom translations
   *
   * @param args: Locale[]
   */
  loadTranslations(...args: Locale[]): void {
    const locales = [...args];

    locales.forEach((locale) => {
      // Use setTranslation() with the third argument set to true
      // to merge translations instead of replacing them
      this.translateService.setTranslation(locale.lang, locale.data, true);

      if (!this.langIds.includes(locale.lang)) {
        this.langIds.push(locale.lang);
      }
    });

    // Add new languages to the list if not already added
    const newLangs = this.langIds.filter((lang: string) => 
      !this.translateService.getLangs().includes(lang)
    );
    if (newLangs.length > 0) {
      this.translateService.addLangs(newLangs);
    }
  }

  /**
   * Apply language-specific HTML attributes
   *
   * @param lang: string
   */
  private applyLanguageAttributes(lang: string): void {
    if (lang === 'en') {
      document.documentElement?.setAttribute('lang', 'en');
      document.documentElement?.setAttribute('dir', 'ltr');
      document.documentElement?.setAttribute('direction', 'ltr');
      document.documentElement?.setAttribute('style', 'direction: ltr;');
      document.body?.setAttribute('style', 'text-align: left !important;');
    } else {
      document.documentElement?.setAttribute('lang', 'ar');
      document.documentElement?.setAttribute('dir', 'rtl');
      document.documentElement?.setAttribute('direction', 'rtl');
      document.documentElement?.setAttribute('style', 'direction: rtl;');
      document.body?.setAttribute('style', 'text-align: right !important;');
    }
  }

  /**
   * Setup language and ensure translations are available
   *
   * @param lang: any
   */
  setLanguage(lang: any): void {
    if (lang) {
      // Always ensure translations are set (they're already in memory from TypeScript)
      this.translateService.setTranslation('en', EN_TRANSLATIONS, true);
      this.translateService.setTranslation('ar', AR_TRANSLATIONS, true);
      
      this.translateService.use(lang);
      localStorage.setItem('amaniya_language', lang);
    }
  }

  /**
   * Returns selected language
   */
  getSelectedLanguage(): any {
    return localStorage.getItem('amaniya_language') || this.translateService.getDefaultLang();
  }

  /**
   * Refresh/reload translations (ensures they're available)
   */
  refreshTranslations(): void {
    console.log('[TranslationService] Refreshing translations');
    this.translateService.setTranslation('en', EN_TRANSLATIONS);
    this.translateService.setTranslation('ar', AR_TRANSLATIONS);
    
    const currentLang = this.translateService.currentLang || environment.defaultLanguage;
    this.translateService.use(currentLang);
    
    console.log('[TranslationService] Translations refreshed for:', currentLang);
  }

  /**
   * Get translation synchronously (instant)
   * Returns the translation key if translation is not found
   * 
   * @param key - Translation key (e.g., 'common.home')
   * @param params - Optional parameters for interpolation
   * @returns Translated string or key if not found
   */
  translate(key: string, params?: any): string {
    try {
      const translation = this.translateService.instant(key, params);
      return translation && translation !== key ? translation : key;
    } catch (error) {
      console.error(`[TranslationService] Error translating "${key}":`, error);
      return key;
    }
  }

  /**
   * Get translation asynchronously (observable)
   * Use this when you need to wait for translations to load
   * 
   * @param key - Translation key
   * @param params - Optional parameters for interpolation
   * @returns Observable that emits the translated string
   */
  get(key: string | string[], params?: any): Observable<string | any> {
    try {
      return this.translateService.get(key, params);
    } catch (error) {
      return of(key);
    }
  }

  /**
   * Get translation stream (observable that updates when language changes)
   * Use this in templates with async pipe for reactive translations
   * 
   * @param key - Translation key
   * @param params - Optional parameters for interpolation
   * @returns Observable that emits translated strings
   */
  stream(key: string, params?: any): Observable<string> {
    try {
      return this.translateService.stream(key, params);
    } catch (error) {
      return of(key);
    }
  }

  /**
   * Check if a translation key exists
   * 
   * @param key - Translation key to check
   * @returns True if translation exists
   */
  has(key: string): boolean {
    try {
      return this.translateService.instant(key) !== key;
    } catch (error) {
      return false;
    }
  }

  /**
   * Get current language code
   * 
   * @returns Current language code ('en' or 'ar')
   */
  getCurrentLang(): string {
    return (this.translateService.currentLang || this.translateService.getDefaultLang()) as string;
  }
}

