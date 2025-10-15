# 🚀 Quick Start: Enhanced Company Profile

## What's New?

Your company profile now includes comprehensive contact and location fields:

### ✨ New Fields Available
- **City** - Where your company is located
- **Country** - Choose from 100+ countries
- **Address** - Full street address
- **Postal/ZIP Code** - Mailing code
- **Contact Person** - Primary HR contact name
- **Designation** - Contact person's job title
- **Contact Number** - Phone number
- **Contact Email** - Direct email
- **Website URL** - Company website
- **Company Type** - Corporate, Startup, SME, etc.

---

## 🎯 How to Use (Frontend)

### 1. Access Company Profile

```
http://localhost:4200/company/profile
```

### 2. Edit Your Profile

1. Click **"Edit Profile"** button
2. Fill in the new fields
3. Click **"Save Changes"**

### 3. Field Guidelines

#### City
- Enter your company's city name
- Example: `Dubai`, `Riyadh`, `Abu Dhabi`

#### Country
- Select from dropdown
- Pre-loaded with 100+ countries
- Middle East countries listed first

#### Address
- Full street address
- Example: `Sheikh Zayed Road, Business Bay, Tower 1, Floor 15`

#### Postal Code
- ZIP or postal code
- Example: `12345`

#### Contact Person Name
- Full name of HR representative
- Example: `Ahmed Al-Rashid`

#### Designation
- Job title of contact person
- Example: `HR Manager`, `Recruitment Specialist`

#### Contact Phone
- Include country code
- Example: `+971501234567`

#### Contact Email
- Must be valid email format
- Example: `hr@yourcompany.com`

#### Website URL
- Must start with http:// or https://
- Example: `https://www.yourcompany.com`

#### Company Type
- Select from dropdown:
  - Corporate
  - Startup
  - Small & Medium Enterprise
  - Enterprise
  - Non-Profit
  - Government
  - Educational Institution

---

## 🔧 Testing the API

### Prerequisites
1. Laravel server running: `php artisan serve`
2. Valid JWT token from login

### Option 1: PowerShell Script (Windows)

```powershell
# 1. Edit the script
notepad test_company_endpoints.ps1

# 2. Replace YOUR_JWT_TOKEN_HERE with your actual token

# 3. Run the script
.\test_company_endpoints.ps1
```

### Option 2: Manual Testing with Postman

#### Get Company Profile
```http
GET http://localhost:8000/api/v1/me/company
Authorization: Bearer YOUR_TOKEN
```

#### Update Company Profile
```http
PUT http://localhost:8000/api/v1/me/company
Authorization: Bearer YOUR_TOKEN
Content-Type: application/json

{
  "city": "Dubai",
  "country": "uae",
  "address": "Sheikh Zayed Road",
  "postal_code": "12345",
  "contact_person_name": "Ahmed Al-Rashid",
  "contact_person_designation": "HR Manager",
  "contact_phone": "+971501234567",
  "contact_email": "hr@company.com",
  "website_url": "https://www.company.com",
  "company_type": "corporate"
}
```

---

## 📝 Country Codes Reference

### Gulf Countries
| Country | Code |
|---------|------|
| United Arab Emirates | `uae` |
| Saudi Arabia | `saudi_arabia` |
| Qatar | `qatar` |
| Kuwait | `kuwait` |
| Bahrain | `bahrain` |
| Oman | `oman` |

### Middle East
| Country | Code |
|---------|------|
| Lebanon | `lebanon` |
| Jordan | `jordan` |
| Egypt | `egypt` |
| Turkey | `turkey` |

### South Asia
| Country | Code |
|---------|------|
| India | `india` |
| Pakistan | `pakistan` |
| Bangladesh | `bangladesh` |
| Sri Lanka | `sri_lanka` |

### Major International
| Country | Code |
|---------|------|
| United States | `united_states` |
| United Kingdom | `united_kingdom` |
| Germany | `germany` |
| France | `france` |
| Singapore | `singapore` |

**📚 Full list:** See `frontend/src/app/core/models/company-enums.ts`

---

## 🎨 Company Type Reference

