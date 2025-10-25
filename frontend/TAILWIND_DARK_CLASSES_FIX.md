# Tailwind Dark Classes Fix

## Issue Description
The other components (home, job-list) weren't changing to the correct dark mode colors because they were using Tailwind classes like `dark:bg-aman-surface-dark` that weren't defined in the Tailwind configuration.

## Root Cause
When I updated the CSS variables in the theme file, I didn't add the corresponding Tailwind classes to the `tailwind.config.js` file, so the existing Tailwind classes in other components weren't working.

## Solution Applied

### 1. Added Missing Tailwind Classes
Updated `frontend/tailwind.config.js` to include the dark mode classes:

```javascript
colors: {
  aman: {
    bg: {
      DEFAULT: '#F8F3E7',
      dark: '#1A1A1A',
    },
    surface: {
      DEFAULT: '#FFFFFF',
      dark: '#242424',
    },
    'surface-dark': '#242424',        // Added for dark:bg-aman-surface-dark
    border: {
      DEFAULT: '#E8E8E8',
      dark: '#333333',
    },
    'border-dark': '#333333',         // Added for dark:border-aman-border-dark
    text: {
      primary: {
        DEFAULT: '#333333',
        dark: '#F2F2F2',
      },
      'primary-dark': '#F2F2F2',      // Added for dark:text-aman-text-primary-dark
      secondary: {
        DEFAULT: '#666666',
        dark: '#B0B0B0',
      },
      'secondary-dark': '#B0B0B0',    // Added for dark:text-aman-text-secondary-dark
    },
  }
}
```

### 2. Components That Now Work
- **Home Component**: All cards and surfaces now use `#242424` in dark mode
- **Job List Component**: All cards and surfaces now use `#242424` in dark mode
- **Worker Dashboard**: Already fixed with `theme-surface` class

### 3. Tailwind Classes Now Available
- `dark:bg-aman-surface-dark` → `#242424`
- `dark:border-aman-border-dark` → `#333333`
- `dark:text-aman-text-primary-dark` → `#F2F2F2`
- `dark:text-aman-text-secondary-dark` → `#B0B0B0`

## Result
All components now properly display:
- **Main background**: `#1A1A1A` (consistent throughout)
- **Card/surface backgrounds**: `#242424` (slightly lighter for visual distinction)
- **Proper visual hierarchy**: Cards are distinguishable from the main background

## Files Modified
- `frontend/tailwind.config.js` - Added missing dark mode Tailwind classes

The dark mode should now work consistently across all components!
