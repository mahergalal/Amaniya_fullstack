import { Injectable } from '@angular/core';

@Injectable({
  providedIn: 'root'
})
export class ViewTrackingService {
  private readonly STORAGE_KEY = 'viewed_jobs';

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
      console.error('Error reading viewed jobs from localStorage:', error);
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
      console.error('Error saving viewed jobs to localStorage:', error);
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
}
