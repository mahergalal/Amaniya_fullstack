# Correct Dark Theme Card Backgrounds

## Issue Description
The user correctly pointed out that in dark mode, the cards should have a **slightly lighter dark gray background** (`#242424`) to differentiate them from the main page background (`#1A1A1A`), as shown in the original image.

## Root Cause
I initially made all backgrounds the same `#1A1A1A` color, which removed the visual hierarchy and made cards indistinguishable from the main background.

## Corrected Solution

### 1. Proper Dark Mode Color Hierarchy
- **Main background**: `#1A1A1A` (deep dark gray)
- **Card/surface backgrounds**: `#242424` (slightly lighter dark gray)
- **Borders**: `#333333` (subtle definition)
- **Text**: `#F2F2F2` (primary), `#B0B0B0` (secondary)

### 2. Updated CSS Variables
```scss
.dark,
[data-dark-mode="true"] {
  --color-bg: #1A1A1A;            /* Deep neutral background */
  --color-surface: #242424;       /* Slightly lighter for cards */
  --color-border: #333333;        /* Subtle borders */
  --bg-primary: #1A1A1A;
  --bg-secondary: #242424;
  --bg-tertiary: #242424;
  --bg-elevated: #242424;
  --hover-bg: #242424;
}
```

### 3. Updated All Card Overrides
- `bg-aman-surface` → `#242424` (for cards)
- `bg-aman-surface/80` → `rgba(36, 36, 36, 0.8)` (for semi-transparent cards)
- `bg-white/80` → `rgba(36, 36, 36, 0.8)` (for semi-transparent elements)

### 4. Files Modified
- `frontend/src/app/core/styles/amaniya-theme.scss`
- `frontend/src/app/features/dashboards/worker-dashboard/worker-dashboard.component.scss`

## Result
The dark mode now properly displays:
- **Main page background**: `#1A1A1A` (consistent throughout)
- **All cards and surfaces**: `#242424` (slightly lighter for visual distinction)
- **Proper visual hierarchy**: Cards are now distinguishable from the main background

## Design Philosophy
- **Visual hierarchy**: Different background shades create proper content separation
- **Consistent main background**: `#1A1A1A` for the overall page
- **Elevated surfaces**: `#242424` for cards, modals, and interactive elements
- **Subtle borders**: `#333333` for minimal visual separation
- **High contrast text**: `#F2F2F2` for excellent readability

This matches the original design shown in the user's image where cards have a distinct, slightly lighter background than the main page.
