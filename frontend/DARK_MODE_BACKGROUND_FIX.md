# Dark Mode Background Consistency Fix

## Issue Description
The dark mode had inconsistent background colors where the left and right margins appeared darker (#1A1A1A) than the main content area (#242424-#2A2A2A), creating a visual inconsistency.

## Root Cause
The issue was caused by multiple conflicting background definitions:

1. **Gradient backgrounds**: The dark theme used `linear-gradient(135deg, #1A1A1A 0%, #242424 50%, #2A2A2A 100%)` which created different shades across the page
2. **Conflicting CSS variables**: Different theme files defined different dark mode background values
3. **Multiple background layers**: The main element had its own gradient background that conflicted with the body background

## Solution Applied

### 1. Standardized Background Colors
- **Primary background**: `#1A1A1A` (consistent across all elements)
- **Secondary background**: `#242424` (for cards and elevated elements)
- **Tertiary background**: `#2A2A2A` (for hover states and inputs)

### 2. Removed Gradient Backgrounds
- Removed gradient from `.dark-theme` main background
- Removed gradient from `main` element background
- Removed gradient from footer and search sections
- Kept gradients only for cards and components (which is appropriate)

### 3. Updated CSS Variables
- Standardized `--bg-primary: #1A1A1A` across all theme files
- Updated system theme detection to use consistent colors
- Ensured app container uses consistent background

### 4. Files Modified
- `frontend/src/app/core/styles/dark-theme.scss`
- `frontend/src/styles.scss`
- `frontend/src/app/app.scss`

## Result
The dark mode now has a consistent `#1A1A1A` background across the entire page, eliminating the visual inconsistency between the main content area and the margins.

## Testing
To verify the fix:
1. Switch to dark mode
2. Check that the entire page background is consistently dark
3. Verify that cards and components still have appropriate contrast with `#242424` backgrounds
4. Test across different pages to ensure consistency
