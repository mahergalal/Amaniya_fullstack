import { Injectable, inject, effect } from '@angular/core';
import { ThemeService } from './theme.service';

@Injectable({
  providedIn: 'root'
})
export class ThemeInitializerService {
  private themeService = inject(ThemeService);

  initializeTheme(): void {
    // Ensure theme is applied on app startup
    this.themeService.currentTheme(); // This triggers the theme application
    
    // Add global CSS class for theme detection
    const body = document.body;
    
    // Remove any existing theme classes
    body.classList.remove('light-theme', 'dark-theme');
    
    // Add appropriate theme class based on current mode
    if (this.themeService.isDarkMode()) {
      body.classList.add('dark-theme');
    } else {
      body.classList.add('light-theme');
    }
    
    // Use effect to listen for theme changes and update body class
    effect(() => {
      const isDark = this.themeService.isDarkMode();
      body.classList.remove('light-theme', 'dark-theme');
      if (isDark) {
        body.classList.add('dark-theme');
      } else {
        body.classList.add('light-theme');
      }
    });
    
    // Apply theme to document root
    this.applyThemeToDocument();
  }

  private applyThemeToDocument(): void {
    const root = document.documentElement;
    
    // Set theme attributes
    root.setAttribute('data-theme', this.themeService.themeMode());
    root.setAttribute('data-dark-mode', this.themeService.isDarkMode().toString());
    
    // Apply CSS custom properties
    root.style.setProperty('--primary-color', this.themeService.primaryColor());
    root.style.setProperty('--surface-color', this.themeService.surfaceColor());
    
    // Use effect to listen for theme changes and update document
    effect(() => {
      const theme = this.themeService.currentTheme();
      root.setAttribute('data-theme', theme.mode);
      root.setAttribute('data-dark-mode', theme.isDark.toString());
      root.style.setProperty('--primary-color', theme.primaryColor);
      root.style.setProperty('--surface-color', theme.surfaceColor);
    });
  }
}
