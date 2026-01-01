# Translation Usage Examples

## Quick Reference

The translation system provides two main services:

1. **TranslationService** - For translations with BehaviorSubject, loadTranslations, and HTML attribute management
2. **LanguageService** - For language state with signals and URL routing with language prefixes

Both services work together seamlessly.

---

## Example 1: Basic Component with Translation

```typescript
import { Component, inject, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TranslateModule } from '@ngx-translate/core';
import { TranslationService } from '@core/services/translation.service';

@Component({
  selector: 'app-welcome',
  standalone: true,
  imports: [CommonModule, TranslateModule],
  template: `
    <div class="welcome-container">
      <h1>{{ 'common.home' | translate }}</h1>
      <p>{{ welcomeMessage }}</p>
      <p>Current Language: {{ currentLanguage }}</p>
    </div>
  `
})
export class WelcomeComponent implements OnInit {
  private translationService = inject(TranslationService);
  
  welcomeMessage = '';
  currentLanguage = '';

  ngOnInit(): void {
    // Get instant translation
    this.welcomeMessage = this.translationService.translate('common.welcome');
    
    // Subscribe to language changes
    this.translationService.currentLang.subscribe(lang => {
      this.currentLanguage = lang;
      console.log('Language changed to:', lang);
    });
  }
}
```

---

## Example 2: Language Switcher Component

```typescript
import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TranslateModule } from '@ngx-translate/core';
import { TranslationService } from '@core/services/translation.service';
import { ButtonModule } from 'primeng/button';

@Component({
  selector: 'app-language-switcher',
  standalone: true,
  imports: [CommonModule, TranslateModule, ButtonModule],
  template: `
    <div class="language-switcher flex gap-2">
      <p-button 
        label="EN"
        [outlined]="currentLang !== 'en'"
        [severity]="currentLang === 'en' ? 'primary' : 'secondary'"
        (click)="switchLanguage('en')"
        size="small">
      </p-button>
      
      <p-button 
        label="ع"
        [outlined]="currentLang !== 'ar'"
        [severity]="currentLang === 'ar' ? 'primary' : 'secondary'"
        (click)="switchLanguage('ar')"
        size="small">
      </p-button>
    </div>
  `,
  styles: [`
    .language-switcher {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
  `]
})
export class LanguageSwitcherComponent {
  private translationService = inject(TranslationService);
  currentLang = 'en';

  constructor() {
    // Subscribe to language changes
    this.translationService.currentLang.subscribe(lang => {
      this.currentLang = lang;
    });
  }

  switchLanguage(lang: 'en' | 'ar'): void {
    this.translationService.setLanguage(lang);
  }
}
```

---

## Example 3: Form with Translated Labels and Validation Messages

```typescript
import { Component, inject, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { TranslateModule } from '@ngx-translate/core';
import { TranslationService } from '@core/services/translation.service';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';

@Component({
  selector: 'app-contact-form',
  standalone: true,
  imports: [
    CommonModule, 
    ReactiveFormsModule, 
    TranslateModule, 
    InputTextModule, 
    ButtonModule
  ],
  template: `
    <form [formGroup]="contactForm" (ngSubmit)="onSubmit()">
      <div class="form-field">
        <label [for]="'name'">
          {{ 'contact.full_name' | translate }}
        </label>
        <input 
          pInputText
          id="name"
          formControlName="name"
          [placeholder]="'contact.full_name' | translate"
        />
        <small class="error" *ngIf="contactForm.get('name')?.invalid && contactForm.get('name')?.touched">
          {{ getErrorMessage('name') }}
        </small>
      </div>

      <div class="form-field">
        <label [for]="'email'">
          {{ 'contact.email' | translate }}
        </label>
        <input 
          pInputText
          id="email"
          type="email"
          formControlName="email"
          [placeholder]="'contact.email' | translate"
        />
        <small class="error" *ngIf="contactForm.get('email')?.invalid && contactForm.get('email')?.touched">
          {{ getErrorMessage('email') }}
        </small>
      </div>

      <div class="form-field">
        <label [for]="'message'">
          {{ 'contact.message' | translate }}
        </label>
        <textarea 
          pInputText
          id="message"
          formControlName="message"
          rows="5"
          [placeholder]="'contact.message' | translate">
        </textarea>
        <small class="error" *ngIf="contactForm.get('message')?.invalid && contactForm.get('message')?.touched">
          {{ getErrorMessage('message') }}
        </small>
      </div>

      <p-button 
        type="submit"
        [label]="'contact.send_message' | translate"
        [disabled]="contactForm.invalid"
        [loading]="isSubmitting">
      </p-button>
    </form>
  `,
  styles: [`
    .form-field {
      margin-bottom: 1rem;
    }

    label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 500;
    }

    .error {
      color: var(--red-500);
      display: block;
      margin-top: 0.25rem;
    }
  `]
})
export class ContactFormComponent implements OnInit {
  private fb = inject(FormBuilder);
  private translationService = inject(TranslationService);
  
  contactForm!: FormGroup;
  isSubmitting = false;

  ngOnInit(): void {
    this.contactForm = this.fb.group({
      name: ['', [Validators.required, Validators.minLength(3)]],
      email: ['', [Validators.required, Validators.email]],
      message: ['', [Validators.required, Validators.minLength(10)]]
    });
  }

  getErrorMessage(fieldName: string): string {
    const control = this.contactForm.get(fieldName);
    
    if (control?.hasError('required')) {
      return this.translationService.translate('validation.required');
    }
    
    if (control?.hasError('minlength')) {
      const minLength = control.errors?.['minlength'].requiredLength;
      return this.translationService.translate('validation.minlength', { length: minLength });
    }
    
    if (control?.hasError('email')) {
      return this.translationService.translate('validation.email');
    }
    
    return '';
  }

  onSubmit(): void {
    if (this.contactForm.valid) {
      this.isSubmitting = true;
      // Submit form logic here
      console.log('Form submitted:', this.contactForm.value);
    }
  }
}
```

