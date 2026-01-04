import { Injectable, signal, computed, effect, PLATFORM_ID, inject } from '@angular/core';
import { isPlatformBrowser } from '@angular/common';

export type ThemeMode = 'light' | 'dark' | 'system';

export interface ColorPalette {
  name: string;
  value: string;
}

export interface ThemeColors {
  primary: ColorPalette[];
  surface: ColorPalette[];
}

export interface ThemeConfig {
  mode: ThemeMode;
  primaryColor: string;
  surfaceColor: string;
}

@Injectable({
  providedIn: 'root'
})
export class ThemeService {
  private platformId = inject(PLATFORM_ID);
  
  // Signals for reactive state management
  private readonly _themeMode = signal<ThemeMode>('system');
  private readonly _primaryColor = signal<string>('#C4A76A'); // Amaniya Workers golden beige accent
  private readonly _surfaceColor = signal<string>('#6b7280'); // Default grey from image
  private readonly _isDarkMode = signal<boolean>(false);

  // Public readonly signals
  readonly themeMode = this._themeMode.asReadonly();
  readonly primaryColor = this._primaryColor.asReadonly();
  readonly surfaceColor = this._surfaceColor.asReadonly();
  readonly isDarkMode = this._isDarkMode.asReadonly();

  // Color palettes with premium options
  readonly colorPalettes: ThemeColors = {
    primary: [
      { name: 'Amaniya Gold', value: '#C4A76A' }, // Default - Amaniya Workers golden beige
      { name: 'Violet', value: '#a855f7' },
      { name: 'Indigo', value: '#6366f1' },
      { name: 'Blue', value: '#3b82f6' },
      { name: 'Cyan', value: '#06b6d4' },
      { name: 'Teal', value: '#14b8a6' },
      { name: 'Emerald', value: '#10b981' },
      { name: 'Green', value: '#22c55e' },
      { name: 'Lime', value: '#84cc16' },
      { name: 'Amber', value: '#f59e0b' },
      { name: 'Orange', value: '#f97316' },
      { name: 'Rose', value: '#f43f5e' },
      { name: 'Pink', value: '#ec4899' },
      { name: 'Red', value: '#ef4444' },
      { name: 'Sky', value: '#0ea5e9' }
    ],
    surface: [
      { name: 'Slate', value: '#64748b' },
      { name: 'Gray', value: '#6b7280' },
      { name: 'Zinc', value: '#71717a' },
      { name: 'Neutral', value: '#737373' },
      { name: 'Stone', value: '#78716c' }
    ]
  };

  // Computed values
  readonly currentTheme = computed(() => ({
    mode: this._themeMode(),
    primaryColor: this._primaryColor(),
    surfaceColor: this._surfaceColor(),
    isDark: this._isDarkMode()
  }));

  constructor() {
    this.initializeTheme();
    this.setupThemeEffects();
    this.setupSystemThemeListener();
  }

  private initializeTheme(): void {
    // Load saved theme from localStorage (SSR compatible)
    if (isPlatformBrowser(this.platformId)) {
      const savedTheme = localStorage.getItem('theme-config');
      if (savedTheme) {
        try {
          const config: ThemeConfig = JSON.parse(savedTheme);
          this._themeMode.set(config.mode);
          this._primaryColor.set(config.primaryColor);
          this._surfaceColor.set(config.surfaceColor);
        } catch (error) {
          console.warn('Failed to parse saved theme config:', error);
        }
      }
    }

    // Apply initial theme
    this.applyTheme();
  }

  private setupThemeEffects(): void {
    // Effect to save theme changes to localStorage (SSR compatible)
    effect(() => {
      if (isPlatformBrowser(this.platformId)) {
        const config: ThemeConfig = {
          mode: this._themeMode(),
          primaryColor: this._primaryColor(),
          surfaceColor: this._surfaceColor()
        };
        localStorage.setItem('theme-config', JSON.stringify(config));
      }
    });

    // Effect to apply theme changes
    effect(() => {
      this.applyTheme();
    });
  }

