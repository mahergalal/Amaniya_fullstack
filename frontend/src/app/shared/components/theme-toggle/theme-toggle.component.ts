import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ThemeService, ThemeMode, ColorPalette } from '../../../core/services/theme.service';

@Component({
  selector: 'app-theme-toggle',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './theme-toggle.component.html',
  styleUrls: ['./theme-toggle.component.scss']
})
export class ThemeToggleComponent implements OnInit {
  private themeService = inject(ThemeService);

  // Signals from theme service
  readonly themeMode = this.themeService.themeMode;
  readonly primaryColor = this.themeService.primaryColor;
  readonly surfaceColor = this.themeService.surfaceColor;
  readonly isDarkMode = this.themeService.isDarkMode;
  readonly colorPalettes = this.themeService.colorPalettes;

  // Component state
  readonly showColorPicker = signal<boolean>(false);
  readonly selectedPrimaryIndex = signal<number>(0); // Default to Amaniya Gold (index 0)
  readonly selectedSurfaceIndex = signal<number>(0); // Default to medium grey (index 0)
  
  // Theme modes array for template iteration
  readonly themeModes: ThemeMode[] = ['light', 'dark', 'system'];

  ngOnInit(): void {
    // Initialize selected indices based on current colors
    this.updateSelectedIndices();
  }

  toggleColorPicker(): void {
    this.showColorPicker.update(show => !show);
  }

  setThemeMode(mode: ThemeMode): void {
    this.themeService.setThemeMode(mode);
  }

  selectPrimaryColor(color: ColorPalette, index: number): void {
    this.themeService.setPrimaryColor(color.value);
    this.selectedPrimaryIndex.set(index);
  }

  selectSurfaceColor(color: ColorPalette, index: number): void {
    this.themeService.setSurfaceColor(color.value);
    this.selectedSurfaceIndex.set(index);
  }

  toggleTheme(): void {
    this.themeService.toggleTheme();
  }

  resetTheme(): void {
    this.themeService.forceResetTheme();
    this.selectedPrimaryIndex.set(0);
    this.selectedSurfaceIndex.set(0);
  }

  private updateSelectedIndices(): void {
    // Find current primary color index
    const primaryIndex = this.colorPalettes.primary.findIndex(
      color => color.value === this.primaryColor()
    );
    if (primaryIndex !== -1) {
      this.selectedPrimaryIndex.set(primaryIndex);
    }

    // Find current surface color index
    const surfaceIndex = this.colorPalettes.surface.findIndex(
      color => color.value === this.surfaceColor()
    );
    if (surfaceIndex !== -1) {
      this.selectedSurfaceIndex.set(surfaceIndex);
    }
  }

  getThemeModeIcon(mode: ThemeMode): string {
    switch (mode) {
      case 'light': return 'pi pi-sun';
      case 'dark': return 'pi pi-moon';
      case 'system': return 'pi pi-desktop';
      default: return 'pi pi-cog';
    }
  }

  getThemeModeLabel(mode: ThemeMode): string {
    switch (mode) {
      case 'light': return 'Light';
      case 'dark': return 'Dark';
      case 'system': return 'System';
      default: return 'Auto';
    }
  }
}
