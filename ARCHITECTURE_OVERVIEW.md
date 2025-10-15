# 🏗️ Company Profile Enhancement - Architecture Overview

## 📐 System Architecture

```
┌─────────────────────────────────────────────────────────────────────┐
│                        FRONTEND (Angular)                            │
├─────────────────────────────────────────────────────────────────────┤
│                                                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  Company Profile Component                                     │  │
│  │  📄 company-profile.component.ts                              │  │
│  │                                                                 │  │
│  │  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐          │  │
│  │  │   Form      │  │  Dropdowns  │  │ Validation  │          │  │
│  │  │   Fields    │  │   - Types   │  │   - Email   │          │  │
│  │  │   (10 new)  │  │   - Country │  │   - URL     │          │  │
│  │  └─────────────┘  └─────────────┘  └─────────────┘          │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                              ▼                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  Models & Enums                                                │  │
│  │  📄 company.model.ts                                          │  │
│  │  📄 company-enums.ts                                          │  │
│  │                                                                 │  │
│  │  ┌─────────────────┐  ┌─────────────────┐                    │  │
│  │  │  CompanyType    │  │  Country Options│                    │  │
│  │  │  (7 types)      │  │  (100+ countries)│                   │  │
│  │  └─────────────────┘  └─────────────────┘                    │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                              ▼                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  Company Service                                               │  │
│  │  📄 company.service.ts                                        │  │
│  │                                                                 │  │
│  │  • getMyCompany()                                             │  │
│  │  • updateMyCompany()                                          │  │
│  │  • getCompanyStatistics()                                     │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                              ▼                                       │
└─────────────────────────────────────────────────────────────────────┘
                               │
                    HTTP/REST API Calls
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────┐
│                        BACKEND (Laravel)                             │
├─────────────────────────────────────────────────────────────────────┤
│                                                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  API Routes                                                    │  │
│  │  📄 routes/api_v1.php                                         │  │
│  │                                                                 │  │
│  │  • GET  /api/v1/me/company                                    │  │
│  │  • PUT  /api/v1/me/company                                    │  │
│  │  • GET  /api/v1/me/company/statistics                         │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                              ▼                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  Company Controller                                            │  │
│  │  📄 CompanyController.php                                     │  │
│  │                                                                 │  │
│  │  • showMyCompany()                                            │  │
│  │  • updateMyCompany()                                          │  │
│  │  • statistics()                                               │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                              ▼                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  Request Validation                                            │  │
│  │  📄 UpdateCompanyRequest.php                                  │  │
│  │                                                                 │  │
│  │  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐          │  │
│  │  │  Field      │  │   Enum      │  │   Format    │          │  │
│  │  │  Validation │  │  Validation │  │  Validation │          │  │
│  │  └─────────────┘  └─────────────┘  └─────────────┘          │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                              ▼                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  Company Service                                               │  │
│  │  📄 CompanyService.php                                        │  │
│  │                                                                 │  │
│  │  • Business Logic                                             │  │
│  │  • Data Processing                                            │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                              ▼                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  Company Entity (Model)                                        │  │
│  │  📄 Company.php                                               │  │
│  │                                                                 │  │
│  │  • Mass Assignable Fields                                     │  │
│  │  • Enum Casting                                               │  │
│  │  • Accessor Methods                                           │  │
│  │  • Relationships                                              │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                              ▼                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  Enums                                                         │  │
│  │                                                                 │  │
│  │  📄 CompanyType.php     📄 Country.php                       │  │
│  │  ┌─────────────────┐  ┌─────────────────┐                    │  │
│  │  │  • CORPORATE    │  │  • UAE          │                    │  │
│  │  │  • STARTUP      │  │  • SAUDI_ARABIA │                    │  │
│  │  │  • SME          │  │  • QATAR        │                    │  │
│  │  │  • ENTERPRISE   │  │  • ... (200+)   │                    │  │
│  │  │  • NON_PROFIT   │  │                 │                    │  │
│  │  │  • GOVERNMENT   │  │                 │                    │  │
│  │  │  • EDUCATIONAL  │  │                 │                    │  │
│  │  └─────────────────┘  └─────────────────┘                    │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                              ▼                                       │
└─────────────────────────────────────────────────────────────────────┘
                               │
                          ORM (Eloquent)
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────┐
│                        DATABASE (PostgreSQL)                         │
├─────────────────────────────────────────────────────────────────────┤
│                                                                       │
│  ┌───────────────────────────────────────────────────────────────┐  │
│  │  companies Table                                               │  │
│  │                                                                 │  │
│  │  Existing Fields:                                             │  │
│  │  • id                                                          │  │
│  │  • user_id                                                     │  │
│  │  • name                                                        │  │
│  │  • industry                                                    │  │
│  │  • size                                                        │  │
│  │  • location                                                    │  │
│  │  • description                                                 │  │
│  │  • logo_path                                                   │  │
│  │  • cover_photo_path                                            │  │
│  │                                                                 │  │
│  │  ✨ NEW FIELDS (Added Oct 14, 2025):                          │  │
│  │  • city              (string, nullable)                       │  │
│  │  • country           (string, nullable)                       │  │
│  │  • address           (text, nullable)                         │  │
│  │  • postal_code       (string, nullable)                       │  │
│  │  • contact_person_name       (string, nullable)               │  │
│  │  • contact_person_designation (string, nullable)              │  │
│  │  • contact_phone     (string, nullable)                       │  │
│  │  • contact_email     (string, nullable)                       │  │
│  │  • website_url       (string, nullable)                       │  │
│  │  • company_type      (string, default: 'corporate')           │  │
│  │                                                                 │  │
│  │  • created_at                                                  │  │
│  │  • updated_at                                                  │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                                                                       │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 📊 Data Flow Diagram

### READ Operation (Get Company Profile)

```
┌──────────┐         ┌──────────┐         ┌──────────┐         ┌──────────┐
│          │   GET   │          │  Query  │          │  Select │          │
│ Frontend ├────────>│   API    ├────────>│  Model   ├────────>│ Database │
│          │         │          │         │          │         │          │
└──────────┘         └──────────┘         └──────────┘         └──────────┘
     ▲                                                                  │
     │                                                                  │
     │ JSON Response                                                    │
     │ with all fields                                                  │
     │                                                                  │
     └──────────────────────────────────────────────────────────────────┘