---

## Example 4: Loading Custom Module Translations

```typescript
import { Component, inject, OnInit } from '@angular/core';
import { TranslationService, Locale } from '@core/services/translation.service';

@Component({
  selector: 'app-admin-module',
  template: `
    <div>
      <h1>{{ 'admin.dashboard' | translate }}</h1>
      <p>{{ 'admin.welcome_message' | translate }}</p>
    </div>
  `
})
export class AdminModuleComponent implements OnInit {
  private translationService = inject(TranslationService);

  ngOnInit(): void {
    // Load custom translations for admin module
    this.loadAdminTranslations();
  }

  private loadAdminTranslations(): void {
    const adminEN: Locale = {
      lang: 'en',
      data: {
        admin: {
          dashboard: 'Admin Dashboard',
          welcome_message: 'Welcome to the admin panel',
          users: 'Users',
          settings: 'System Settings',
          reports: 'Reports'
        }
      }
    };

    const adminAR: Locale = {
      lang: 'ar',
      data: {
        admin: {
          dashboard: 'لوحة تحكم المسؤول',
          welcome_message: 'مرحبا بك في لوحة الإدارة',
          users: 'المستخدمون',
          settings: 'إعدادات النظام',
          reports: 'التقارير'
        }
      }
    };

    // Load translations
    this.translationService.loadTranslations(adminEN, adminAR);
  }
}
```

---

## Example 5: Reactive Component with Language Stream

