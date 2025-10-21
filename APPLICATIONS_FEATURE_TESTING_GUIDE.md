# Job Applications Feature Testing Guide

## 🎯 **Feature Overview**
The job applications feature allows company admins to view applications for their posted jobs, including worker profile information and navigation to full worker profiles.

## 🔧 **Setup Requirements**

### 1. **Backend Server**
```bash
php artisan serve
```
Server should be running on `http://localhost:8000`

### 2. **Frontend Server**
```bash
cd frontend
npm start
```
Frontend should be running on `http://localhost:4200`

## 👤 **Authentication Requirements**

The applications feature requires **company admin authentication**:

### **Required User Role:**
- `company_admin`
- `hr_company` 
- `super_admin`

### **Required Permissions:**
- `applications:view-company`

## 🧪 **Testing Steps**

### **Step 1: Login as Company Admin**
1. Navigate to `http://localhost:4200/company/auth/login`
2. Login with company admin credentials:
   - **Email:** `company1@example.com`
   - **Password:** (check database or use default)

### **Step 2: Navigate to Job Details**
1. Go to `http://localhost:4200/company/jobs`
2. Click on any job to view details
3. Or directly navigate to: `http://localhost:4200/company/jobs/view/36`

### **Step 3: View Applications**
1. On the job details page, click **"View Applications"** button
2. The applications section should load and display:
   - Application cards with worker profiles
   - Worker photos, names, and professions
   - Application status and timeline
   - Skills and cover letter previews

### **Step 4: Navigate to Worker Profile**
1. Click on any application card
2. Should navigate to: `http://localhost:4200/company/workers/view/{worker_id}`

## 🐛 **Troubleshooting**

### **Error: 401 Unauthorized**
- **Cause:** User not authenticated or wrong role
- **Solution:** Login as company admin

### **Error: 403 Forbidden**
- **Cause:** User doesn't have required permissions
- **Solution:** Check user has `applications:view-company` permission

### **Error: 404 Not Found**
- **Cause:** Job doesn't exist or no applications
- **Solution:** Verify job ID exists and has applications

### **Error: Network Error**
- **Cause:** Backend server not running
- **Solution:** Start Laravel server with `php artisan serve`

## 📊 **Test Data**

### **Available Test Jobs:**
- Job ID 36: "Laravel Developer 8" (has 2 applications)
- Job ID 1-43: Various other jobs

### **Available Test Users:**
- Company Admin: `company1@example.com` (ID: 2)
- Other company admins available in database

## 🔍 **API Endpoints**

### **Get Job Applications:**
```
GET /api/v1/applications/job/{jobId}
Authorization: Bearer {jwt_token}
```

### **Response Format:**
```json
{
  "success": true,
  "data": {
    "applications": [
      {
        "id": 125,
        "job_id": 36,
        "worker_id": 34,
        "status": "under_review",
        "formatted_status": "Under Review",
        "worker_profile": {
          "id": 1,
          "first_name": "John",
          "last_name": "Doe",
          "profession": "Developer",
          "experience": 5,
          "skills": ["PHP", "Laravel", "JavaScript"]
        }
      }
    ],
    "job_id": 36,
    "count": 2
  },
  "message": "Job applications retrieved successfully"
}
```

## ✅ **Expected Behavior**

1. **Authentication Check:** Shows warning if not logged in as company admin
2. **Loading State:** Shows skeleton loading while fetching applications
3. **Empty State:** Shows friendly message if no applications exist
4. **Application Cards:** Display worker profiles with hover effects
5. **Navigation:** Clicking cards navigates to worker profile page
6. **Error Handling:** Shows appropriate error messages for different scenarios

## 🎨 **UI Features**

- **Responsive Design:** Works on desktop and mobile
- **Modern Cards:** Beautiful application cards with hover effects
- **Status Tags:** Color-coded application status indicators
- **Profile Photos:** Worker profile photos with fallback initials
- **Skills Display:** Key skills shown as tags
- **Timeline:** Application dates and status updates
- **Cover Letter:** Preview of cover letter content

## 🚀 **Success Criteria**

- ✅ Company admin can view applications for their jobs
- ✅ Application cards display worker profile information
- ✅ Clicking cards navigates to worker profile
- ✅ Proper error handling for authentication issues
- ✅ Responsive design works on all devices
- ✅ Loading and empty states work correctly