  private setupSystemThemeListener(): void {
    // Listen for system theme changes (SSR compatible)
    if (isPlatformBrowser(this.platformId) && typeof window !== 'undefined' && window.matchMedia) {
      const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
      
      const handleSystemThemeChange = (e: MediaQueryListEvent) => {
        if (this._themeMode() === 'system') {
          this._isDarkMode.set(e.matches);
        }
      };
      
      mediaQuery.addEventListener('change', handleSystemThemeChange);
      
      // Set initial system theme
      if (this._themeMode() === 'system') {
        this._isDarkMode.set(mediaQuery.matches);
      }
    }
  }

  private applyTheme(): void {
    // SSR compatible - only apply theme in browser
    if (!isPlatformBrowser(this.platformId)) {
      return;
    }

    const root = document.documentElement;
    const mode = this._themeMode();
    let isDark = false;

    switch (mode) {
      case 'light':
        isDark = false;
        break;
      case 'dark':
        isDark = true;
        break;
      case 'system':
        if (typeof window !== 'undefined' && window.matchMedia) {
          isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        }
        break;
    }

    this._isDarkMode.set(isDark);

    // Apply CSS custom properties
    root.setAttribute('data-theme', mode);
    root.setAttribute('data-dark-mode', isDark.toString());
    root.style.setProperty('--primary-color', this._primaryColor());
    root.style.setProperty('--surface-color', this._surfaceColor());

    // Update body and html classes for global styling
    document.body.classList.toggle('dark-theme', isDark);
    document.body.classList.toggle('light-theme', !isDark);
    
    // Also apply to html element for better CSS targeting
    root.classList.toggle('dark', isDark);
    root.classList.toggle('light', !isDark);
  }

  // Public methods
  setThemeMode(mode: ThemeMode): void {
    this._themeMode.set(mode);
  }

  setPrimaryColor(color: string): void {
    this._primaryColor.set(color);
  }

  setSurfaceColor(color: string): void {
    this._surfaceColor.set(color);
  }

  toggleTheme(): void {
    const currentMode = this._themeMode();
    if (currentMode === 'light') {
      this.setThemeMode('dark');
    } else if (currentMode === 'dark') {
      this.setThemeMode('system');
    } else {
      this.setThemeMode('light');
    }
  }

  resetToDefaults(): void {
    this._themeMode.set('system');
    this._primaryColor.set('#C4A76A');
    this._surfaceColor.set('#6b7280');
  }

  forceResetTheme(): void {
    // Clear localStorage
    localStorage.removeItem('theme-config');
    
    // Reset to defaults
    this.resetToDefaults();
    
    // Force immediate application
    this.applyTheme();
    
    console.log('Theme forcefully reset to Amaniya Gold (#C4A76A)');
  }

  // Utility methods
  getPrimaryColorVariants(color: string): string[] {
    // Generate color variants for the selected primary color
    return [
      this.lightenColor(color, 0.9),
      this.lightenColor(color, 0.8),
      this.lightenColor(color, 0.7),
      this.lightenColor(color, 0.6),
      this.lightenColor(color, 0.5),
      color,
      this.darkenColor(color, 0.1),
      this.darkenColor(color, 0.2),
      this.darkenColor(color, 0.3),
      this.darkenColor(color, 0.4)
    ];
  }

  private lightenColor(color: string, factor: number): string {
    const hex = color.replace('#', '');
    const r = parseInt(hex.substr(0, 2), 16);
    const g = parseInt(hex.substr(2, 2), 16);
    const b = parseInt(hex.substr(4, 2), 16);

    const newR = Math.min(255, Math.floor(r + (255 - r) * factor));
    const newG = Math.min(255, Math.floor(g + (255 - g) * factor));
    const newB = Math.min(255, Math.floor(b + (255 - b) * factor));

    return `#${newR.toString(16).padStart(2, '0')}${newG.toString(16).padStart(2, '0')}${newB.toString(16).padStart(2, '0')}`;
  }

  private darkenColor(color: string, factor: number): string {
    const hex = color.replace('#', '');
    const r = parseInt(hex.substr(0, 2), 16);
    const g = parseInt(hex.substr(2, 2), 16);
    const b = parseInt(hex.substr(4, 2), 16);

    const newR = Math.max(0, Math.floor(r * (1 - factor)));
    const newG = Math.max(0, Math.floor(g * (1 - factor)));
    const newB = Math.max(0, Math.floor(b * (1 - factor)));

    return `#${newR.toString(16).padStart(2, '0')}${newG.toString(16).padStart(2, '0')}${newB.toString(16).padStart(2, '0')}`;
  }
}