```typescript
import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TranslateModule } from '@ngx-translate/core';
import { TranslationService } from '@core/services/translation.service';
import { Observable } from 'rxjs';

@Component({
  selector: 'app-dynamic-content',
  standalone: true,
  imports: [CommonModule, TranslateModule],
  template: `
    <div class="content">
      <!-- Using Observable with async pipe for reactive translations -->
      <h1>{{ title$ | async }}</h1>
      <p>{{ description$ | async }}</p>
      
      <!-- Show current language -->
      <div class="language-badge">
        Current: {{ currentLang$ | async }}
      </div>
    </div>
  `
})
export class DynamicContentComponent {
  private translationService = inject(TranslationService);
  
  // Observable streams that update when language changes
  title$: Observable<string>;
  description$: Observable<string>;
  currentLang$: Observable<string>;

  constructor() {
    // Use stream() for reactive translations
    this.title$ = this.translationService.stream('common.home');
    this.description$ = this.translationService.stream('common.welcome');
    
    // Subscribe to language changes
    this.currentLang$ = this.translationService.currentLang.asObservable();
  }
}
```

---

## Example 6: Service with Translation Support

```typescript
import { Injectable, inject } from '@angular/core';
import { TranslationService } from '@core/services/translation.service';
import { MessageService } from 'primeng/api';

@Injectable({
  providedIn: 'root'
})
export class NotificationService {
  private translationService = inject(TranslationService);
  private messageService = inject(MessageService);

  showSuccess(messageKey: string, params?: any): void {
    const message = this.translationService.translate(messageKey, params);
    const title = this.translationService.translate('common.success');
    
    this.messageService.add({
      severity: 'success',
      summary: title,
      detail: message
    });
  }

  showError(messageKey: string, params?: any): void {
    const message = this.translationService.translate(messageKey, params);
    const title = this.translationService.translate('common.error');
    
    this.messageService.add({
      severity: 'error',
      summary: title,
      detail: message
    });
  }

  showWarning(messageKey: string, params?: any): void {
    const message = this.translationService.translate(messageKey, params);
    const title = this.translationService.translate('common.warning');
    
    this.messageService.add({
      severity: 'warn',
      summary: title,
      detail: message
    });
  }
}

// Usage in components:
// this.notificationService.showSuccess('auth.login_success');
// this.notificationService.showError('auth.login_failed');
```

---

## Example 7: Guard with Translation

```typescript
import { Injectable, inject } from '@angular/core';
import { CanActivate, Router } from '@angular/router';
import { TranslationService } from '@core/services/translation.service';
import { MessageService } from 'primeng/api';
import { AuthService } from '@core/services/auth.service';

@Injectable({
  providedIn: 'root'
})
export class AuthGuard implements CanActivate {
  private authService = inject(AuthService);
  private router = inject(Router);
  private translationService = inject(TranslationService);
  private messageService = inject(MessageService);

  canActivate(): boolean {
    if (this.authService.isAuthenticated()) {
      return true;
    }

    // Show translated error message
    const errorMessage = this.translationService.translate('auth.login_required');
    const errorTitle = this.translationService.translate('common.error');
    
    this.messageService.add({
      severity: 'error',
      summary: errorTitle,
      detail: errorMessage
    });

    // Get current language for redirect
    const currentLang = this.translationService.getSelectedLanguage();
    this.router.navigate([`/${currentLang}/auth/login`]);
    
    return false;
  }
}
```

---

## Example 8: Pipe with Translation Parameters

```typescript
import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TranslateModule } from '@ngx-translate/core';

@Component({
  selector: 'app-user-profile',
  standalone: true,
  imports: [CommonModule, TranslateModule],
  template: `
    <div class="profile">
      <h1>{{ userName }}</h1>
      
      <!-- Translation with parameters -->
      <p>{{ 'profile.welcome_back' | translate: {name: userName} }}</p>
      
      <!-- Pluralization example -->
      <p>{{ 'profile.job_applications' | translate: {count: applicationCount} }}</p>
      
      <!-- Date with translation -->
      <p>
        {{ 'profile.member_since' | translate }}
        {{ memberSince | date: 'medium' }}
      </p>
    </div>
  `
})
export class UserProfileComponent {
  userName = 'Ahmed';
  applicationCount = 5;
  memberSince = new Date('2024-01-15');
}
```

