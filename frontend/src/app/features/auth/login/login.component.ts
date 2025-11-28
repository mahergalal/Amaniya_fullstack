import { Component, inject } from '@angular/core';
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
import { AuthService } from '../../../core/services/auth.service';

@Component({
  selector: 'app-login',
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
    DividerModule
  ],
  templateUrl: './login.component.html',
  styleUrl: './login.component.scss'
})
export class LoginComponent {
  private fb = inject(FormBuilder);
  private authService = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);

  loginForm: FormGroup;
  isLoading = this.authService.isLoading;
  errorMessage: string = '';

  constructor() {
    this.loginForm = this.fb.group({
      identifier: ['', [Validators.required, this.emailOrPhoneValidator]],
      password: ['', [Validators.required, Validators.minLength(6)]],
      rememberMe: [false]
    });

    // Check for query parameters (OAuth errors, inactivity logout, etc.)
    this.route.queryParams.subscribe(params => {
      if (params['error']) {
        this.errorMessage = decodeURIComponent(params['error']);
        // Clear the error query parameter from URL to clean up the address bar
        this.router.navigate([], {
          relativeTo: this.route,
          queryParams: { error: null },
          queryParamsHandling: 'merge',
          replaceUrl: true
        });
      } else if (params['reason'] === 'inactivity') {
        this.errorMessage = 'Your session has expired due to inactivity. Please log in again.';
        // Clear the reason query parameter
        this.router.navigate([], {
          relativeTo: this.route,
          queryParams: { reason: null },
          queryParamsHandling: 'merge',
          replaceUrl: true
        });
      }
    });
  }

  /**
   * Custom validator for email or phone number
   */
  emailOrPhoneValidator(control: any) {
    if (!control.value) {
      return null; // Let the 'required' validator handle empty values
    }

    const value = control.value.trim();
    
    // Check if it's a valid email
    const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    const isEmail = emailPattern.test(value);
    
    // Check if it's a valid phone number (numbers, spaces, dashes, parentheses, plus sign)
    const phonePattern = /^[\+]?[\d\s\-\(\)\.]+$/;
    const isPhone = phonePattern.test(value) && value.replace(/[\s\-\(\)\.]/g, '').length >= 7;
    
    if (!isEmail && !isPhone) {
      return { invalidIdentifier: true };
    }
    
    return null;
  }

  onSubmit(): void {
    if (this.loginForm.invalid) {
      Object.keys(this.loginForm.controls).forEach(key => {
        this.loginForm.get(key)?.markAsTouched();
      });
      return;
    }

    this.errorMessage = '';
    const { identifier, password } = this.loginForm.value;

    this.authService.login({ identifier, password }).subscribe({
      next: (response) => {
        // Navigation is handled by authService
        console.log('Login successful:', response);
      },
      error: (error) => {
        console.error('Login error:', error);
        
        // Handle different types of errors
        if (error.error && error.error.message) {
          this.errorMessage = error.error.message;
        } else if (error.error && error.error.errors) {
          // Handle validation errors
          const errors = error.error.errors;
          if (errors.identifier) {
            this.errorMessage = errors.identifier[0];
          } else if (errors.email) {
            // Support legacy email field errors for backwards compatibility
            this.errorMessage = errors.email[0];
          } else if (errors.password) {
            this.errorMessage = errors.password[0];
          } else {
            this.errorMessage = 'Invalid credentials. Please check your email/phone and password.';
          }
        } else if (error.status === 422) {
          this.errorMessage = 'Invalid credentials. Please check your email/phone and password.';
        } else if (error.status === 0) {
          this.errorMessage = 'Unable to connect to server. Please check your internet connection.';
        } else {
          this.errorMessage = error.message || 'Login failed. Please try again.';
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
      if (fieldName === 'identifier') {
        return 'Email or phone number is required';
      }
      return `${this.capitalize(fieldName)} is required`;
    }
    if (field?.hasError('invalidIdentifier')) {
      return 'Please enter a valid email address or phone number';
    }
    if (field?.hasError('email')) {
      return 'Please enter a valid email address';
    }
    if (field?.hasError('minlength')) {
      return `${this.capitalize(fieldName)} must be at least ${field.errors?.['minlength'].requiredLength} characters`;
    }
    return '';
  }

  private capitalize(str: string): string {
    return str.charAt(0).toUpperCase() + str.slice(1);
  }

  /**
   * Handle Google Sign In
   */
  onGoogleSignIn(): void {
    this.authService.loginWithGoogle('worker');
  }
}

