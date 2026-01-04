import { Component, inject, computed, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule } from '@angular/forms';
import { Router, RouterModule, ActivatedRoute } from '@angular/router';
import { CardModule } from 'primeng/card';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { PasswordModule } from 'primeng/password';
import { CheckboxModule } from 'primeng/checkbox';
import { MessageModule } from 'primeng/message';
import { DividerModule } from 'primeng/divider';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { AuthService } from '../../../core/services/auth.service';
import { UserRole } from '../../../core/models';
import { LanguageService, Language } from '../../../core/services/language.service';
import { TranslationService } from '../../../core/services/translation.service';

@Component({
  selector: 'app-company-login',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    RouterModule,
    CardModule,
    InputTextModule,
    ButtonModule,
    PasswordModule,
    CheckboxModule,
    MessageModule,
    DividerModule,
    TranslateModule
  ],
  templateUrl: './company-login.component.html',
  styleUrl: './company-login.component.scss'
})
export class CompanyLoginComponent implements OnInit {
  private fb = inject(FormBuilder);
  private authService = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private translateService = inject(TranslateService);
  private languageService = inject(LanguageService);
  private translationService = inject(TranslationService);

  loginForm: FormGroup;
  isLoading = this.authService.isLoading;
  errorMessage: string = '';
  
  // Language-aware routes
  forgotPasswordRoute = computed(() => {
    return this.languageService.getRouteWithLanguage('/company/auth/forgot-password');
  });
  
  registerRoute = computed(() => {
    return this.languageService.getRouteWithLanguage('/company/auth/register');
  });
  
  jobSeekerLoginRoute = computed(() => {
    return this.languageService.getRouteWithLanguage('/auth/login');
  });

  constructor() {
    this.loginForm = this.fb.group({
      email: ['', [Validators.required, Validators.email]],
      password: ['', [Validators.required, Validators.minLength(6)]],
      rememberMe: [false]
    });
  }

  ngOnInit(): void {
    this.syncLanguage();
    
    // Subscribe to route changes to update language if needed
    this.route.paramMap.subscribe(params => {
      const langParam = params.get('lang');
      if (langParam && (langParam === 'en' || langParam === 'ar')) {
        this.syncLanguage(langParam as Language);
      }
    });
  }

  private syncLanguage(lang?: Language): void {
    const langToUse = lang || this.languageService.currentLanguage();
    this.languageService.setLanguage(langToUse, false);
    this.translationService.setLanguage(langToUse);
    this.translateService.use(langToUse);
  }

  onSubmit(): void {
    if (this.loginForm.invalid) {
      Object.keys(this.loginForm.controls).forEach(key => {
        this.loginForm.get(key)?.markAsTouched();
      });
      return;
    }

    this.errorMessage = '';
    const loginData = this.loginForm.value;

    this.authService.login(loginData).subscribe({
      next: (response) => {
        // Check if user is company admin
        if (response.data.user?.role === UserRole.COMPANY_ADMIN) {
          this.router.navigate(['/company/dashboard']);
        } else {
          this.errorMessage = this.translateService.instant('company_auth.login.invalid_credentials') || 'This account is not authorized for company access.';
        }
      },
      error: (error) => {
        const httpError = error.error;
        const responseBody = httpError?.error;
        
        if (responseBody && responseBody.message) {
          this.errorMessage = responseBody.message;
        } else if (httpError && httpError.status === 401) {
          this.errorMessage = this.translateService.instant('company_auth.login.invalid_credentials') || 'Invalid credentials';
        } else {
          this.errorMessage = error.message || this.translateService.instant('company_auth.login.invalid_credentials') || 'Login failed. Please check your credentials.';
        }
      }
    });
  }

  isFieldInvalid(fieldName: string): boolean {
    const field = this.loginForm.get(fieldName);
    return !!(field && field.invalid && (field.dirty || field.touched));
  }

  getFieldError(fieldName: string): string {
    const field = this.loginForm.get(fieldName);
    if (field?.hasError('required')) {
      if (fieldName === 'email') {
        return this.translateService.instant('company_auth.login.email_required') || 'Company email is required';
      }
      return this.translateService.instant('company_auth.login.password_required') || 'Password is required';
    }
    if (field?.hasError('email')) {
      return this.translateService.instant('company_auth.login.email_invalid') || 'Please enter a valid email address';
    }
    if (field?.hasError('minlength')) {
      const requiredLength = field.errors?.['minlength'].requiredLength;
      return this.translateService.instant('company_auth.login.password_min_length', { length: requiredLength }) || `Password must be at least ${requiredLength} characters`;
    }
    return '';
  }

  private capitalize(str: string): string {
    return str.charAt(0).toUpperCase() + str.slice(1);
  }
}
