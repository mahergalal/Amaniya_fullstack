# Theme System Implementation

This document describes the comprehensive theme system implemented for the Angular frontend, featuring light/dark/system modes and customizable color palettes.

## Features

### 🌓 Theme Modes
- **Light Mode**: Clean, bright interface
- **Dark Mode**: Easy-on-the-eyes dark interface  
- **System Mode**: Automatically follows the user's system preference

### 🎨 Color Customization
- **Primary Colors**: 13 different color options including the green from your image
- **Surface Colors**: 7 different surface/background color options
- **Real-time Preview**: See changes instantly as you select colors
- **Persistent Storage**: Your theme preferences are saved automatically

### 🎯 Color Palette (From Image)
The system includes the exact color palettes shown in your image:

**Primary Colors:**
- Black (#000000)
- Green (#22c55e) - *Default/Selected*
- Bright Green (#16a34a)
- Lime (#84cc16)
- Orange (#ea580c)
- Yellow (#eab308)
- Teal (#0891b2)
- Light Blue (#0ea5e9)
- Blue (#3b82f6)
- Purple (#8b5cf6)
- Lavender (#a855f7)
- Magenta (#d946ef)
- Red (#ef4444)

**Surface Colors:**
- Medium Grey (#6b7280) - *Default/Selected*
- Dark Grey (#374151)
- Light Grey (#9ca3af)
- Medium Grey 2 (#4b5563)
- Light Grey 2 (#d1d5db)
- Medium Grey 3 (#6b7280)
- Light Grey 3 (#f3f4f6)

## Implementation Details

### Core Service: `ThemeService`
Located at: `src/app/core/services/theme.service.ts`

**Key Features:**
- Reactive state management using Angular signals
- Local storage persistence
- System theme detection
- CSS custom property injection
- Color variant generation

**Usage:**
```typescript
import { ThemeService } from './core/services/theme.service';

// Inject the service
constructor(private themeService: ThemeService) {}

// Change theme mode
this.themeService.setThemeMode('dark');

// Change colors
this.themeService.setPrimaryColor('#22c55e');
this.themeService.setSurfaceColor('#6b7280');

// Toggle between light/dark/system
this.themeService.toggleTheme();
```

### Theme Toggle Component
Located at: `src/app/shared/components/theme-toggle/`

**Features:**
- Interactive color picker panel
- Theme mode selector (Light/Dark/System)
- Real-time color preview
- Responsive design
- Accessibility support

**Usage:**
```html
<app-theme-toggle></app-theme-toggle>
```

### CSS Variables System
The theme system uses CSS custom properties for dynamic theming:

```css
:root {
  /* Theme colors */
  --primary-color: #22c55e;
  --surface-color: #6b7280;
  
  /* Background colors */
  --bg-primary: #ffffff;
  --bg-secondary: #f9fafb;
  --bg-tertiary: #f3f4f6;
  
  /* Text colors */
  --text-primary: #111827;
  --text-secondary: #6b7280;
  --text-tertiary: #9ca3af;
  
  /* Border colors */
  --border-primary: #e5e7eb;
  --border-secondary: #d1d5db;
  
  /* Shadow colors */
  --shadow-light: rgba(0, 0, 0, 0.05);
  --shadow-medium: rgba(0, 0, 0, 0.1);
  --shadow-dark: rgba(0, 0, 0, 0.15);
}
```

### Dark Theme Override
```css
[data-dark-mode="true"] {
  --bg-primary: #111827;
  --bg-secondary: #1f2937;
  --bg-tertiary: #374151;
  --text-primary: #f9fafb;
  --text-secondary: #d1d5db;
  --text-tertiary: #9ca3af;
  --border-primary: #374151;
  --border-secondary: #4b5563;
  /* ... and more */
}
```

## Integration

### Header Integration
The theme toggle is integrated into the header component:
- Located in the actions section
- Positioned before authentication buttons
- Responsive design for mobile devices

### Global Styles
Updated `src/styles.scss` with:
- Theme-aware CSS variables
- Dark theme support
- PrimeNG component theming
- Smooth transitions

### Angular Configuration
Updated `angular.json` with:
- Style preprocessor options
- Theme-aware build configuration

## Usage Examples

### Using Theme Variables in Components
```scss
.my-component {
  background-color: var(--bg-primary);
  color: var(--text-primary);
  border: 1px solid var(--border-primary);
  
  &:hover {
    background-color: var(--bg-secondary);
  }
}
```

### Reactive Theme Access
```typescript
export class MyComponent {
  themeService = inject(ThemeService);
  
  // Access current theme state
  currentTheme = this.themeService.currentTheme;
  isDark = this.themeService.isDarkMode;
  primaryColor = this.themeService.primaryColor;
}
```

### Custom Theme Integration
```typescript
// Listen to theme changes
effect(() => {
  const theme = this.themeService.currentTheme();
  console.log('Theme changed:', theme);
});
```

## Browser Support

- ✅ Chrome/Edge 88+
- ✅ Firefox 78+
- ✅ Safari 14+
- ✅ Mobile browsers

## Performance

- **CSS Variables**: Hardware-accelerated color changes
- **Signals**: Efficient reactive updates
- **Local Storage**: Minimal performance impact
- **Lazy Loading**: Theme service loads only when needed

## Accessibility

- **Keyboard Navigation**: Full keyboard support
- **Screen Readers**: ARIA labels and descriptions
- **High Contrast**: Respects system preferences
- **Reduced Motion**: Respects user preferences

## Demo Component

A comprehensive demo component is available at `src/app/features/home/theme-demo.component.ts` that showcases:
- Current theme information
- Sample components with theme applied
- Color palette preview
- Interactive theme controls

## Future Enhancements

Potential improvements for the theme system:
- [ ] More color palette options
- [ ] Custom color picker
- [ ] Theme presets
- [ ] Animation preferences
- [ ] Font size controls
- [ ] Export/import theme settings

## Troubleshooting

### Common Issues

1. **Colors not updating**: Ensure CSS variables are properly defined
2. **Theme not persisting**: Check localStorage permissions
3. **System theme not detected**: Verify `prefers-color-scheme` support

### Debug Mode
Enable debug logging:
```typescript
// In theme service constructor
console.log('Theme service initialized:', this.currentTheme());
```

## Contributing

When adding new theme-related features:
1. Update the `ThemeService` interface
2. Add corresponding CSS variables
3. Update the theme toggle component
4. Test in all three theme modes
5. Update this documentation
