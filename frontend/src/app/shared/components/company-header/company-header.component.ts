import { Component, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { ButtonModule } from 'primeng/button';
import { AuthService } from '../../../core/services/auth.service';

@Component({
  selector: 'app-company-header',
  standalone: true,
  imports: [CommonModule, RouterModule, ButtonModule],
  templateUrl: './company-header.component.html',
  styleUrl: './company-header.component.scss',
})
export class CompanyHeaderComponent {
  private authService = inject(AuthService);
  private router = inject(Router);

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
