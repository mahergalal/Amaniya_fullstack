import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { LanguageService } from '../services/language.service';

/**
 * Interceptor to add Accept-Language header to all HTTP requests
 */
export const languageInterceptor: HttpInterceptorFn = (req, next) => {
  const languageService = inject(LanguageService);
  const language = languageService.getLanguageForApi();

  const cloned = req.clone({
    setHeaders: {
      'Accept-Language': language,
    },
  });

  return next(cloned);
};











