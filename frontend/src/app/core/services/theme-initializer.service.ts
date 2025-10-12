import { Injectable, inject } from '@angular/core';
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
  }
}
