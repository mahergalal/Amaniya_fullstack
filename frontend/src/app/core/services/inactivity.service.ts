import { Injectable, inject, NgZone } from '@angular/core';
import { Router } from '@angular/router';
import { AuthService } from './auth.service';
import { fromEvent, merge, Subject, timer } from 'rxjs';
import { debounceTime, takeUntil } from 'rxjs/operators';

@Injectable({
  providedIn: 'root'
})
export class InactivityService {
  private authService = inject(AuthService);
  private router = inject(Router);
  private ngZone = inject(NgZone);
  
  private readonly INACTIVITY_TIMEOUT = 10 * 60 * 1000; // 10 minutes in milliseconds
  private readonly WARNING_TIME = 2 * 60 * 1000; // Show warning 2 minutes before logout
  private readonly ACTIVITY_CHECK_KEY = 'last_activity_time';
  
  private inactivityTimer: any;
  private warningTimer: any;
  private destroy$ = new Subject<void>();
  private isMonitoring = false;
  
  // Observable for warning event (2 minutes before logout)
  private warningSubject = new Subject<number>();
  public warning$ = this.warningSubject.asObservable();
  
  constructor() {
    // Check for inactivity across tabs on storage change
    window.addEventListener('storage', (event) => {
      if (event.key === this.ACTIVITY_CHECK_KEY) {
        this.resetInactivityTimer();
      }
    });
    
    // Check if user was inactive when app initializes
    this.checkInactivityOnInit();
  }
  
  /**
   * Start monitoring user activity
   */
  startMonitoring(): void {
    if (this.isMonitoring || !this.authService.isAuthenticated()) {
      return;
    }
    
    this.isMonitoring = true;
    this.updateLastActivity();
    
    // Run outside Angular zone for better performance
    this.ngZone.runOutsideAngular(() => {
      // Monitor various user activities
      const activityEvents$ = merge(
        fromEvent(document, 'mousedown'),
        fromEvent(document, 'keydown'),
        fromEvent(document, 'touchstart'),
        fromEvent(document, 'scroll'),
        fromEvent(document, 'mousemove'),
        fromEvent(window, 'focus')
      ).pipe(
        debounceTime(1000), // Debounce to avoid excessive updates
        takeUntil(this.destroy$)
      );
      
      activityEvents$.subscribe(() => {
        this.ngZone.run(() => {
          this.updateLastActivity();
          this.resetInactivityTimer();
        });
      });
    });
    
    // Start the inactivity timer
    this.resetInactivityTimer();
  }
  
  /**
   * Stop monitoring user activity and clear all data
   */
  stopMonitoring(): void {
    this.isMonitoring = false;
    this.clearTimers();
    this.destroy$.next();
    
    // Clear activity tracking from localStorage
    localStorage.removeItem(this.ACTIVITY_CHECK_KEY);
  }
  
  /**
   * Check if user was inactive when app initializes
   */
  private checkInactivityOnInit(): void {
    if (!this.authService.isAuthenticated()) {
      return;
    }
    
    const lastActivity = this.getLastActivity();
    const now = Date.now();
    const timeSinceLastActivity = now - lastActivity;
    
    if (timeSinceLastActivity >= this.INACTIVITY_TIMEOUT) {
      // Attempt token refresh instead of immediate logout
      this.logoutDueToInactivity();
    } else {
      // Start monitoring with remaining time
      this.startMonitoring();
    }
  }
  
  /**
   * Update last activity timestamp
   */
  private updateLastActivity(): void {
    const now = Date.now().toString();
    localStorage.setItem(this.ACTIVITY_CHECK_KEY, now);
  }
  
  /**
   * Get last activity timestamp
   */
  private getLastActivity(): number {
    const stored = localStorage.getItem(this.ACTIVITY_CHECK_KEY);
    return stored ? parseInt(stored, 10) : Date.now();
  }
  
  /**
   * Reset inactivity timer
   */
  private resetInactivityTimer(): void {
    this.clearTimers();
    
    if (!this.authService.isAuthenticated()) {
      return;
    }
    
    // Set warning timer (8 minutes - 2 minutes before logout)
    this.warningTimer = setTimeout(() => {
      const remainingSeconds = 120; // 2 minutes
      this.warningSubject.next(remainingSeconds);
    }, this.INACTIVITY_TIMEOUT - this.WARNING_TIME);
    
    // Set logout timer (10 minutes)
    this.inactivityTimer = setTimeout(() => {
      this.logoutDueToInactivity();
    }, this.INACTIVITY_TIMEOUT);
  }
  
  /**
   * Clear all timers
   */
  private clearTimers(): void {
    if (this.inactivityTimer) {
      clearTimeout(this.inactivityTimer);
      this.inactivityTimer = null;
    }
    if (this.warningTimer) {
      clearTimeout(this.warningTimer);
      this.warningTimer = null;
    }
  }
  
  /**
   * Handle inactivity timeout - attempt token refresh first
   */
  private logoutDueToInactivity(): void {
    // First, attempt to refresh the token instead of logging out immediately
    // This keeps users logged in even after inactivity periods
    this.authService.refreshToken().subscribe({
      next: (newToken) => {
        // Token refreshed successfully - user stays logged in
        // Reset inactivity timer to continue monitoring
        this.updateLastActivity();
        this.resetInactivityTimer();
      },
      error: (error) => {
        // Token refresh failed - user must log in again
        this.stopMonitoring();
        
        // Clear auth data and logout
        this.authService.logout().subscribe({
          complete: () => {
            // Navigate to login with inactivity message
            this.router.navigate(['/auth/login'], {
              queryParams: { reason: 'inactivity' }
            });
          }
        });
      }
    });
  }
  
  /**
   * Manually reset the timer (useful when user explicitly interacts)
   */
  public resetTimer(): void {
    this.updateLastActivity();
    this.resetInactivityTimer();
  }
  
  /**
   * Get remaining time until logout (in milliseconds)
   */
  public getRemainingTime(): number {
    const lastActivity = this.getLastActivity();
    const now = Date.now();
    const elapsed = now - lastActivity;
    const remaining = this.INACTIVITY_TIMEOUT - elapsed;
    return Math.max(0, remaining);
  }
}

