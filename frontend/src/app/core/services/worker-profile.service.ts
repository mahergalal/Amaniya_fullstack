import { Injectable, inject, signal } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { WorkerProfile, ApiResponse } from '../models';

@Injectable({
  providedIn: 'root'
})
export class WorkerProfileService {
  private apiService = inject(ApiService);

  // Signals for reactive state
  profile = signal<WorkerProfile | null>(null);
  isLoading = signal<boolean>(false);

  /**
   * Get all worker profiles (for company search)
   */
  getWorkerProfiles(params?: any): Observable<ApiResponse<WorkerProfile[]>> {
    return this.apiService.get<WorkerProfile[]>('/worker-profiles', params);
  }

  /**
   * Get single worker profile by ID
   */
  getWorkerProfile(id: number): Observable<ApiResponse<WorkerProfile>> {
    return this.apiService.get<WorkerProfile>(`/worker-profiles/${id}`);
  }

  /**
   * Get my worker profile
   */
  getMyProfile(): Observable<ApiResponse<WorkerProfile>> {
    this.isLoading.set(true);
    return this.apiService.get<WorkerProfile>('/worker/me');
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
    return this.apiService.post<any>('/worker/me/skills/remove', { skill });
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
   * Get matching jobs for my profile
   */
  getMatchingJobs(): Observable<ApiResponse<any>> {
    return this.apiService.get<any>('/worker/me/matching-jobs');
  }
}

