# Dark Mode Surface Background Fix

## Issue Description
The worker dashboard component (and potentially others) were showing light mode backgrounds in dark mode, specifically the div with `bg-aman-surface` class was not properly switching to dark colors.

## Root Cause
The issue was caused by:
1. **Tailwind CSS class conflicts**: Using `dark:bg-aman-surface-dark` which wasn't properly defined
2. **CSS specificity issues**: Tailwind classes were overriding custom CSS variables
3. **Missing theme-surface class**: No dedicated class for consistent surface backgrounds

## Solution Applied

### 1. Replaced Tailwind Classes with Custom CSS Class
- Changed `dark:bg-aman-surface-dark` to `theme-surface` class
- Added comprehensive CSS variable support

### 2. Added Theme-Surface Class Definition
```scss
.theme-surface {
  background-color: var(--color-surface) !important;
  background: var(--color-surface) !important;
}

// Force override with maximum specificity
:host ::ng-deep .theme-surface {
  background-color: var(--color-surface) !important;
  background: var(--color-surface) !important;
}

:host ::ng-deep .dark .theme-surface {
  background-color: #242424 !important;
  background: #242424 !important;
}
```

### 3. CSS Variables Used
- **Light Mode**: `--color-surface: #F8F3E7` (cream color)
- **Dark Mode**: `--color-surface: #242424` (dark gray)

### 4. Files Modified
- `frontend/src/app/features/dashboards/worker-dashboard/worker-dashboard.component.html`
- `frontend/src/app/features/dashboards/worker-dashboard/worker-dashboard.component.scss`

## Result
The worker dashboard component now properly displays:
- **Light Mode**: Cream background (#F8F3E7)
- **Dark Mode**: Dark gray background (#242424)

## Testing
To verify the fix:
1. Switch between light and dark modes
2. Check that the profile section background changes appropriately
3. Verify that all surface elements use consistent colors
4. Test across different components to ensure consistency

## Additional Components Checked
- Home component: Fixed similar Tailwind class issues
- Job list component: Fixed similar Tailwind class issues
- Company list component: No issues found
