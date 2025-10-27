/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./src/**/*.{html,ts}",
  ],
  darkMode: 'class',
  theme: {
    extend: {
      fontFamily: {
        'sans': ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'Noto Sans', 'sans-serif'],
      },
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
          'surface-dark': '#242424',
          border: {
            DEFAULT: '#E8E8E8',
            dark: '#333333',
          },
          'border-dark': '#333333',
          text: {
            primary: {
              DEFAULT: '#333333',
              dark: '#F2F2F2',
            },
            'primary-dark': '#F2F2F2',
            secondary: {
              DEFAULT: '#666666',
              dark: '#B0B0B0',
            },
            'secondary-dark': '#B0B0B0',
          },
          primary: {
            DEFAULT: '#C4A76A',
            hover: '#B69657',
            dark: '#D3B678',
          },
          accent: {
            DEFAULT: '#D3B678',
            hover: '#E5C685',
            dark: '#C4A76A',
          },
          dark: '#2E2E2E',
        },
        primary: {
          50: '#eff6ff',
          100: '#dbeafe',
          200: '#bfdbfe',
          300: '#93c5fd',
          400: '#60a5fa',
          500: '#3b82f6',
          600: '#2563eb',
          700: '#1d4ed8',
          800: '#1e40af',
          900: '#1e3a8a',
        },
      },
      boxShadow: {
        card: '0 4px 8px rgba(0, 0, 0, 0.08)',
        cardDark: '0 4px 12px rgba(0, 0, 0, 0.4)',
      },
    },
  },
  plugins: [],
  important: true,
}

