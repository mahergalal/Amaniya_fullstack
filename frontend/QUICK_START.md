# 🚀 Quick Start Guide - Amaniya Job Portal Frontend

## ⚡ 5-Minute Setup

### Step 1: Install Dependencies
```bash
cd frontend
npm install
```

### Step 2: Configure API URL
Edit `src/environments/environment.ts`:
```typescript
export const environment = {
  production: false,
  apiUrl: 'http://localhost:8000/api/v1',  // ← Your Laravel API URL
  appName: 'Amaniya Job Portal'
};
```

### Step 3: Start Development Server
```bash
npm start
```

### Step 4: Open Browser
Navigate to: **http://localhost:4200**

---

## 🎯 Test User Scenarios

### Scenario 1: Job Seeker (Worker)
1. Go to `/auth/register`
2. Register as **Worker**
3. Login and browse jobs
4. Apply for a job
5. Check dashboard at `/worker/dashboard`

### Scenario 2: Employer (Company Admin)
1. Go to `/auth/register`
2. Register as **Company Admin**
3. Login and go to `/company/jobs/create`
4. Create a job posting
5. Review applications at `/company/applications`

---

## 🔌 API Integration Checklist

### Backend Requirements
- [x] Laravel API running on `http://localhost:8000`
- [x] CORS enabled for `http://localhost:4200`
- [x] JWT authentication configured
- [x] All API endpoints from backend review implemented

### Test API Connection
```typescript
// Open browser console at http://localhost:4200
// Paste this:
fetch('http://localhost:8000/api/v1/health')
  .then(r => r.json())
  .then(console.log)
  .catch(console.error)
```

---

## 🗂️ Important Files to Know

### Configuration
- `src/environments/environment.ts` - API URL and app config
- `tailwind.config.js` - Tailwind customization
- `src/styles.scss` - Global styles and PrimeNG imports

### Core Services
- `src/app/core/services/auth.service.ts` - Authentication
- `src/app/core/services/job.service.ts` - Job operations
- `src/app/core/services/application.service.ts` - Applications

### Main Routes
- `src/app/app.routes.ts` - All route definitions
- `src/app/app.config.ts` - App-level providers

---

## 🎨 Customization

### Change Primary Color
Edit `tailwind.config.js`:
```javascript
theme: {
  extend: {
    colors: {
      primary: {
        500: '#your-color',
        600: '#your-darker-color',
        // ...
      }
    }
  }
}
```

### Change Logo
Replace in `app-header` and `app-footer` components:
```html
<!-- Current -->
<i class="pi pi-briefcase text-3xl"></i>

<!-- Replace with -->
<img src="/assets/logo.png" alt="Logo" />
```

---

## 🐛 Common Issues & Solutions

### Issue: "Cannot connect to backend"
**Solution**: 
1. Check Laravel is running: `php artisan serve`
2. Check CORS in Laravel `config/cors.php`
3. Verify API URL in `environment.ts`

### Issue: "Module not found" errors
**Solution**:
```bash
rm -rf node_modules package-lock.json
npm install
```

### Issue: "Tailwind styles not applying"
**Solution**:
1. Check `tailwind.config.js` content paths
2. Restart dev server: `npm start`

### Issue: "PrimeNG styles broken"
**Solution**: 
- Verify imports in `src/styles.scss`:
```scss
@import "primeng/resources/themes/lara-light-blue/theme.css";
@import "primeng/resources/primeng.css";
@import "primeicons/primeicons.css";
```

---

## 📋 Development Workflow

### 1. Creating New Feature
```bash
# Create feature component
ng g c features/feature-name/component-name --standalone

# Create service
ng g s core/services/service-name

# Update routes in app.routes.ts
```

### 2. Adding New API Endpoint
1. Add method to appropriate service (e.g., `job.service.ts`)
2. Call service method from component
3. Handle response with signals

Example:
```typescript
// In service
getJobById(id: number): Observable<ApiResponse<Job>> {
  return this.apiService.get<Job>(`/jobs/${id}`);
}

// In component
jobDetails = signal<Job | null>(null);

loadJob(id: number) {
  this.jobService.getJobById(id).subscribe({
    next: (response) => {
      if (response.success) {
        this.jobDetails.set(response.data);
      }
    }
  });
}
```