```

### WRITE Operation (Update Company Profile)

```
┌──────────┐         ┌──────────┐         ┌──────────┐         ┌──────────┐
│          │   PUT   │          │ Validate│          │         │          │
│ Frontend ├────────>│   API    ├────────>│ Request  │         │          │
│          │  +JSON  │          │         │  Rules   │         │          │
└──────────┘         └────┬─────┘         └────┬─────┘         │          │
                          │                     │               │          │
                          │         ┌───────────▼────┐          │          │
                          │         │ Validation OK? │          │          │
                          │         └───────┬────────┘          │          │
                          │                 │                   │          │
                          │          YES    │                   │          │
                          │                 ▼                   │          │
                          │         ┌──────────┐     Update     │ Database │
                          └────────>│  Service ├───────────────>│          │
                                    └──────────┘                │          │
                                         │                      │          │
                                         │     Success          │          │
                                         ▼                      │          │
                                    ┌──────────┐               │          │
                                    │ Response │<──────────────┘          │
                                    │  +JSON   │                          │
                                    └────┬─────┘                          │
                                         │                                │
                                         ▼                                │
                                    Frontend                              │
                                    (Updated UI)                          │
                                                                          │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## 🔄 Component Interaction

```
Company Profile Component
    │
    ├── Imports Enums
    │   ├── CompanyType
    │   └── Country Options
    │
    ├── Uses Services
    │   ├── CompanyService
    │   ├── AuthService
    │   └── MessageService
    │
    ├── Manages State
    │   ├── isEditing (signal)
    │   ├── isLoading (signal)
    │   ├── isSaving (signal)
    │   └── companyForm (FormGroup)
    │
    ├── Handles Events
    │   ├── ngOnInit() → Load data
    │   ├── toggleEdit() → Switch modes
    │   ├── saveProfile() → Submit form
    │   └── uploadLogo() → Upload file
    │
    └── Renders UI
        ├── View Mode
        │   ├── Company Identity Card
        │   ├── About Section
        │   ├── Location Details
        │   ├── Contact Information
        │   └── Statistics
        │
        └── Edit Mode
            ├── Form Fields (10 new)
            ├── Dropdowns (Type, Country)
            ├── Validation Messages
            └── Action Buttons
```

---

## 🎯 Field Mapping

### Frontend ↔ Backend ↔ Database

| Frontend Form Field | Backend DTO Property | Database Column |
|---------------------|---------------------|-----------------|
| `city` | `city` | `city` |
| `country` | `country` | `country` |
| `address` | `address` | `address` |
| `postal_code` | `postal_code` | `postal_code` |
| `contact_person_name` | `contact_person_name` | `contact_person_name` |
| `contact_person_designation` | `contact_person_designation` | `contact_person_designation` |
| `contact_phone` | `contact_phone` | `contact_phone` |
| `contact_email` | `contact_email` | `contact_email` |
| `website_url` | `website_url` | `website_url` |
| `type` (FormControl) | `company_type` | `company_type` |

