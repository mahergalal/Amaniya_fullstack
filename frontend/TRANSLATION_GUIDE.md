# Translation System Guide

## Overview

The Amaniya Job Portal uses `@ngx-translate` for internationalization (i18n) with support for English (EN) and Arabic (AR). The system automatically handles:

- Language switching
- RTL/LTR text direction
- HTML attribute management
- localStorage persistence
- Dynamic translation loading

## Architecture

### Services

1. **TranslationService** (`core/services/translation.service.ts`)
   - Main service for translations
   - Wraps `@ngx-translate/core`
   - Provides BehaviorSubject for reactive language changes
   - Handles HTML attributes (dir, lang) automatically

2. **LanguageService** (`core/services/language.service.ts`)
   - Manages language state using signals
   - Handles URL routing with language prefixes
   - Applies RTL/LTR classes to DOM elements

### Configuration

Translation files are located in `/assets/i18n/`:
- `en.json` - English translations
- `ar.json` - Arabic translations

Default language is configured in `environment.ts`:
```typescript
export const environment = {
  ...
  defaultLanguage: 'en'
};
```

## Usage

### 1. In Components (TypeScript)

#### Inject the Service

```typescript
import { Component, inject } from '@angular/core';
import { TranslationService } from '@core/services';

@Component({
  selector: 'app-example',
  templateUrl: './example.component.html'
})
export class ExampleComponent {
  private translationService = inject(TranslationService);

  constructor() {
    // Subscribe to language changes
    this.translationService.currentLang.subscribe(lang => {
      console.log('Current language:', lang);
    });
  }

  // Get instant translation
  getTranslation(): string {
    return this.translationService.translate('common.home');
  }

  // Switch language
  switchLanguage(lang: 'en' | 'ar'): void {
    this.translationService.setLanguage(lang);
  }

  // Get current language
  getCurrentLanguage(): string {
    return this.translationService.getSelectedLanguage();
  }
}
```

#### Using Observable Translations

```typescript
import { Component, OnInit } from '@angular/core';
import { TranslationService } from '@core/services';
import { Observable } from 'rxjs';

@Component({
  selector: 'app-example',
  template: `
    <h1>{{ title$ | async }}</h1>
  `
})
export class ExampleComponent implements OnInit {
  title$!: Observable<string>;

  constructor(private translationService: TranslationService) {}

  ngOnInit(): void {
    // Get translation as observable
    this.title$ = this.translationService.get('common.home');
    
    // Or use stream for reactive updates
    this.title$ = this.translationService.stream('common.home');
  }
}
```

### 2. In Templates (HTML)

#### Using the Translate Pipe

```html
<!-- Simple translation -->
<h1>{{ 'common.home' | translate }}</h1>

<!-- With parameters -->
<p>{{ 'common.welcome' | translate: {name: userName} }}</p>

<!-- In attributes -->
<button [title]="'common.save' | translate">
  {{ 'common.save' | translate }}
</button>

<!-- In form placeholders -->
<input 
  type="text" 
  [placeholder]="'common.search' | translate"
>
```

#### Language Switcher Component

```html
<div class="language-switcher">
  <button (click)="switchToEnglish()">
    {{ 'language.english' | translate }}
  </button>
  <button (click)="switchToArabic()">
    {{ 'language.arabic' | translate }}
  </button>
</div>
```

```typescript
import { Component, inject } from '@angular/core';
import { TranslationService } from '@core/services';

@Component({
  selector: 'app-language-switcher',
  templateUrl: './language-switcher.component.html'
})
export class LanguageSwitcherComponent {
  private translationService = inject(TranslationService);

  switchToEnglish(): void {
    this.translationService.setLanguage('en');
  }

  switchToArabic(): void {
    this.translationService.setLanguage('ar');
  }
}
```

### 3. Loading Custom Translations

You can dynamically load additional translations:

```typescript
import { Component, OnInit } from '@angular/core';
import { TranslationService, Locale } from '@core/services';

@Component({
  selector: 'app-custom-module'
})
export class CustomModuleComponent implements OnInit {
  constructor(private translationService: TranslationService) {}

  ngOnInit(): void {
    // Load custom translations
    const customEN: Locale = {
      lang: 'en',
      data: {
        custom: {
          title: 'Custom Title',
          description: 'Custom Description'
        }
      }
    };

    const customAR: Locale = {
      lang: 'ar',
      data: {
        custom: {
          title: 'عنوان مخصص',
          description: 'وصف مخصص'
        }
      }
    };

    this.translationService.loadTranslations(customEN, customAR);
  }
}
```

## Translation File Structure

### English (`en.json`)

