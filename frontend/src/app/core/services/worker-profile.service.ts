import { Injectable, inject, signal } from '@angular/core';
import { Observable, tap, shareReplay, of } from 'rxjs';
import { ApiService } from './api.service';
import { ViewTrackingService } from './view-tracking.service';
import { WorkerProfile, ApiResponse } from '../models';

@Injectable({
  providedIn: 'root'
})
export class WorkerProfileService {
  private apiService = inject(ApiService);
  private viewTrackingService = inject(ViewTrackingService);

  // Signals for reactive state
  profile = signal<WorkerProfile | null>(null);
  isLoading = signal<boolean>(false);

  // Cache for search options (cached for 5 minutes)
  private searchOptionsCache$: Observable<ApiResponse<{nationalities: string[], locations: string[], professions: string[]}>> | null = null;
  private searchOptionsCacheTime: number = 0;
  private readonly CACHE_DURATION = 5 * 60 * 1000; // 5 minutes

  /**
   * Get all worker profiles (for company search)
   */
  getWorkerProfiles(params?: any): Observable<ApiResponse<WorkerProfile[]>> {
    return this.apiService.get<WorkerProfile[]>('/worker-profiles', params);
  }

  /**
   * Get search options for dropdowns (with caching)
   */
  getSearchOptions(): Observable<ApiResponse<{nationalities: string[], locations: string[], professions: string[]}>> {
    const now = Date.now();
    
    // Return cached data if still valid
    if (this.searchOptionsCache$ && (now - this.searchOptionsCacheTime) < this.CACHE_DURATION) {
      return this.searchOptionsCache$;
    }
    
    // Fetch new data and cache it
    this.searchOptionsCache$ = this.apiService.get<{nationalities: string[], locations: string[], professions: string[]}>('/worker-profiles/search-options').pipe(
      shareReplay(1)
    );
    this.searchOptionsCacheTime = now;
    
    return this.searchOptionsCache$;
  }

  /**
   * Get single worker profile by ID
   */
  getWorkerProfile(id: number): Observable<ApiResponse<WorkerProfile>> {
    return this.apiService.get<WorkerProfile>(`/worker-profiles/${id}`);
  }

  /**
   * Get single worker profile by ID (string version for route params)
   * Calls the RESTful show endpoint /worker-profiles/{id}
   * This will increment the view count on the backend if not already viewed
   */
  getWorkerProfileById(id: string): Observable<ApiResponse<WorkerProfile>> {
    const profileId = parseInt(id, 10);
    
    // Check if profile has already been viewed
    const alreadyViewed = this.viewTrackingService.hasViewedProfile(profileId);
    
    // Mark as viewed before making the API call (to prevent duplicate increments)
    if (!alreadyViewed) {
      this.viewTrackingService.markProfileAsViewed(profileId);
    }
    
    // The backend will increment the count, but only the first time should count
    // Note: We still make the API call to get the profile data
    return this.apiService.get<WorkerProfile>(`/worker-profiles/${id}`);
  }
  
  /**
   * Get worker profile by ID without incrementing view count
   * This can be used when the profile has already been viewed
   */
  getWorkerProfileByIdWithoutIncrement(id: string): Observable<ApiResponse<WorkerProfile>> {
    // Note: The backend currently always increments on show(), so this is just
    // a placeholder method that can be used if the backend is modified
    return this.apiService.get<WorkerProfile>(`/worker-profiles/${id}`);
  }

  /**
   * Get my worker profile
   */
  getMyProfile(): Observable<ApiResponse<WorkerProfile>> {
    this.isLoading.set(true);
    console.log('WorkerProfileService: Loading profile from /worker/me');
    return this.apiService.get<WorkerProfile>('/worker/me').pipe(
      tap((response: any) => {
        console.log('WorkerProfileService: Response from /worker/me:', response);
        if (response.data) {
          console.log('WorkerProfileService: Setting profile data:', response.data);
          this.profile.set(response.data);
        } else {
          console.log('WorkerProfileService: No profile data, loading user data instead');
          // If no worker profile exists, try to get user data and create a basic profile
          this.loadUserDataAndCreateProfile();
        }
        this.isLoading.set(false);
      }),
      tap({
        error: (error: any) => {
          // Handle errors - ensure loading state is cleared even on error
          console.log('WorkerProfileService: Error loading profile:', error);
          // For 404 errors (profile not found), this is expected for new users
          // Clear loading state so the form can display
          this.isLoading.set(false);
        }
      })
    );
  }