---

## 🔐 Security & Validation Layers

```
┌─────────────────────────────────────────────────────────────┐
│ Layer 1: Frontend Validation (Angular)                      │
│                                                               │
│ • Required field checking                                    │
│ • Email format validation                                    │
│ • URL format validation                                      │
│ • Dropdown value validation                                  │
│ • Real-time feedback                                         │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ Layer 2: API Request Validation (Laravel)                   │
│                                                               │
│ • UpdateCompanyRequest class                                 │
│ • Field type validation                                      │
│ • Enum value validation                                      │
│ • Email/URL format checking                                  │
│ • Max length enforcement                                     │
│ • Custom error messages                                      │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ Layer 3: Business Logic (Service Layer)                     │
│                                                               │
│ • Authorization checks                                       │
│ • Data sanitization                                          │
│ • Business rules enforcement                                 │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ Layer 4: Database Constraints                               │
│                                                               │
│ • Column type constraints                                    │
│ • Nullable constraints                                       │
│ • Foreign key constraints                                    │
│ • Default values                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## 📦 File Structure

```
project-root/
│
├── app/                                 # Backend
│   ├── Domain/
│   │   └── Entities/
│   │       └── Company.php              # ✨ Enhanced with new fields
│   │
│   ├── Enums/
│   │   ├── CompanyType.php              # ✨ New enum
│   │   └── Country.php                  # ✅ Already existed
│   │
│   └── Http/
│       ├── Controllers/Api/V1/
│       │   └── CompanyController.php    # ✅ Handles new fields
│       │
│       └── Requests/Company/
│           └── UpdateCompanyRequest.php # ✨ Enhanced validation
│
├── database/
│   ├── migrations/
│   │   └── 2025_10_14_230034_add_contact_fields_to_companies_table.php  # ✨ New
│   │
│   └── factories/
│       └── CompanyFactory.php           # ✨ Enhanced test data
│
├── frontend/src/app/
│   ├── core/
│   │   ├── models/
│   │   │   ├── company.model.ts         # ✨ Enhanced interface
│   │   │   ├── company-enums.ts         # ✨ New file
│   │   │   └── index.ts                 # ✨ Updated exports
│   │   │
│   │   └── services/
│   │       └── company.service.ts       # ✅ Already compatible
│   │
│   └── features/
│       └── company/
│           └── profile/
│               ├── company-profile.component.ts    # ✨ Enhanced
│               ├── company-profile.component.html  # ✨ Enhanced
│               └── company-profile.component.scss  # ✅ Already styled
│
├── test_company_api.php                 # ✨ New test script
├── test_company_endpoints.ps1           # ✨ New test script
├── test_company_endpoints.sh            # ✨ New test script
│
├── COMPANY_PROFILE_ENHANCEMENT_COMPLETE.md  # ✨ New documentation
├── QUICK_START_COMPANY_PROFILE.md           # ✨ New documentation
├── IMPLEMENTATION_SUMMARY.md                # ✨ New documentation
└── ARCHITECTURE_OVERVIEW.md                 # ✨ This file

Legend:
✨ = Created or significantly enhanced
✅ = Already existed, works as-is
```

---

## 🚀 Deployment Checklist

### Pre-Deployment
- [x] All migrations created
- [x] All models updated
- [x] All validation added
- [x] Frontend built successfully
- [x] Test scripts created
- [x] Documentation complete

### Deployment Steps
1. **Database**
   ```bash
   php artisan migrate
   ```

2. **Frontend Build**
   ```bash
   cd frontend
   npm run build
   ```

3. **Clear Caches**
   ```bash
   php artisan config:cache
   php artisan route:cache
   ```

### Post-Deployment
- [ ] Verify migration ran
- [ ] Test API endpoints
- [ ] Test frontend UI
- [ ] Check logs for errors
- [ ] Monitor performance

---

## 🎯 Success Indicators

✅ **Database**: 10 new columns visible in `companies` table  
✅ **Backend**: API responses include new fields  
✅ **Frontend**: Form displays all new fields  
✅ **Validation**: Both sides rejecting invalid data  
✅ **User Experience**: Smooth editing workflow  

---

**Architecture Version:** 1.0.0  
**Last Updated:** October 14, 2025  
**Status:** Production Ready ✅