And in your translation files:

```json
// en.json
{
  "profile": {
    "welcome_back": "Welcome back, {{name}}!",
    "job_applications": "You have {{count}} active applications",
    "member_since": "Member since"
  }
}

// ar.json
{
  "profile": {
    "welcome_back": "مرحبا بعودتك، {{name}}!",
    "job_applications": "لديك {{count}} طلبات نشطة",
    "member_since": "عضو منذ"
  }
}
```

---

## Example 9: RTL-Aware Component with Styling

```typescript
import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TranslateModule } from '@ngx-translate/core';
import { TranslationService } from '@core/services/translation.service';

@Component({
  selector: 'app-job-card',
  standalone: true,
  imports: [CommonModule, TranslateModule],
  template: `
    <div class="job-card" [class.rtl]="isRTL()">
      <div class="job-header">
        <h3>{{ jobTitle }}</h3>
        <span class="salary">{{ salary }}</span>
      </div>
      
      <div class="job-details">
        <p>{{ 'jobs.location' | translate }}: {{ location }}</p>
        <p>{{ 'jobs.posted' | translate }}: {{ postedDate | date }}</p>
      </div>
      
      <button class="apply-btn">
        {{ 'jobs.apply_now' | translate }}
      </button>
    </div>
  `,
  styles: [`
    .job-card {
      padding: 1.5rem;
      border: 1px solid #ddd;
      border-radius: 8px;
    }

    .job-header {
      display: flex;
      justify-content: space-between;
      margin-bottom: 1rem;
    }

    /* RTL-specific styles */
    .job-card.rtl {
      direction: rtl;
      text-align: right;
    }

    .job-card.rtl .job-header {
      flex-direction: row-reverse;
    }

    .apply-btn {
      margin-top: 1rem;
      padding: 0.5rem 1rem;
      background: var(--primary-color);
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }
  `]
})
export class JobCardComponent {
  private translationService = inject(TranslationService);
  
  jobTitle = 'Software Engineer';
  salary = '$50,000';
  location = 'Dubai';
  postedDate = new Date();

  isRTL(): boolean {
    return this.translationService.getSelectedLanguage() === 'ar';
  }
}
```

---

## Best Practices Summary

1. **Use the translate pipe in templates** for most cases: `{{ 'key' | translate }}`
2. **Use TranslationService.translate()** for instant translations in TypeScript
3. **Use TranslationService.stream()** for reactive translations that update on language change
4. **Subscribe to currentLang** BehaviorSubject to react to language changes
5. **Check for RTL** when needed: `translationService.getSelectedLanguage() === 'ar'`
6. **Load custom translations** in module initialization with `loadTranslations()`
7. **Always provide translations in both languages** (en.json and ar.json)
8. **Use translation parameters** for dynamic content: `{{ 'key' | translate: {param: value} }}`

---

## Testing Translation

```typescript
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { TranslationService } from '@core/services/translation.service';
import { YourComponent } from './your.component';

describe('YourComponent', () => {
  let component: YourComponent;
  let fixture: ComponentFixture<YourComponent>;
  let translationService: TranslationService;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [
        YourComponent,
        TranslateModule.forRoot()
      ],
      providers: [
        TranslationService,
        TranslateService
      ]
    }).compileComponents();

    fixture = TestBed.createComponent(YourComponent);
    component = fixture.componentInstance;
    translationService = TestBed.inject(TranslationService);
  });

  it('should translate text correctly', () => {
    const translated = translationService.translate('common.home');
    expect(translated).toBeTruthy();
  });

  it('should switch language', () => {
    translationService.setLanguage('ar');
    expect(translationService.getSelectedLanguage()).toBe('ar');
  });
});
```

---

Your translation system is now fully configured and ready to use! 🎉