  /**
   * Load user data from /auth/me and create basic profile if worker profile doesn't exist
   */
  private loadUserDataAndCreateProfile(): void {
    console.log('WorkerProfileService: Loading user data from /auth/me');
    this.apiService.get<any>('/auth/me').subscribe({
      next: (response: any) => {
        console.log('WorkerProfileService: Response from /auth/me:', response);
        if (response.success && response.data) {
          // Create a basic profile from user data
          const basicProfile: WorkerProfile = {
            id: 0,
            user_id: response.data.id,
            first_name: response.data.first_name || response.data.name?.split(' ')[0] || '',
            last_name: response.data.last_name || response.data.name?.split(' ').slice(1).join(' ') || '',
            birth_date: response.data.birth_date,
            gender: response.data.gender,
            phone_number: response.data.phone_number,
            phone_country_code: response.data.phone_country_code,
            nationality: response.data.nationality,
            profession: response.data.profession,
            worker_type: response.data.worker_type,
            education: response.data.education,
            highest_education: response.data.highest_education,
            course: response.data.course,
            specialization: response.data.specialization,
            institute_location: response.data.institute_location,
            education_records: response.data.education_records || [],
            experience: response.data.experience || 0,
            work_experiences: response.data.work_experiences || [],
            work_experience: response.data.work_experience || [],
            skills: response.data.skills || [],
            keyskills: response.data.keyskills || [],
            interests: response.data.interests || [],
            desired_professional_level: response.data.desired_professional_level,
            desired_job_titles: response.data.desired_job_titles || [],
            desired_countries: response.data.desired_countries || [],
            bio: response.data.bio,
            cv_path: response.data.cv_path,
            cv_url: response.data.cv_url,
            profile_photo_path: response.data.profile_photo_path,
            profile_photo_url: response.data.profile_photo_url,
            cover_photo_path: response.data.cover_photo_path,
            created_at: response.data.created_at || new Date().toISOString(),
            updated_at: response.data.updated_at || new Date().toISOString(),
            full_name: response.data.full_name || response.data.name,
            experience_level: response.data.experience_level,
            user: {
              id: response.data.id,
              name: response.data.name,
              email: response.data.email,
              first_name: response.data.first_name,
              last_name: response.data.last_name,
              phone_number: response.data.phone_number,
              phone_country_code: response.data.phone_country_code,
              birth_date: response.data.birth_date,
              gender: response.data.gender,
              country_of_residence: response.data.country_of_residence
            }
          };
          console.log('WorkerProfileService: Created basic profile from user data:', basicProfile);
          this.profile.set(basicProfile);
        }
      },
      error: (error) => {
        console.error('WorkerProfileService: Error loading user data:', error);
        this.isLoading.set(false);
      }
    });
  }

  /**
   * Create worker profile
   */
  createProfile(profileData: Partial<WorkerProfile>): Observable<ApiResponse<WorkerProfile>> {
    return this.apiService.post<WorkerProfile>('/worker/me', profileData);
  }

  /**
   * Update my worker profile
   */
  updateMyProfile(profileData: Partial<WorkerProfile>): Observable<ApiResponse<WorkerProfile>> {
    return this.apiService.put<WorkerProfile>('/worker/me', profileData);
  }

  /**
   * Delete my worker profile
   */
  deleteMyProfile(): Observable<ApiResponse<void>> {
    return this.apiService.delete<void>('/worker/me');
  }

  /**
   * Upload CV
   */
  uploadCV(file: File): Observable<ApiResponse<any>> {
    const formData = new FormData();
    formData.append('cv', file);
    return this.apiService.post<any>('/worker/me/upload-cv', formData);
  }

  /**
   * Upload profile photo
   */
  uploadProfilePhoto(file: File): Observable<ApiResponse<any>> {
    const formData = new FormData();
    formData.append('profile_photo', file);
    return this.apiService.post<any>('/worker/me/upload-profile-photo', formData);
  }

  /**
   * Upload cover photo
   */
  uploadCoverPhoto(file: File): Observable<ApiResponse<any>> {
    const formData = new FormData();
    formData.append('cover_photo', file);
    return this.apiService.post<any>('/worker/me/upload-cover-photo', formData);
  }

  /**
   * Add skill to profile
   */
  addSkill(skill: string): Observable<ApiResponse<any>> {
    return this.apiService.post<any>('/worker/me/skills', { skill });
  }

  /**
   * Remove skill from profile
   */
  removeSkill(skill: string): Observable<ApiResponse<any>> {
    return this.apiService.delete<any>('/worker/me/skills', { skill });
  }

  /**
   * Update personal information
   */
  updatePersonalInformation(data: any): Observable<ApiResponse<WorkerProfile>> {
    return this.apiService.put<WorkerProfile>('/worker/me/personal-information', data);
  }

  /**
   * Update education
   */
  updateEducation(data: any): Observable<ApiResponse<WorkerProfile>> {
    return this.apiService.put<WorkerProfile>('/worker/me/education', data);
  }

  /**
   * Update work experience
   */
  updateWorkExperience(data: any): Observable<ApiResponse<WorkerProfile>> {
    return this.apiService.put<WorkerProfile>('/worker/me/work-experience', data);
  }

  /**
   * Update job preferences
   */
  updateJobPreferences(data: any): Observable<ApiResponse<WorkerProfile>> {
    return this.apiService.put<WorkerProfile>('/worker/me/job-preferences', data);
  }

  /**
   * Update profile summary (bio)
   */
  updateProfileSummary(data: any): Observable<ApiResponse<WorkerProfile>> {
    return this.apiService.put<WorkerProfile>('/worker/me/profile-summary', data);
  }

  /**
   * Get matching jobs for my profile
   */
  getMatchingJobs(): Observable<ApiResponse<any>> {
    return this.apiService.get<any>('/worker/me/matching-jobs');
  }
}

