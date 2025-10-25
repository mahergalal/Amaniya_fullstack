# Tailwind Dark Mode Classes Fix

## Issue Description
Components were using Tailwind CSS dark mode classes like `dark:bg-gray-800` instead of the custom CSS variables defined in our theme system, causing inconsistent styling in dark mode.

## Root Cause
The components were mixing Tailwind's built-in dark mode classes with our custom theme system, which created conflicts and inconsistent appearance.

## Solution Applied

### 1. Replaced Tailwind Dark Mode Classes
- `dark:bg-gray-800` → `dark:bg-aman-surface-dark`
- `dark:bg-gray-700` → `dark:bg-aman-bg-dark`
- `dark:bg-gray-600` → `dark:bg-aman-border-dark`
- `dark:border-gray-600` → `dark:border-aman-border-dark`
- `dark:text-gray-100` → `dark:text-aman-text-primary-dark`
- `dark:text-gray-300` → `dark:text-aman-text-secondary-dark`
- `dark:text-gray-400` → `dark:text-aman-text-secondary-dark`

### 2. Files Updated
- `frontend/src/app/features/dashboards/worker-dashboard/worker-dashboard.component.html`
- `frontend/src/app/features/jobs/job-list/job-list.component.html`
- `frontend/src/app/features/home/home.component.html`

### 3. Components Fixed
- **Worker Dashboard**: Profile section, job recommendations, alerts, and all card components
- **Job List**: Search filters and empty state components
- **Home Page**: Hero section, feature cards, and employer showcase

## Result
All components now use consistent custom CSS variables for dark mode styling, ensuring:
- Consistent background colors across all components
- Proper text contrast in dark mode
- Unified theme appearance throughout the application

## Custom CSS Variables Used
- `--aman-surface-dark: #242424` (for cards and elevated elements)
- `--aman-bg-dark: #1A1A1A` (for main backgrounds)
- `--aman-border-dark: #333333` (for borders)
- `--aman-text-primary-dark: #F2F2F2` (for primary text)
- `--aman-text-secondary-dark: #B0B0B0` (for secondary text)
