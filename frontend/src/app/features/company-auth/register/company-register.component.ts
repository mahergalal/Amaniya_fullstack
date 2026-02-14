import { Component, inject, computed, OnInit, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule } from '@angular/forms';
import { Router, RouterModule, ActivatedRoute } from '@angular/router';
import { CardModule } from 'primeng/card';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { PasswordModule } from 'primeng/password';
import { MessageModule } from 'primeng/message';
import { DividerModule } from 'primeng/divider';
import { CheckboxModule } from 'primeng/checkbox';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { AuthService } from '../../../core/services/auth.service';
import { UserRole } from '../../../core/models';
import { LanguageService, Language } from '../../../core/services/language.service';
import { TranslationService } from '../../../core/services/translation.service';
import { Subscription, of } from 'rxjs';
import { debounceTime, switchMap, map, catchError } from 'rxjs/operators';

@Component({
  selector: 'app-company-register',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    RouterModule,
    CardModule,
    InputTextModule,
    ButtonModule,
    PasswordModule,
    MessageModule,
    DividerModule,
    CheckboxModule,
    TranslateModule
  ],
  templateUrl: './company-register.component.html',
  styleUrl: './company-register.component.scss'
})
export class CompanyRegisterComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private authService = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private translateService = inject(TranslateService);
  private languageService = inject(LanguageService);
  private translationService = inject(TranslationService);

  registerForm: FormGroup;
  isLoading = this.authService.isLoading;
  errorMessage: string = '';
  private emailCheckSubscription: Subscription | null = null;
  
  // Language-aware routes
  loginRoute = computed(() => {
    return this.languageService.getRouteWithLanguage('/company/auth/login');
  });
  
  jobSeekerRegisterRoute = computed(() => {
    return this.languageService.getRouteWithLanguage('/auth/register/step-by-step');
  });

  constructor() {
    this.registerForm = this.fb.group({
      name: ['', [Validators.required, Validators.minLength(3)]],
      email: ['', [Validators.required, Validators.email]],
      company_name: ['', [Validators.required, Validators.minLength(2)]],
      company_size: ['', [Validators.required]],
      password: ['', [Validators.required, Validators.minLength(8)]],
      password_confirmation: ['', [Validators.required]],
      agreeToTerms: [false, [Validators.requiredTrue]]
    }, {
      validators: this.passwordMatchValidator
    });
  }

  ngOnInit(): void {
    this.syncLanguage();
    this.setupEmailAvailabilityCheck();

    this.route.paramMap.subscribe(params => {
      const langParam = params.get('lang');
      if (langParam && (langParam === 'en' || langParam === 'ar')) {
        this.syncLanguage(langParam as Language);
      }
    });
  }

  ngOnDestroy(): void {
    this.emailCheckSubscription?.unsubscribe();
  }

  private setupEmailAvailabilityCheck(): void {
    const emailControl = this.registerForm.get('email');
    if (!emailControl) return;
    this.emailCheckSubscription = emailControl.valueChanges.pipe(
      debounceTime(400),
      switchMap((email: string) => {
        if (!email || !String(email).includes('@')) return of(null);
        return this.authService.checkEmailAvailable(String(email).trim()).pipe(
          map(res => (res.available ? null : { emailTaken: true })),
          catchError(() => of(null))
        );
      })
    ).subscribe(err => {
      if (!emailControl) return;
      if (err) {
        emailControl.setErrors({ ...(emailControl.errors || {}), ...err });
      } else {
        const current = { ...(emailControl.errors || {}) };
        delete current['emailTaken'];
        emailControl.setErrors(Object.keys(current).length ? current : null);
      }
    });
  }

  private syncLanguage(lang?: Language): void {
    const langToUse = lang || this.languageService.currentLanguage();
    this.languageService.setLanguage(langToUse, false);
    this.translationService.setLanguage(langToUse);
    this.translateService.use(langToUse);
  }

  passwordMatchValidator(group: FormGroup): any {
    const password = group.get('password')?.value;
    const confirmPassword = group.get('password_confirmation')?.value;
    return password === confirmPassword ? null : { passwordMismatch: true };
  }

  onSubmit(): void {
    if (this.registerForm.invalid) {
      Object.keys(this.registerForm.controls).forEach(key => {
        this.registerForm.get(key)?.markAsTouched();
      });
      return;
    }

    this.errorMessage = '';
    const formValue = this.registerForm.value;
    delete formValue.agreeToTerms; // Remove from API request
    
    // Set role to COMPANY_ADMIN for this registration
    formValue.role = UserRole.COMPANY_ADMIN;

    this.authService.register(formValue).subscribe({
      next: (response) => {
        // Navigation is handled by authService
      },
      error: (error) => {
        if (error.status === 422 && error.error?.errors?.email) {
          const emailControl = this.registerForm.get('email');
          if (emailControl) {
            emailControl.setErrors({ ...(emailControl.errors || {}), emailTaken: true });
            emailControl.markAsTouched();
          }
        }

        const httpError = error.error;
        const responseBody = httpError?.error;
        const validationErrors = error.error?.errors;

        if (validationErrors?.email?.length) {
          this.errorMessage = validationErrors.email[0];
        } else if (responseBody?.message) {
          this.errorMessage = responseBody.message;
        } else {
          this.errorMessage = error.message || this.translateService.instant('company_auth.register.registration_failed') || 'Registration failed. Please try again.';
        }
      }
    });
  }

  isFieldInvalid(fieldName: string): boolean {
    const field = this.registerForm.get(fieldName);
    return !!(field && field.invalid && (field.dirty || field.touched));
  }

  getFieldError(fieldName: string): string {
    const field = this.registerForm.get(fieldName);
    if (field?.hasError('required')) {
      if (fieldName === 'name') {
        return this.translateService.instant('company_auth.register.name_required') || 'Full Name is required';
      }
      if (fieldName === 'email') {
        return this.translateService.instant('company_auth.register.email_required') || 'Company email is required';
      }
      if (fieldName === 'company_name') {
        return this.translateService.instant('company_auth.register.company_name_required') || 'Company Name is required';
      }
      if (fieldName === 'company_size') {
        return this.translateService.instant('company_auth.register.company_size_required') || 'Company Size is required';
      }
      if (fieldName === 'password') {
        return this.translateService.instant('company_auth.register.password_required') || 'Password is required';
      }
      if (fieldName === 'password_confirmation') {
        return this.translateService.instant('company_auth.register.password_required') || 'Password confirmation is required';
      }
      return this.translateService.instant('company_auth.register.required') || 'This field is required';
    }
    if (field?.hasError('email')) {
      return this.translateService.instant('company_auth.register.email_invalid') || 'Please enter a valid email address';
    }
    if (field?.hasError('emailTaken')) {
      return this.translateService.instant('company_auth.register.email_already_registered') || 'This email is already registered. Please sign in or use a different email.';
    }
    if (field?.hasError('minlength')) {
      const requiredLength = field.errors?.['minlength'].requiredLength;
      if (fieldName === 'name') {
        return this.translateService.instant('company_auth.register.name_min_length') || `Name must be at least ${requiredLength} characters`;
      }
      if (fieldName === 'password') {
        return this.translateService.instant('company_auth.register.password_min_length') || `Password must be at least ${requiredLength} characters`;
      }
      return this.translateService.instant('company_auth.register.password_min_length') || `Must be at least ${requiredLength} characters`;
    }
    if (fieldName === 'password_confirmation' && this.registerForm.hasError('passwordMismatch')) {
      return this.translateService.instant('company_auth.register.password_mismatch') || 'Passwords do not match';
    }
    return '';
  }

  private capitalize(str: string): string {
    return str.replace('_', ' ').split(' ').map(word => 
      word.charAt(0).toUpperCase() + word.slice(1)
    ).join(' ');
  }

  /**
   * Handle Google Sign Up for Company
   */
  onGoogleSignUp(): void {
    this.authService.registerWithGoogle('company_admin');
  }
}
