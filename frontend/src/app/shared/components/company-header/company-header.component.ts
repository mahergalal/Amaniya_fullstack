import { Component, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { ButtonModule } from 'primeng/button';
import { TranslateModule } from '@ngx-translate/core';
import { AuthService } from '../../../core/services/auth.service';
import { LanguageService } from '../../../core/services/language.service';
import { TranslationService } from '../../../core/services/translation.service';
import { ThemeToggleComponent } from '../theme-toggle/theme-toggle.component';

@Component({
  selector: 'app-company-header',
  standalone: true,
  imports: [
    CommonModule, 
    RouterModule, 
    ButtonModule, 
    TranslateModule,
    ThemeToggleComponent
  ],
  templateUrl: './company-header.component.html',
  styleUrl: './company-header.component.scss',
})
export class CompanyHeaderComponent {
  private authService = inject(AuthService);
  private router = inject(Router);
  languageService = inject(LanguageService);
  translationService = inject(TranslationService);

  // Mobile menu state
  mobileMenuOpen = signal(false);

  isAuthenticated(): boolean {
    return this.authService.isAuthenticated();
  }

  toggleMobileMenu(): void {
    this.mobileMenuOpen.update((value) => !value);
  }

  closeMobileMenu(): void {
    this.mobileMenuOpen.set(false);
  }

  // Get current language label for display
  getLanguageLabel(): string {
    return this.languageService.getLanguageLabel();
  }
  
  // Toggle language
  toggleLanguage(): void {
    const newLang = this.languageService.currentLanguage() === 'en' ? 'ar' : 'en';
    // Update translation service first
    this.translationService.setLanguage(newLang);
    // Then update language service and route
    this.languageService.toggleLanguage();
  }

  logout(): void {
    this.authService.logout().subscribe({
      next: () => {
        this.router.navigate(['/company/auth/login']);
        this.closeMobileMenu();
      },
      error: () => {
        this.router.navigate(['/company/auth/login']);
        this.closeMobileMenu();
      },
    });
  }
}
