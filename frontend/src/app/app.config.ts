import {
  ApplicationConfig,
  provideBrowserGlobalErrorListeners,
  provideZoneChangeDetection,
  APP_INITIALIZER,
  PLATFORM_ID,
  inject,
} from '@angular/core';
import { provideRouter } from '@angular/router';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { provideAnimations } from '@angular/platform-browser/animations';
import { isPlatformBrowser } from '@angular/common';
import { MessageService } from 'primeng/api';
import { TranslateService } from '@ngx-translate/core';
import { provideTranslateService } from '@ngx-translate/core';

import { routes } from './app.routes';
import { authInterceptor, errorInterceptor, languageInterceptor } from './core/interceptors';
import { timeoutInterceptor } from './core/interceptors/timeout.interceptor';
import { TranslationService } from './core/services/translation.service';
import { environment } from '../environments/environment';
import { EN_TRANSLATIONS, AR_TRANSLATIONS } from './core/i18n';

// Initialize translations with TypeScript files (no HTTP loading!)
export function initializeApp(translateService: TranslateService): () => void {
  return () => {
    const platformId = inject(PLATFORM_ID);
    
    console.log('[AppConfig] 🚀 Initializing translations from TypeScript files');

    // Add supported languages
    translateService.addLangs(['en', 'ar']);

    // Set translations directly from TypeScript files
    translateService.setTranslation('en', EN_TRANSLATIONS);
    translateService.setTranslation('ar', AR_TRANSLATIONS);
    console.log('[AppConfig] ✅ Translations set for EN and AR');

    // Set default language
    translateService.setDefaultLang(environment.defaultLanguage);

    // Get initial language - SSR compatible
    let initialLang = environment.defaultLanguage;
    if (isPlatformBrowser(platformId)) {
      const storedLang = localStorage.getItem('amaniya_language');
      if (storedLang === 'en' || storedLang === 'ar') {
        initialLang = storedLang;
      }
    }

    // Use the initial language (instant, no HTTP request!)
    translateService.use(initialLang);

    console.log('[AppConfig] ✅ Language set to:', initialLang);
    console.log('[AppConfig] ✅ Test translation:', translateService.instant('common.home'));
  };
}

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),
    provideZoneChangeDetection({ eventCoalescing: true }),
    provideRouter(routes),
    provideHttpClient(
      withInterceptors([languageInterceptor, authInterceptor, timeoutInterceptor, errorInterceptor])
    ),
    provideAnimations(),
    MessageService,
    // Provide TranslateService (no HTTP loader needed - using TypeScript files!)
    provideTranslateService({
      defaultLanguage: environment.defaultLanguage,
    }),
    // Initialize translations with TypeScript files before app starts
    {
      provide: APP_INITIALIZER,
      useFactory: initializeApp,
      deps: [TranslateService],
      multi: true,
    },
    // TranslationService comes AFTER initialization
    TranslationService,
  ],
};
