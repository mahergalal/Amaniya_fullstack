# 🌱 Company Contact Fields Seeder Guide

## Overview

A comprehensive seeder has been created to populate the new company contact and location fields with realistic data for existing companies in your database.

---

## 📦 What Was Created

### Seeder File
**`database/seeders/UpdateCompanyContactFieldsSeeder.php`**

This seeder updates all existing companies with:
- ✅ City
- ✅ Country (using enum values)
- ✅ Address
- ✅ Postal Code
- ✅ Contact Person Name
- ✅ Contact Person Designation
- ✅ Contact Phone
- ✅ Contact Email
- ✅ Website URL
- ✅ Company Type (using enum values)

---

## 🌍 Sample Data Included

The seeder includes 10 different location profiles covering major Gulf and Middle Eastern cities:

### 1. Dubai, UAE
- **Company Type:** Corporate
- **Contact:** Ahmed Al-Rashid (HR Manager)
- **Location:** Sheikh Zayed Road, Business Bay
- **Email:** hr@techcompany.ae

### 2. Riyadh, Saudi Arabia
- **Company Type:** Enterprise
- **Contact:** Sarah Al-Mahmoud (Talent Acquisition Specialist)
- **Location:** King Fahd Road, Al Olaya District
- **Email:** recruitment@company.sa

### 3. Doha, Qatar
- **Company Type:** Startup
- **Contact:** Mohammed Al-Thani (HR Director)
- **Location:** West Bay, Corniche Street
- **Email:** hr@startupqatar.qa

### 4. Abu Dhabi, UAE
- **Company Type:** Corporate
- **Contact:** Fatima Al-Kaabi (People Operations Manager)
- **Location:** Al Maryah Island
- **Email:** careers@corporation.ae

### 5. Kuwait City, Kuwait
- **Company Type:** SME
- **Contact:** Khalid Al-Sabah (Recruitment Manager)
- **Location:** Abdullah Al-Salem Street
- **Email:** jobs@sme-kuwait.kw

### 6. Manama, Bahrain
- **Company Type:** Enterprise
- **Contact:** Layla Al-Khalifa (Head of HR)
- **Location:** Diplomatic Area
- **Email:** hr@techbahrain.bh

### 7. Muscat, Oman
- **Company Type:** Corporate
- **Contact:** Ali Al-Busaidi (HR Coordinator)
- **Location:** Al Khuwair
- **Email:** contact@omantech.om

### 8. Cairo, Egypt
- **Company Type:** Corporate
- **Contact:** Yasmin Hassan (Recruitment Specialist)
- **Location:** Nile Corniche
- **Email:** hr@egyptcorp.eg

### 9. Beirut, Lebanon
- **Company Type:** Startup
- **Contact:** Rami Khoury (Talent Manager)
- **Location:** Solidere, Downtown
- **Email:** jobs@lebtech.lb

### 10. Amman, Jordan
- **Company Type:** SME
- **Contact:** Lina Abdullah (HR Manager)
- **Location:** Abdali Boulevard
- **Email:** careers@jordantech.jo

---

## 🚀 How to Run

### Option 1: Run Specific Seeder
```bash
php artisan db:seed --class=UpdateCompanyContactFieldsSeeder
```

### Option 2: Run All Seeders (includes this one)
```bash
php artisan db:seed
```

### Option 3: Fresh Migration with Seeding
```bash
# WARNING: This will drop all tables and recreate them
php artisan migrate:fresh --seed
```

---

## 📋 Prerequisites

Before running the seeder:

1. ✅ **Migration must be applied**
   ```bash
   php artisan migrate
   ```

2. ✅ **Companies must exist in database**
   - The seeder updates existing companies
   - If no companies exist, it will show a warning

3. ✅ **Enums must be available**
   - `CompanyType` enum
   - `Country` enum

---

## 🔄 How It Works

1. **Loads Sample Data** - 10 different company profiles with realistic Middle Eastern data

2. **Fetches Existing Companies** - Gets all companies from the database

3. **Cycles Through Data** - Assigns sample data to companies (cycling if more companies than samples)

4. **Updates Records** - Updates each company with new contact fields

5. **Shows Progress** - Displays detailed output for each updated company

---

## 📊 Output Example

When you run the seeder, you'll see:

```
🔄 Updating companies with new contact fields...

✅ Updated: Corwin Ltd
   📍 Location: Dubai, United Arab Emirates
   👤 Contact: Ahmed Al-Rashid (HR Manager)
   📧 Email: hr@techcompany.ae
   🌐 Website: https://www.techcompany.ae

✅ Updated: Douglas, Jaskolski and Larson
   📍 Location: Riyadh, Saudi Arabia
   👤 Contact: Sarah Al-Mahmoud (Talent Acquisition Specialist)
   📧 Email: recruitment@company.sa
   🌐 Website: https://www.company.sa

...

🎉 Successfully updated 6 companies with new contact fields!

📊 New fields added:
   • City
   • Country
   • Address
   • Postal Code
   • Contact Person Name
   • Contact Person Designation
   • Contact Phone
   • Contact Email
   • Website URL
   • Company Type
```

---

## ⚙️ Integration with DatabaseSeeder

The seeder is automatically called when running `php artisan db:seed`:

