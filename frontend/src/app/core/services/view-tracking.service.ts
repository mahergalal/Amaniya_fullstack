import { Injectable } from '@angular/core';

@Injectable({
  providedIn: 'root'
})
export class ViewTrackingService {
  private readonly STORAGE_KEY = 'viewed_jobs';
  private readonly PROFILE_STORAGE_KEY = 'viewed_profiles';

  /**
   * Check if a job has already been viewed by the current user
   */
  hasViewedJob(jobId: number): boolean {
    const viewedJobs = this.getViewedJobs();
    return viewedJobs.includes(jobId);
  }

  /**
   * Mark a job as viewed
   */
  markJobAsViewed(jobId: number): void {
    const viewedJobs = this.getViewedJobs();
    if (!viewedJobs.includes(jobId)) {
      viewedJobs.push(jobId);
      this.saveViewedJobs(viewedJobs);
    }
  }

  /**
   * Get all viewed job IDs from local storage
   */
  private getViewedJobs(): number[] {
    try {
      const stored = localStorage.getItem(this.STORAGE_KEY);
      return stored ? JSON.parse(stored) : [];
    } catch (error) {
      //console.error('Error reading viewed jobs from localStorage:', error);
      return [];
    }
  }

  /**
   * Save viewed job IDs to local storage
   */
  private saveViewedJobs(jobIds: number[]): void {
    try {
      localStorage.setItem(this.STORAGE_KEY, JSON.stringify(jobIds));
    } catch (error) {
    //  console.error('Error saving viewed jobs to localStorage:', error);
    }
  }

  /**
   * Clear all viewed jobs (useful for testing or user logout)
   */
  clearViewedJobs(): void {
    localStorage.removeItem(this.STORAGE_KEY);
  }

  /**
   * Get the count of viewed jobs
   */
  getViewedJobsCount(): number {
    return this.getViewedJobs().length;
  }

  /**
   * Check if a worker profile has already been viewed by the current user
   */
  hasViewedProfile(profileId: number): boolean {
    const viewedProfiles = this.getViewedProfiles();
    return viewedProfiles.includes(profileId);
  }

  /**
   * Mark a worker profile as viewed
   */
  markProfileAsViewed(profileId: number): void {
    const viewedProfiles = this.getViewedProfiles();
    if (!viewedProfiles.includes(profileId)) {
      viewedProfiles.push(profileId);
      this.saveViewedProfiles(viewedProfiles);
    }
  }

  /**
   * Get all viewed profile IDs from local storage
   */
  private getViewedProfiles(): number[] {
    try {
      const stored = localStorage.getItem(this.PROFILE_STORAGE_KEY);
      return stored ? JSON.parse(stored) : [];
    } catch (error) {
      //console.error('Error reading viewed profiles from localStorage:', error);
      return [];
    }
  }

  /**
   * Save viewed profile IDs to local storage
   */
  private saveViewedProfiles(profileIds: number[]): void {
    try {
      localStorage.setItem(this.PROFILE_STORAGE_KEY, JSON.stringify(profileIds));
    } catch (error) {
      //console.error('Error saving viewed profiles to localStorage:', error);
    }
  }

  /**
   * Clear all viewed profiles (useful for testing or user logout)
   */
  clearViewedProfiles(): void {
    localStorage.removeItem(this.PROFILE_STORAGE_KEY);
  }

  /**
   * Get the count of viewed profiles
   */
  getViewedProfilesCount(): number {
    return this.getViewedProfiles().length;
  }
}
