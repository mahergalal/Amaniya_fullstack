import { inject } from '@angular/core';
import { CanActivateFn, Router, ActivatedRouteSnapshot } from '@angular/router';
import { LanguageService, Language } from '../services/language.service';
import { TranslationService } from '../services/translation.service';

/**
 * Language Guard
 * 
 * Extracts language from route and syncs with LanguageService and TranslationService.
 * Redirects to default language if no language prefix is found.
 */
export const languageGuard: CanActivateFn = (route: ActivatedRouteSnapshot) => {
  const languageService = inject(LanguageService);
  const translationService = inject(TranslationService);
  const router = inject(Router);
  
  const langParam = route.params['lang'] as string;
  
  // If language parameter is valid, sync with both LanguageService and TranslationService
  if (langParam && (langParam === 'en' || langParam === 'ar')) {
    const currentLang = languageService.currentLanguage();
    if (currentLang !== langParam) {
      console.log('[LanguageGuard] Switching language to:', langParam);
      // Update language service without triggering route update (to avoid loop)
      languageService.setLanguage(langParam as Language, true);
      // Also update translation service to load correct translations
      translationService.setLanguage(langParam);
    }
    return true;
  }
  
  // If no valid language prefix, redirect to current language
  const currentLang = languageService.currentLanguage();
  const routeWithoutLang = route.url.map(segment => segment.path).join('/');
  const newRoute = `/${currentLang}${routeWithoutLang ? '/' + routeWithoutLang : ''}`;
  
  router.navigateByUrl(newRoute);
  return false;
};

