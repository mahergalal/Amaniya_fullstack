# Amaniya Job Portal - Angular Frontend

A modern, professional job hiring portal frontend built with Angular 20 (Standalone), styled with Tailwind CSS, and utilizing PrimeNG components. Inspired by the clean aesthetic of NaukriGulf.com.

## 🚀 Features

### Core Functionality
- **Advanced Job Search**: Search jobs by keywords, location, salary range, and job type
- **User Authentication**: Secure login/register with JWT tokens and Google OAuth integration
- **Role-Based Access Control**: 
  - **Workers**: Browse jobs, apply, manage applications, build profiles
  - **Company Admins**: Post jobs, manage applications, company profile
  - **HR Company**: Manage job postings and applications
  - **Super Admins**: Full system administration
- **Responsive Design**: Mobile-first, fully responsive layout
- **Real-time Updates**: Notifications and application status tracking

### Technical Features
- **Angular 20 Standalone Components**: Modern, tree-shakeable architecture
- **Signal-based State Management**: Reactive state with Angular Signals
- **Lazy Loading Routes**: Optimized bundle size with code splitting
- **HTTP Interceptors**: Automatic auth token injection and error handling
- **Route Guards**: Protected routes based on authentication and roles
- **PrimeNG Components**: Rich UI component library
- **Tailwind CSS**: Utility-first CSS framework

## 📁 Project Structure

```
frontend/
├── src/
│   ├── app/
│   │   ├── core/                    # Core application files
│   │   │   ├── guards/              # Route guards (auth, role, guest)
│   │   │   ├── interceptors/        # HTTP interceptors
│   │   │   ├── models/              # TypeScript interfaces & enums
│   │   │   └── services/            # API services
│   │   │       ├── api.service.ts
│   │   │       ├── auth.service.ts
│   │   │       ├── job.service.ts
│   │   │       ├── application.service.ts
│   │   │       ├── company.service.ts
│   │   │       ├── worker-profile.service.ts
│   │   │       └── notification.service.ts
│   │   │
│   │   ├── shared/                  # Shared components
│   │   │   └── components/
│   │   │       ├── header/
│   │   │       ├── footer/
│   │   │       └── job-card/
│   │   │
│   │   ├── features/                # Feature modules
│   │   │   ├── auth/                # Authentication pages
│   │   │   │   ├── login/
│   │   │   │   └── register/
│   │   │   │
│   │   │   ├── home/                # Landing page
│   │   │   │
│   │   │   ├── jobs/                # Job pages
│   │   │   │   ├── job-list/
│   │   │   │   └── job-detail/
│   │   │   │
│   │   │   ├── dashboards/          # Role-based dashboards
│   │   │   │   ├── worker-dashboard/
│   │   │   │   ├── company-dashboard/
│   │   │   │   └── admin-dashboard/
│   │   │   │
│   │   │   ├── worker/              # Worker-specific pages
│   │   │   │   ├── profile/
│   │   │   │   └── applications/
│   │   │   │
│   │   │   ├── company/             # Company-specific pages
│   │   │   │   ├── profile/
│   │   │   │   ├── applications/
│   │   │   │   └── jobs/
│   │   │   │
│   │   │   ├── admin/               # Admin pages
│   │   │   │   └── users/
│   │   │   │
│   │   │   └── error/               # Error pages
│   │   │       ├── not-found/
│   │   │       └── unauthorized/
│   │   │
│   │   ├── app.config.ts            # App configuration
│   │   ├── app.routes.ts            # Route definitions
│   │   └── app.ts                   # Root component
│   │
│   ├── environments/                # Environment configurations
│   │   ├── environment.ts
│   │   └── environment.prod.ts
│   │
│   └── styles.scss                  # Global styles
│
├── tailwind.config.js               # Tailwind configuration
├── angular.json                     # Angular CLI configuration
└── package.json                     # Dependencies

```

## 🛠️ Tech Stack

- **Framework**: Angular 20 (Standalone Components)
- **UI Library**: PrimeNG 20+
- **Styling**: Tailwind CSS 3+
- **Icons**: PrimeIcons
- **State Management**: Angular Signals
- **HTTP Client**: Angular HttpClient with RxJS
- **Routing**: Angular Router with Guards
- **Authentication**: JWT Bearer Tokens

## 📦 Installation

### Prerequisites
- Node.js 18+ 
- npm or yarn
- Angular CLI 20+

### Setup Steps

1. **Navigate to frontend directory**:
   ```bash
   cd frontend
   ```

2. **Install dependencies**:
   ```bash
   npm install
   ```

3. **Configure environment**:
   Update `src/environments/environment.ts` with your backend API URL:
   ```typescript
   export const environment = {
     production: false,
     apiUrl: 'http://localhost:8000/api/v1'
   };
   ```

4. **Run development server**:
   ```bash
   npm start
   # or
   ng serve
   ```

5. **Open browser**:
   Navigate to `http://localhost:4200`

## 🚀 Available Scripts

```bash
# Development server
npm start
ng serve

# Production build
npm run build
ng build --configuration production

# Run tests
npm test
ng test

# Lint code
ng lint

# Format code
npm run format
```

## 🔐 API Integration

The frontend communicates with the Laravel backend API at `http://localhost:8000/api/v1`.