| Type | Description |
|------|-------------|
| `corporate` | Traditional corporate organization |
| `startup` | Early-stage startup company |
| `sme` | Small & Medium Enterprise |
| `enterprise` | Large enterprise organization |
| `non_profit` | Non-profit organization |
| `government` | Government institution |
| `educational` | Educational institution |

---

## ✅ Validation Rules

### Required Fields
- Company Name (minimum 2 characters)

### Optional but Recommended
- All contact fields
- Location details
- Company type

### Format Requirements
- **Email:** Must be valid email format
- **URL:** Must start with http:// or https://
- **Phone:** No strict format, but include country code
- **Postal Code:** Max 20 characters
- **Address:** Max 1000 characters

### Field Lengths
| Field | Max Length |
|-------|------------|
| City | 255 characters |
| Address | 1000 characters |
| Postal Code | 20 characters |
| Contact Name | 255 characters |
| Designation | 255 characters |
| Phone | 50 characters |
| Email | 255 characters |
| Website | 255 characters |

---

## 🐛 Troubleshooting

### Issue: "Country not found" error
**Solution:** Make sure you're using the country code (lowercase), not the label
- ✅ Correct: `uae`
- ❌ Wrong: `United Arab Emirates`

### Issue: "Invalid URL" error
**Solution:** Include the protocol in your URL
- ✅ Correct: `https://www.company.com`
- ❌ Wrong: `www.company.com`

### Issue: Form not saving
**Solution:** Check browser console (F12) for error messages

### Issue: Fields not showing
**Solution:** 
1. Make sure migration ran: `php artisan migrate`
2. Clear browser cache
3. Rebuild frontend: `cd frontend && npm run build`

---

## 🔍 Database Verification

Check if fields exist in your database:

```sql
-- Show all columns in companies table
DESCRIBE companies;

-- Or view data
SELECT 
  name,
  city,
  country,
  contact_person_name,
  contact_email,
  company_type
FROM companies;
```

---

## 📱 Example Workflow

### Complete Company Profile Setup

1. **Login as Company Admin**
   ```
   http://localhost:4200/login
   ```

2. **Navigate to Profile**
   ```
   http://localhost:4200/company/profile
   ```

3. **Click Edit Profile**

4. **Fill Basic Information**
   - Company Name: `Tech Innovations Ltd`
   - Company Type: `Corporate`
   - Industry: `Information Technology`
   - Description: `We provide innovative tech solutions...`

5. **Fill Location Details**
   - City: `Dubai`
   - Country: `United Arab Emirates`
   - Address: `Sheikh Zayed Road, Business Bay, Tower 1`
   - Postal Code: `12345`

6. **Fill Contact Information**
   - Contact Person: `Ahmed Al-Rashid`
   - Designation: `HR Manager`
   - Phone: `+971501234567`
   - Email: `hr@techinnovations.com`
   - Website: `https://www.techinnovations.com`

7. **Save Changes**
   - Click "Save Changes" button
   - Wait for success message
   - Verify data is displayed correctly

8. **Test Logo Upload** (Optional)
   - Click "Change Logo"
   - Select image file
   - Verify logo updates

---

## 🎯 Best Practices

### For Companies
1. ✅ Fill all contact fields for better visibility
2. ✅ Use professional email addresses
3. ✅ Include country code in phone numbers
4. ✅ Keep website URL up to date
5. ✅ Use accurate location information

### For Developers
1. ✅ Always validate data on both frontend and backend
2. ✅ Use enum values (not labels) when submitting data
3. ✅ Handle nullable fields gracefully
4. ✅ Test with real data before deployment
5. ✅ Keep enums synchronized between frontend and backend

---

## 🎉 You're All Set!

Your company profile system now has:
- ✅ 10 new database fields
- ✅ Complete validation
- ✅ Professional UI
- ✅ 100+ country support
- ✅ Full API integration

**Start using it now at:** http://localhost:4200/company/profile

---

**Need Help?**
- Check `COMPANY_PROFILE_ENHANCEMENT_COMPLETE.md` for detailed documentation
- Review API responses in browser DevTools (Network tab)
- Check Laravel logs: `storage/logs/laravel.log`

