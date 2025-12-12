# Subscription Restrictions Implementation Plan

## Requirements Summary

1. **Restrict unsubscribed companies from:**
   - WhatsApp actions on worker pages (tawteen, workers, freelancers, professionals)
   - View Profile actions on worker pages
   - Viewing job applications on job details page

2. **Subscription plan changes:**
   - When job posting toggle is OFF, plans should be "Free" (unlimited job posts)
   - Hide "Job Posts Limit" field when toggle is OFF
   - Show "Job Posts Limit" when toggle is ON

3. **Two plan types for profile viewing:**
   - Plan 1: Can only see profiles of workers who applied to their posted jobs
   - Plan 2: Can see all worker profiles and get WhatsApp numbers

4. **Future-proofing for limitations**

## Implementation Steps

### Backend Changes
- [x] Add `profile_viewing_type` to company_subscription_plans table
- [ ] Update CompanySubscriptionService to check subscription for WhatsApp/View Profile
- [ ] Add method to check if company can view specific worker profile (based on plan type)
- [ ] Add method to check if company can view job applications
- [ ] Update middleware/controllers to enforce restrictions

### Frontend Changes
- [ ] Update worker pages to check subscription before showing WhatsApp/View Profile
- [ ] Update job view page to check subscription before showing applications
- [ ] Update plan form to conditionally show/hide Job Posts Limit
- [ ] Add profile viewing type selection to plan form
- [ ] Update subscription permission service to check profile viewing type

