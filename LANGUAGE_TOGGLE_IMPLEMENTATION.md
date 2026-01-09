# Language Toggle System Implementation

## Overview
This document describes the implementation of a professional language toggle system for the Amaniya Hiring System, supporting English (EN) and Arabic (AR) with automatic RTL/LTR direction switching.

## Frontend Implementation (Angular 20)

### 1. Packages Installed
- `@ngx-translate/core`: Core translation service
- `@ngx-translate/http-loader`: HTTP loader for loading translation JSON files

### 2. Core Services

#### LanguageService (`frontend/src/app/core/services/language.service.ts`)
- Manages current language state using Angular signals
- Handles language persistence in localStorage
- Applies language-specific settings (direction, HTML lang attribute)
- Provides language toggle functionality
- Integrates with TranslateService for translation loading

#### Language Interceptor (`frontend/src/app/core/interceptors/language.interceptor.ts`)
- Adds `Accept-Language` header to all HTTP requests
- Ensures backend receives the selected language preference

### 3. Translation Files
Located in `frontend/src/assets/i18n/`:
- `en.json`: English translations
- `ar.json`: Arabic translations

Both files include translations for:
- Common UI elements (buttons, labels, etc.)
- Header navigation items
- Contact form and messages
- Authentication messages
- Language labels

### 4. Configuration

#### app.config.ts
- Configured `TranslateService` and `TranslateHttpLoader`
- Added `APP_INITIALIZER` to load translations on app startup
- Registered language interceptor in HTTP interceptors chain

#### Header Component
- Added globe icon button (🌍) for language toggle
- Displays current language label (EN / AR)
- All menu items use translations via `TranslateService.instant()`
- Menu items recompute when language changes using computed signals

### 5. Features
- **Language Toggle**: Click globe icon to switch between EN and AR
- **Direction Switching**: Automatically applies RTL for Arabic, LTR for English
- **Persistence**: Selected language saved in localStorage
- **Reactive Updates**: All UI elements update immediately when language changes
- **Header Integration**: Language toggle button positioned next to theme toggle

## Backend Implementation (Laravel 12)

### 1. Localization Middleware
**File**: `app/Http/Middleware/LocalizationMiddleware.php`

- Detects language from `Accept-Language` HTTP header
- Validates supported locales (en, ar)
- Sets application locale using `App::setLocale()`
- Applied to all API routes via middleware group

### 2. Configuration
**File**: `bootstrap/app.php`

- Registered `LocalizationMiddleware` in API middleware group
- Middleware runs before other middleware to set locale early

### 3. Translation Files
Located in `resources/lang/`:
- `en/validation.php`: English validation messages
- `ar/validation.php`: Arabic validation messages
- `en/messages.php`: English general messages
- `ar/messages.php`: Arabic general messages

### 4. Usage in Controllers
Laravel controllers can use translations:

```php
// In controller
return response()->json([
    'message' => __('messages.success'),
    'data' => $data
]);
```

The message will automatically be in the correct language based on the `Accept-Language` header.

## Integration Flow

1. **User clicks language toggle** → `LanguageService.toggleLanguage()` called
2. **Language changed** → `TranslateService.use()` loads new translations
3. **Document direction updated** → HTML `dir` attribute and CSS classes updated
4. **Language persisted** → Saved to localStorage
5. **Next API request** → `Accept-Language` header included automatically
6. **Backend processes** → `LocalizationMiddleware` sets Laravel locale
7. **API response** → Uses translated messages based on locale

## Example API Request/Response

### Request:
```http
GET /api/v1/jobs
Accept-Language: ar
Authorization: Bearer {token}
```

### Response (when locale is 'ar'):
```json
{
  "success": true,
  "message": "تمت العملية بنجاح",
  "data": [...]
}
```

## Styling Notes

### RTL Support
- HTML `dir` attribute automatically set to `rtl` for Arabic
- CSS classes `.rtl` and `.ltr` added to `<html>` and `<body>`
- Language toggle button keeps LTR direction even in RTL mode

### Language Toggle Button
- Positioned in header actions section
- Globe icon (pi-globe) with language label (EN/AR)
- Styled consistently with other header buttons
- Hover effects and transitions applied

## Testing

1. **Language Toggle**: Click globe icon, verify language changes
2. **Direction**: Verify text direction changes (RTL for AR, LTR for EN)
3. **Persistence**: Refresh page, verify language persists
4. **API Integration**: Check Network tab, verify `Accept-Language` header
5. **Backend Response**: Verify API responses use correct language

## Future Enhancements

- Add more languages (easily extendable)
- Language-specific date/number formatting
- Language-specific currency formatting
- Browser language detection on first visit
- Language-specific content (e.g., job descriptions)

## Files Modified/Created

### Frontend
- `frontend/src/app/core/services/language.service.ts` (new)
- `frontend/src/app/core/interceptors/language.interceptor.ts` (new)
- `frontend/src/app/app.config.ts` (modified)
- `frontend/src/app/app.ts` (modified)
- `frontend/src/app/shared/components/header/header.component.ts` (modified)
- `frontend/src/app/shared/components/header/header.component.html` (modified)
- `frontend/src/app/shared/components/header/header.component.scss` (modified)
- `frontend/src/app/features/contact/contact.component.ts` (modified)
- `frontend/src/app/features/contact/contact.component.html` (modified)
- `frontend/src/assets/i18n/en.json` (new)
- `frontend/src/assets/i18n/ar.json` (new)

### Backend
- `app/Http/Middleware/LocalizationMiddleware.php` (new)
- `bootstrap/app.php` (modified)
- `resources/lang/en/validation.php` (new)
- `resources/lang/ar/validation.php` (new)
- `resources/lang/en/messages.php` (new)
- `resources/lang/ar/messages.php` (new)

## Notes

- All static text in header and contact components has been translated
- Translation system is scalable and can easily support additional languages
- Language changes are instant and reactive across the entire application
- Backend automatically responds in the correct language based on request headers












