# Comprehensive Profile Implementation

This document describes the implementation of comprehensive worker profile forms that match the Bayt.com profile structure.

## Overview

The profile system has been enhanced to support multiple sections similar to Bayt.com:

1. **Personal Information** - Basic user details
2. **Education Records** - Multiple education entries
3. **Work Experience** - Multiple work experience entries  
4. **Job Preferences** - Career preferences and desired positions

## Database Changes

### New Fields Added to `users` table:
- `first_name` (string, nullable)
- `last_name` (string, nullable)
- `birth_date` (date, nullable)
- `country_of_residence` (string, nullable)
- `gender` (string, nullable)
- `phone_number` (string, nullable)
- `phone_country_code` (string, nullable)

### New Fields Added to `worker_profiles` table:
- `education_records` (JSON, nullable) - Array of education records
- `work_experiences` (JSON, nullable) - Array of work experience records
- `desired_professional_level` (string, nullable)
- `desired_job_titles` (JSON, nullable) - Array of desired job titles
- `desired_countries` (JSON, nullable) - Array of desired countries
- `bio` (text, nullable)

## API Endpoints

### Personal Information
```
PUT /api/v1/worker-profiles/me/personal-information
```

**Request Body:**
```json
{
  "first_name": "John",
  "last_name": "Doe", 
  "birth_date": "1990-05-15",
  "country_of_residence": "United States",
  "nationality": "American",
  "gender": "male",
  "phone_number": "1234567890",
  "phone_country_code": "+1"
}
```

### Education Records
```
PUT /api/v1/worker-profiles/me/education
```

**Request Body:**
```json
{
  "education_records": [
    {
      "education_level": "bachelor",
      "university": "Harvard University",
      "major": "Computer Science", 
      "education_country": "United States",
      "graduation_date": "2020-06-15"
    },
    {
      "education_level": "masters",
      "university": "MIT",
      "major": "Software Engineering",
      "education_country": "United States", 
      "graduation_date": "2022-06-15"
    }
  ]
}
```

### Work Experience
```
PUT /api/v1/worker-profiles/me/work-experience
```

**Request Body:**
```json
{
  "work_experiences": [
    {
      "job_title": "Software Engineer",
      "company_name": "Tech Corp",
      "company_industry": "Technology",
      "job_location": "United States",
      "city": "San Francisco", 
      "start_date": "2020-01-01",
      "is_current_job": false,
      "end_date": "2022-12-31",
      "description": "Developed web applications using Laravel"
    },
    {
      "job_title": "Senior Software Engineer",
      "company_name": "Innovation Inc",
      "company_industry": "Technology",
      "job_location": "United States",
      "city": "New York",
      "start_date": "2023-01-01", 
      "is_current_job": true,
      "description": "Leading development of microservices architecture"
    }
  ]
}
```

### Job Preferences
```
PUT /api/v1/worker-profiles/me/job-preferences
```

**Request Body:**
```json
{
  "desired_professional_level": "mid_level",
  "desired_job_titles": ["Software Engineer", "Full Stack Developer"],
  "desired_countries": ["United States", "Canada"]
}
```

## Data Structure

### Education Records Array
Each education record contains:
- `education_level`: high_school, diploma, bachelor, masters, doctorate
- `university`: University name
- `major`: Field of study
- `education_country`: Country where education was obtained
- `graduation_date`: Date of graduation

### Work Experience Array
Each work experience contains:
- `job_title`: Job position title
- `company_name`: Company name
- `company_industry`: Industry sector
- `job_location`: Country of employment
- `city`: City of employment
- `start_date`: Employment start date
- `is_current_job`: Boolean indicating if currently employed
- `end_date`: Employment end date (required if not current job)
- `description`: Job description and achievements

### Job Preferences
- `desired_professional_level`: entry, junior, mid_level, senior, lead, executive
- `desired_job_titles`: Array of preferred job titles (max 5)
- `desired_countries`: Array of preferred countries (max 5)

## Validation Rules

### Personal Information
- All fields are required
- Names support Arabic and English characters
- Gender must be male or female
- Phone number format validation
- Country code format validation (+123)

### Education Records
- At least one education record required
- All fields in each record are required
- Graduation date cannot be in the future
- Education level must be valid enum value

### Work Experience
- At least one work experience required
- All fields except description are required
- Start date cannot be in the future
- End date required if not current job
- End date must be after start date

### Job Preferences
- All fields are required
- Professional level must be valid enum value
- Maximum 5 job titles and countries allowed
- At least one job title and country required

## Model Enhancements

### WorkerProfile Model
Added methods for managing arrays:
- `addEducationRecord(array $education)`
- `addWorkExperience(array $experience)`
- `removeEducationRecord(int $index)`
- `removeWorkExperience(int $index)`
- `getFullNameAttribute()`
- `getFormattedPhoneAttribute()`

### User Model
Enhanced to support personal information fields with proper casting for birth_date.

## Resource Updates

### WorkerProfileResource
Updated to include all new fields in API responses:
- Personal information from user table
- Education records array
- Work experience array
- Job preferences
- Enhanced profile completeness calculation

## Features

1. **Multi-language Support**: Names and text fields support Arabic and English
2. **Array Management**: Support for multiple education and experience records
3. **Flexible Work Experience**: Support for current and past positions
4. **Job Preferences**: Multiple desired titles and countries
5. **Profile Completeness**: Enhanced calculation including all new fields
6. **Backward Compatibility**: Legacy fields maintained for existing integrations

## Testing

Comprehensive test suite created covering:
- Personal information updates
- Education records management
- Work experience management
- Job preferences updates
- Validation error handling
- Profile retrieval with all fields

## Migration Commands

To apply the database changes:
```bash
php artisan migrate
```

This will run the following migrations:
- `2025_10_04_173322_add_comprehensive_profile_fields_to_worker_profiles_table`
- `2025_10_04_173724_add_personal_fields_to_users_table`

## Security

All endpoints require:
- Authentication (Bearer token)
- Worker role permissions
- Proper validation of all input data
- Authorization checks for profile ownership