### 3. Adding New Route Guard
```typescript
// Create guard
export const myGuard: CanActivateFn = (route, state) => {
  // Your logic
  return true;
};

// Use in routes
{
  path: 'protected',
  canActivate: [myGuard],
  loadComponent: () => import('./protected.component')
}
```

---

## 🧪 Testing

### Manual Testing Checklist
- [ ] User registration (Worker & Company)
- [ ] User login
- [ ] Browse jobs (public)
- [ ] Search & filter jobs
- [ ] View job details
- [ ] Apply for job (Worker)
- [ ] Create job (Company)
- [ ] View applications (Worker & Company)
- [ ] Role-based access (try accessing restricted routes)
- [ ] Logout

### Test Data
Use these for testing:

**Worker Account**:
- Email: `worker@test.com`
- Password: `password123`

**Company Account**:
- Email: `company@test.com`
- Password: `password123`

*(Make sure these exist in your backend)*

---

## 🔒 Security Best Practices

### DO's ✅
- Store JWT tokens in localStorage (already implemented)
- Use HTTPS in production
- Validate all form inputs
- Sanitize user-generated content
- Use route guards for protected routes

### DON'Ts ❌
- Don't store sensitive data in localStorage
- Don't expose API keys in frontend code
- Don't trust user input without validation
- Don't skip authentication checks

---

## 📊 Performance Tips

### Optimize Bundle Size
```bash
# Analyze bundle
npm run build -- --stats-json
npx webpack-bundle-analyzer dist/frontend/browser/stats.json
```

### Lazy Load Images
```html
<img [src]="imageUrl" loading="lazy" alt="Description" />
```

### Use TrackBy in *ngFor
```html
@for (item of items(); track item.id) {
  <!-- content -->
}
```

---

## 🌐 Deployment

### Build for Production
```bash
npm run build
```

### Deploy to Netlify
```bash
# Install Netlify CLI
npm install -g netlify-cli

# Deploy
cd dist/frontend/browser
netlify deploy --prod
```

### Deploy to Vercel
```bash
# Install Vercel CLI
npm install -g vercel

# Deploy
vercel --prod
```

### Server Configuration (for Angular Routing)
Add this to your server config:

**Nginx**:
```nginx
location / {
    try_files $uri $uri/ /index.html;
}
```

**Apache** (`.htaccess`):
```apache
<IfModule mod_rewrite.c>
  RewriteEngine On
  RewriteBase /
  RewriteRule ^index\.html$ - [L]
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteRule . /index.html [L]
</IfModule>
```

---

## 📱 Mobile Development

### Test on Mobile
```bash
# Find your local IP
ipconfig (Windows) or ifconfig (Mac/Linux)

# Serve on network
ng serve --host 0.0.0.0

# Access from mobile
http://YOUR_IP:4200
```

---

## 🎯 Key Features Reference

### Public Pages
- `/` - Home with hero search
- `/jobs` - Job listings with filters
- `/jobs/:id` - Job details

### Worker Pages
- `/worker/dashboard` - Overview & stats
- `/worker/profile` - Profile management
- `/worker/applications` - Application tracking

### Company Pages
- `/company/dashboard` - Company overview
- `/company/jobs` - Manage jobs
- `/company/applications` - Review candidates

---

## 💡 Pro Tips

1. **Use Signals**: Prefer signals over observables for better performance
2. **Standalone Components**: All components use standalone API
3. **Lazy Loading**: Routes are lazy-loaded for optimal performance
4. **Type Safety**: Use TypeScript interfaces for all API responses
5. **Error Handling**: Errors are caught by interceptor globally

---

## 📞 Need Help?

### Resources
- **Angular Docs**: https://angular.dev
- **PrimeNG Docs**: https://primeng.org
- **Tailwind Docs**: https://tailwindcss.com

### Common Commands
```bash
# Install dependencies
npm install

# Start dev server
npm start

# Build for production
npm run build

# Run tests
npm test

# Generate component
ng g c path/to/component --standalone

# Generate service
ng g s path/to/service

# Update Angular
ng update @angular/core @angular/cli
```

---

## ✨ You're All Set!

Your Angular job portal is ready to rock! 🚀

**Start coding and build something amazing!**

---

*Happy Coding! 💻*