```php
// database/seeders/DatabaseSeeder.php

public function run(): void
{
    // First, set up roles and permissions
    $this->call(RolesAndPermissionsSeeder::class);

    // Create HR Company user account
    $this->call(HRCompanySeeder::class);

    // Update companies with new contact fields ← Added here
    $this->call(UpdateCompanyContactFieldsSeeder::class);

    // Then seed development data if in local environment
    if (app()->environment('local')) {
        $this->call(DevelopmentDataSeeder::class);
    }
}
```

---

## 🎯 Features

### Smart Data Assignment
- If you have 6 companies and 10 sample profiles, the first 6 profiles are used
- If you have 15 companies and 10 sample profiles, it cycles through (profile 1, 2, 3... 10, 1, 2, 3, 4, 5)

### Enum Integration
- Uses `Country` enum for proper country values
- Uses `CompanyType` enum for company types
- Ensures data consistency with validation rules

### Realistic Data
- Gulf region focus (UAE, Saudi Arabia, Qatar, Kuwait, Bahrain, Oman)
- Middle Eastern expansion (Egypt, Lebanon, Jordan)
- Proper phone formats with country codes
- Realistic email domains (.ae, .sa, .qa, etc.)
- Professional job titles common in the region

---

## 🔍 Verification

### Check Data in Database
```sql
SELECT 
    name,
    city,
    country,
    contact_person_name,
    contact_person_designation,
    contact_email,
    contact_phone,
    website_url,
    company_type
FROM companies;
```

### Check via API
```bash
# Get all companies with new fields
curl -X GET http://localhost:8000/api/v1/companies \
  -H "Accept: application/json"
```

### Check in Frontend
1. Start frontend: `cd frontend && npm start`
2. Navigate to: `http://localhost:4200/company/profile`
3. Verify all fields are populated

---

## 🛠️ Customization

### Add More Sample Data

Edit the `$companyData` array in the seeder:

```php
$companyData = [
    // ... existing entries ...
    [
        'city' => 'Your City',
        'country' => Country::YOUR_COUNTRY,
        'address' => 'Your Address',
        'postal_code' => '12345',
        'contact_person_name' => 'Name Here',
        'contact_person_designation' => 'Job Title',
        'contact_phone' => '+123456789',
        'contact_email' => 'email@example.com',
        'website_url' => 'https://example.com',
        'company_type' => CompanyType::CORPORATE,
    ],
];
```

### Modify for Specific Companies

Target specific companies by ID:

```php
$company = Company::find(1); // Get specific company
if ($company) {
    $company->update([
        'city' => 'Custom City',
        // ... other fields
    ]);
}
```

---

## 🐛 Troubleshooting

### Issue: "No companies found in database"
**Solution:** Create companies first
```bash
php artisan db:seed --class=DevelopmentDataSeeder
# or
php artisan tinker
>>> App\Domain\Entities\Company::factory()->count(5)->create()
```

### Issue: "Class not found"
**Solution:** Clear cache and autoload
```bash
composer dump-autoload
php artisan config:clear
php artisan cache:clear
```

### Issue: Enum errors
**Solution:** Make sure enums are properly defined
```bash
# Check if enums exist
ls app/Enums/CompanyType.php
ls app/Enums/Country.php
```

---

## 📚 Related Files

### Backend
- **Seeder:** `database/seeders/UpdateCompanyContactFieldsSeeder.php`
- **Migration:** `database/migrations/2025_10_14_230034_add_contact_fields_to_companies_table.php`
- **Model:** `app/Domain/Entities/Company.php`
- **Enums:** `app/Enums/CompanyType.php`, `app/Enums/Country.php`

### Database
- **Table:** `companies`
- **New Columns:** 10 columns added

---

## 🎯 Best Practices

### When to Run

1. **After Migration** - Always run after applying the migration
   ```bash
   php artisan migrate
   php artisan db:seed --class=UpdateCompanyContactFieldsSeeder
   ```

2. **On Fresh Install** - Part of the seeding process
   ```bash
   php artisan migrate:fresh --seed
   ```

3. **When Updating Existing Data** - Can be run multiple times safely
   - It will overwrite existing data
   - Use with caution on production

### Production Considerations

⚠️ **Warning:** This seeder overwrites existing data!

For production:
- **Don't run on live data** unless you want to overwrite
- Consider creating a separate seeder for new companies only
- Backup database before running
- Test on staging environment first

---

## ✅ Checklist

Before running seeder:
- [ ] Migration applied
- [ ] Companies exist in database
- [ ] Enums are available
- [ ] Database backup (if production)

After running seeder:
- [ ] Verify data in database
- [ ] Test API endpoints
- [ ] Check frontend UI
- [ ] Confirm enum values correct

---

## 🎉 Success!

Your company database now has:
- ✅ Realistic contact information
- ✅ Gulf region locations
- ✅ Professional designations
- ✅ Valid email addresses
- ✅ Working website URLs
- ✅ Proper phone formats
- ✅ Enum-based data

**Ready to use in your application!**

---

## 📞 Quick Commands Reference

```bash
# Run the seeder
php artisan db:seed --class=UpdateCompanyContactFieldsSeeder

# Run all seeders
php artisan db:seed

# Fresh migration with seeding
php artisan migrate:fresh --seed

# Check what will be seeded
php artisan db:seed --class=UpdateCompanyContactFieldsSeeder --pretend

# View seeder file
cat database/seeders/UpdateCompanyContactFieldsSeeder.php
```

---

**Created:** October 14, 2025  
**Status:** ✅ Tested and Working  
**Companies Updated:** 6 (in test run)

