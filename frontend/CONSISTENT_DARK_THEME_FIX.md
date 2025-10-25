# Consistent Dark Theme Fix

## Issue Description
The user correctly pointed out that the dark mode should use the same consistent `#1A1A1A` background throughout the entire page, as shown in the original image, rather than having different shades like `#242424` for surfaces.

## Root Cause
I was using different background colors for different elements:
- Main background: `#1A1A1A`
- Surface/card backgrounds: `#242424` 
- This created inconsistency and didn't match the original dark theme design

## Corrected Solution

### 1. Unified Dark Background Color
- **All backgrounds**: `#1A1A1A` (consistent throughout)
- **Borders**: `#333333` (for subtle definition)
- **Text**: `#F2F2F2` (primary), `#B0B0B0` (secondary)

### 2. Updated CSS Variables
```scss
.dark,
[data-dark-mode="true"] {
  --color-bg: #1A1A1A;            /* Deep neutral background */
  --color-surface: #1A1A1A;       /* Same background for consistency */
  --color-border: #333333;        /* Subtle borders */
  --bg-primary: #1A1A1A;
  --bg-secondary: #1A1A1A;
  --bg-tertiary: #1A1A1A;
  --bg-elevated: #1A1A1A;
  --hover-bg: #1A1A1A;
}
```

### 3. Updated All Dark Mode Overrides
- `bg-aman-surface` → `#1A1A1A`
- `bg-aman-surface/80` → `rgba(26, 26, 26, 0.8)`
- `bg-white/80` → `rgba(26, 26, 26, 0.8)`
- All surface elements now use consistent `#1A1A1A`

### 4. Files Modified
- `frontend/src/app/core/styles/amaniya-theme.scss`
- `frontend/src/app/features/dashboards/worker-dashboard/worker-dashboard.component.scss`

## Result
The dark mode now has a completely consistent `#1A1A1A` background throughout the entire page, matching the original design shown in the user's image. This creates a unified, professional dark theme appearance.

## Design Philosophy
- **Consistency over variation**: One background color for all elements
- **Subtle borders**: `#333333` for minimal visual separation
- **High contrast text**: `#F2F2F2` for excellent readability
- **Golden accents**: `#C4A76A` for brand consistency