```json
{
  "common": {
    "home": "Home",
    "jobs": "Jobs",
    "about": "About",
    "login": "Login",
    "register": "Register"
  },
  "header": {
    "employer": "Employer",
    "workers": "Workers"
  },
  "auth": {
    "email": "Email Address",
    "password": "Password",
    "login_button": "Login"
  }
}
```

### Arabic (`ar.json`)

```json
{
  "common": {
    "home": "الرئيسية",
    "jobs": "الوظائف",
    "about": "من نحن",
    "login": "تسجيل الدخول",
    "register": "إنشاء حساب"
  },
  "header": {
    "employer": "صاحب العمل",
    "workers": "العمال"
  },
  "auth": {
    "email": "البريد الإلكتروني",
    "password": "كلمة المرور",
    "login_button": "تسجيل الدخول"
  }
}
```

## Adding New Translations

1. Open both `assets/i18n/en.json` and `assets/i18n/ar.json`
2. Add your new keys in the same structure to both files
3. Use the keys in your components/templates

Example:

```json
// en.json
{
  "myFeature": {
    "title": "My Feature Title",
    "description": "My Feature Description"
  }
}

// ar.json
{
  "myFeature": {
    "title": "عنوان ميزتي",
    "description": "وصف ميزتي"
  }
}
```

Then use in template:

```html
<h1>{{ 'myFeature.title' | translate }}</h1>
<p>{{ 'myFeature.description' | translate }}</p>
```

## RTL/LTR Handling

The translation service automatically handles text direction:

- **English (en)**: `dir="ltr"`, `lang="en"`
- **Arabic (ar)**: `dir="rtl"`, `lang="ar"`

These attributes are applied to:
- `<html>` element
- `<body>` element

CSS classes are also added:
- `.ltr` for English
- `.rtl` for Arabic

You can use these in your SCSS:

```scss
.my-component {
  padding-left: 20px;

  html.rtl & {
    padding-left: 0;
    padding-right: 20px;
  }
}
```

## Best Practices

1. **Always use translation keys**: Never hardcode text in templates
2. **Keep keys organized**: Use namespaces like `common`, `auth`, `jobs`, etc.
3. **Be consistent**: Use the same key structure in both language files
4. **Test RTL**: Always test Arabic version for layout issues
5. **Use parameters**: For dynamic content, use interpolation parameters
6. **Lazy loading**: Load module-specific translations when needed

## Troubleshooting

### Translation not showing

1. Check if key exists in both `en.json` and `ar.json`
2. Verify correct key path (e.g., `common.home` not `home`)
3. Check browser console for errors
4. Clear browser cache and reload

### RTL not working

1. Check if `TranslationService` is properly injected
2. Verify language is set correctly in localStorage
3. Check browser DevTools for `dir` and `lang` attributes on `<html>`

### Language not persisting

1. Check localStorage key `amaniya_language`
2. Verify `setLanguage()` is being called
3. Check for console errors

## API Reference

### TranslationService

#### Properties

- `currentLang: BehaviorSubject<string>` - Observable of current language

#### Methods

- `loadTranslations(...locales: Locale[]): void` - Load custom translations
- `setLanguage(lang: string): void` - Set application language
- `getSelectedLanguage(): string` - Get current language
- `translate(key: string, params?: any): string` - Get instant translation
- `get(key: string, params?: any): Observable<string>` - Get translation as observable
- `stream(key: string, params?: any): Observable<string>` - Get reactive translation stream
- `has(key: string): boolean` - Check if translation key exists
- `getCurrentLang(): string` - Get current language code

## Example: Complete Language Switcher

```typescript
// language-switcher.component.ts
import { Component, inject } from '@angular/core';
import { TranslationService } from '@core/services';
import { CommonModule } from '@angular/common';
import { TranslateModule } from '@ngx-translate/core';

@Component({
  selector: 'app-language-switcher',
  standalone: true,
  imports: [CommonModule, TranslateModule],
  template: `
    <div class="flex items-center gap-2">
      <button 
        (click)="setLanguage('en')"
        [class.active]="currentLang === 'en'"
        class="px-4 py-2 rounded hover:bg-gray-100">
        EN
      </button>
      <button 
        (click)="setLanguage('ar')"
        [class.active]="currentLang === 'ar'"
        class="px-4 py-2 rounded hover:bg-gray-100">
        ع
      </button>
    </div>
  `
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

  setLanguage(lang: 'en' | 'ar'): void {
    this.translationService.setLanguage(lang);
  }
}
```

## Conclusion

The translation system is fully configured and ready to use. Simply:

1. Add your translations to `en.json` and `ar.json`
2. Use the `translate` pipe in templates: `{{ 'key' | translate }}`
3. Inject `TranslationService` for programmatic access
4. The system handles everything else automatically!