### Key API Endpoints

#### Authentication
- `POST /auth/register` - User registration
- `POST /auth/login` - User login
- `POST /auth/logout` - User logout
- `GET /auth/me` - Get current user

#### Jobs
- `GET /jobs` - List all jobs
- `GET /jobs/search` - Search jobs with filters
- `GET /jobs/{id}` - Get job details
- `POST /jobs` - Create job (Company/HR)
- `PUT /jobs/{id}` - Update job
- `DELETE /jobs/{id}` - Delete job

#### Applications
- `GET /applications` - List applications
- `POST /jobs/{id}/apply` - Apply for job
- `PATCH /applications/{id}/status` - Update status
- `GET /me/applications` - My applications

#### Worker Profile
- `GET /worker/me` - Get my profile
- `PUT /worker/me` - Update profile
- `POST /worker/me/upload-cv` - Upload CV

#### Company
- `GET /companies` - List companies
- `GET /companies/{id}` - Get company details
- `PUT /me/company` - Update my company

## 🎨 UI/UX Design

### Design Principles
- **Mobile-First**: Responsive design starting from mobile
- **Clean & Professional**: Inspired by NaukriGulf.com
- **Accessible**: WCAG 2.1 compliant
- **Fast**: Optimized performance with lazy loading

### Color Scheme
- **Primary**: Blue (#3b82f6)
- **Secondary**: Gray (#6b7280)
- **Success**: Green (#10b981)
- **Warning**: Yellow (#f59e0b)
- **Danger**: Red (#ef4444)

### Typography
- **Font Family**: Inter, system fonts
- **Headings**: Bold, large sizes
- **Body**: Regular weight, readable sizes

## 🔒 Security Features

1. **JWT Authentication**: Secure token-based auth
2. **HTTP Interceptors**: Automatic token injection
3. **Route Guards**: Protected routes
4. **Role-Based Access**: Fine-grained permissions
5. **Error Handling**: Graceful error management
6. **Input Validation**: Form validation with reactive forms

## 📱 Responsive Breakpoints

```css
sm: 640px   /* Mobile landscape */
md: 768px   /* Tablet */
lg: 1024px  /* Desktop */
xl: 1280px  /* Large desktop */
2xl: 1536px /* Extra large */
```

## 🎯 User Roles & Permissions

### Worker (Job Seeker)
- Browse and search jobs
- Apply for jobs
- Manage profile and CV
- Track application status
- View recommended jobs

### Company Admin
- Full company management
- Post and manage jobs
- Review applications
- Manage HR users
- View analytics

### HR Company
- Manage job postings
- Review applications
- View candidate profiles

### Super Admin
- System administration
- User management
- Platform analytics
- Content moderation

## 🔄 State Management

Uses Angular Signals for reactive state:
```typescript
// Example service with signals
export class AuthService {
  currentUser = signal<User | null>(null);
  isAuthenticated = signal<boolean>(false);
  isLoading = signal<boolean>(false);
}
```

## 🛣️ Routing Structure

```typescript
/ → Home (Public)
/auth/login → Login (Guest only)
/auth/register → Register (Guest only)
/jobs → Job listings (Public)
/jobs/:id → Job details (Public)

/worker/dashboard → Worker dashboard (Auth + Worker role)
/worker/profile → Worker profile (Auth + Worker role)
/worker/applications → My applications (Auth + Worker role)

/company/dashboard → Company dashboard (Auth + Company role)
/company/jobs → Manage jobs (Auth + Company role)
/company/applications → Review applications (Auth + Company role)

/admin/dashboard → Admin dashboard (Auth + Admin role)
/admin/users → User management (Auth + Admin role)
```

## 🐛 Troubleshooting

### Common Issues

1. **Port already in use**:
   ```bash
   ng serve --port 4201
   ```

2. **Module not found**:
   ```bash
   rm -rf node_modules package-lock.json
   npm install
   ```

3. **CORS errors**:
   - Ensure backend allows requests from `http://localhost:4200`
   - Check backend CORS configuration

4. **Tailwind styles not working**:
   - Verify `tailwind.config.js` content paths
   - Restart dev server

## 📝 Development Guidelines

### Component Creation
```bash
ng generate component features/feature-name/component-name --standalone
```

### Service Creation
```bash
ng generate service core/services/service-name
```

### Best Practices
- Use standalone components
- Implement OnPush change detection
- Use signals for reactive state
- Follow Angular style guide
- Write meaningful commit messages
- Add JSDoc comments for public APIs

## 🚀 Deployment

### Build for Production
```bash
npm run build
```

### Deploy to Server
1. Copy `dist/frontend/browser` contents to web server
2. Configure server for Angular routing (rewrite to index.html)
3. Update `environment.prod.ts` with production API URL

### Nginx Configuration Example
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/frontend;
    index index.html;

    location / {
        try_files $uri $uri/ /index.html;
    }
}
```

## 📄 License

This project is part of the Amaniya Job Portal platform.

## 🤝 Contributing

1. Create feature branch
2. Make changes
3. Test thoroughly
4. Submit pull request

## 📞 Support

For issues and questions, please contact the development team.

---

**Built with ❤️ using Angular, PrimeNG, and Tailwind CSS**
