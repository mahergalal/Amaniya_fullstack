import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Router } from '@angular/router';
import { BehaviorSubject, Observable, of, fromEvent } from 'rxjs';
import { catchError, switchMap, tap, startWith } from 'rxjs/operators';
import { environment } from '../../../environments/environment';
import { AuthService } from './auth.service';

@Injectable({
  providedIn: 'root',
})
export class ConnectivityService {
  private http = inject(HttpClient);
  private authService = inject(AuthService);
  private router = inject(Router);
  private apiUrl = environment.apiUrl;

  // Observables to track connectivity
  private serverOnlineSubject = new BehaviorSubject<boolean>(true);
  private networkOnlineSubject = new BehaviorSubject<boolean>(navigator.onLine);
  private connectivityStatusSubject = new BehaviorSubject<{
    network: boolean;
    server: boolean;
    lastChecked: Date | null;
  }>({
    network: navigator.onLine,
    server: true,
    lastChecked: null,
  });

  public serverOnline$ = this.serverOnlineSubject.asObservable();
  public networkOnline$ = this.networkOnlineSubject.asObservable();
  public connectivityStatus$ = this.connectivityStatusSubject.asObservable();

  // Check interval (every 5 minutes when tab is visible - avoid console/network noise)
  private readonly CHECK_INTERVAL = 300000;
  private checkInterval?: number | ReturnType<typeof setInterval>;
  private visibilityListener?: () => void;

  // Track consecutive failures to avoid false positives
  private consecutiveFailures = 0;
  private readonly MAX_FAILURES = 3; // Only mark offline after 3 consecutive failures

  constructor() {
    // Start network monitoring immediately
    this.startNetworkMonitoring();

    // Check if user recently logged in and reset failure counter
    this.checkRecentLogin();

    // Only run health checks when the tab is visible (reduces console/network noise)
    if (typeof document !== 'undefined' && document.addEventListener) {
      this.visibilityListener = () => this.onVisibilityChange();
      document.addEventListener('visibilitychange', this.visibilityListener);
      if (document.visibilityState === 'visible') {
        setTimeout(() => this.startServerHealthCheck(), 5000);
      }
    } else {
      setTimeout(() => this.startServerHealthCheck(), 5000);
    }
  }

  private onVisibilityChange(): void {
    if (document.visibilityState === 'visible') {
      this.startServerHealthCheck();
    } else {
      this.stopHealthCheck();
    }
  }

  /**
   * Start network connectivity monitoring
   */
  private startNetworkMonitoring(): void {
    // Listen for online/offline events
    fromEvent(window, 'online').subscribe(() => {
      this.networkOnlineSubject.next(true);
      this.updateConnectivityStatus();
      this.handleNetworkRestored();
    });

    fromEvent(window, 'offline').subscribe(() => {
      this.networkOnlineSubject.next(false);
      this.updateConnectivityStatus();
      this.handleNetworkLost();
    });

    // Initial network status
    this.updateConnectivityStatus();
  }

  /**
   * Start periodic server health checks (only when tab is visible - reduces console/network noise)
   */
  private startServerHealthCheck(): void {
    // Check if we're in a browser environment
    if (typeof window === 'undefined') {
      return; // Skip in SSR or non-browser environments
    }

    this.stopHealthCheck();

    // Initial check with error handling
    this.checkServerHealth().subscribe({
      next: (isOnline) => {
        // Health check succeeded - already handled in the pipe
      },
      error: (error) => {
        // Silently handle errors - don't spam console
        // The catchError in the pipe will handle the offline state
      },
    });

    // Set up interval for periodic checks
    this.checkInterval = setInterval(() => {
      this.checkServerHealth().subscribe({
        next: () => {},
        error: () => {},
      });
    }, this.CHECK_INTERVAL);
  }

  /**
   * Check if server is online
   */
  private checkServerHealth(): Observable<boolean> {
    // Health endpoint is at /api/health (not /api/v1/health)
    const baseUrl = this.apiUrl.replace('/api/v1', '');
    const healthUrl = `${baseUrl}/api/health`;

    const headers = new HttpHeaders({
      Accept: 'application/json',
    });

    return this.http
      .get(healthUrl, {
        timeout: 15000, // 15 second timeout
        observe: 'response', // Get full response to better handle errors
        headers: headers,
      })
      .pipe(
        tap(() => {
          // Server is online - reset failure counter
          this.consecutiveFailures = 0;

          if (!this.serverOnlineSubject.value) {
            this.serverOnlineSubject.next(true);
            this.updateConnectivityStatus();
          }
        }),
        switchMap((response) => {
          // Check if response is successful (200-299)
          if (response.status >= 200 && response.status < 300) {
            return of(true);
          } else {
            throw new Error(`Health check returned status ${response.status}`);
          }
        }),
        catchError((error) => {
          // Increment failure counter
          this.consecutiveFailures++;

          // Only mark as offline after multiple consecutive failures to avoid false positives
          // Don't log errors for network timeouts or temporary failures
          if (this.consecutiveFailures >= this.MAX_FAILURES) {
            if (this.serverOnlineSubject.value) {
              // Only mark as offline if we're currently marked as online
              this.serverOnlineSubject.next(false);
              this.updateConnectivityStatus();
              this.handleServerOffline();
            }
          }

          return of(false);
        }),
      );
  }

  /**
   * Update connectivity status
   */
  private updateConnectivityStatus(): void {
    const status = {
      network: this.networkOnlineSubject.value,
      server: this.serverOnlineSubject.value,
      lastChecked: new Date(),
    };
    this.connectivityStatusSubject.next(status);
  }

  /**
   * Handle network connection lost
   */
  private handleNetworkLost(): void {
    this.showNetworkOfflineNotification();
  }

  /**
   * Handle network connection restored
   */
  private handleNetworkRestored(): void {
    this.showNetworkOnlineNotification();

    // Check server health when network is restored
    this.checkServerHealth().subscribe();
  }

  /**
   * Handle server offline scenario
   */
  private handleServerOffline(): void {
    // Don't clear auth - keep user logged in even when server is offline
    // User can continue using the app with cached data
    // When server comes back online, token refresh will work again
    // Clear any other application-specific data from localStorage (but keep auth)
    // this.clearApplicationData(); // Commented out to keep user logged in
    // Don't redirect - user stays on current page
    // this.router.navigate(['/']); // Commented out to keep user logged in
    // Show server offline notification (commented out for now)
    // Uncomment this line before publishing if you want to show the notification
    // this.showServerOfflineNotification();
  }

  /**
   * Clear application-specific data from localStorage
   */
  private clearApplicationData(): void {
    const keysToKeep = [
      'theme', // Keep theme preference
      'language', // Keep language preference
      'settings', // Keep user settings that don't depend on server
    ];

    const allKeys = Object.keys(localStorage);
    allKeys.forEach((key) => {
      if (!keysToKeep.includes(key)) {
        localStorage.removeItem(key);
      }
    });
  }

  /**
   * Show network offline notification to user
   */
  private showNetworkOfflineNotification(): void {
    // This will be handled by the connectivity status component
  }

  /**
   * Show network online notification to user
   */
  private showNetworkOnlineNotification(): void {
    // This will be handled by the connectivity status component
  }

  /**
   * Show server offline notification to user
   */
  private showServerOfflineNotification(): void {
    // This will be handled by the connectivity status component
  }

  /**
   * Manually check server connectivity
   */
  public checkConnectivity(): Observable<boolean> {
    return this.checkServerHealth();
  }

  /**
   * Get current server status
   */
  public isServerOnline(): boolean {
    return this.serverOnlineSubject.value;
  }

  /**
   * Get current network status
   */
  public isNetworkOnline(): boolean {
    return this.networkOnlineSubject.value;
  }

  /**
   * Get current connectivity status
   */
  public getConnectivityStatus(): { network: boolean; server: boolean; lastChecked: Date | null } {
    return this.connectivityStatusSubject.value;
  }

  /**
   * Stop health checks (useful for cleanup)
   */
  public stopHealthCheck(): void {
    if (this.checkInterval) {
      clearInterval(this.checkInterval);
      this.checkInterval = undefined;
    }
  }

  /**
   * Restart health checks
   */
  public restartHealthCheck(): void {
    this.stopHealthCheck();
    this.startServerHealthCheck();
  }

  /**
   * Simulate network offline for testing
   */
  public simulateNetworkOffline(): void {
    this.networkOnlineSubject.next(false);
    this.updateConnectivityStatus();
    this.handleNetworkLost();
  }

  /**
   * Simulate network online for testing
   */
  public simulateNetworkOnline(): void {
    this.networkOnlineSubject.next(true);
    this.updateConnectivityStatus();
    this.handleNetworkRestored();
  }

  /**
   * Simulate server offline for testing
   */
  public simulateServerOffline(): void {
    this.serverOnlineSubject.next(false);
    this.updateConnectivityStatus();
    this.handleServerOffline();
  }

  /**
   * Simulate server online for testing
   */
  public simulateServerOnline(): void {
    this.serverOnlineSubject.next(true);
    this.updateConnectivityStatus();
  }

  /**
   * Check if user recently logged in and reset failure counter
   */
  private checkRecentLogin(): void {
    const lastLoginTime = localStorage.getItem('last_login_time');
    if (lastLoginTime) {
      const loginTime = parseInt(lastLoginTime);
      const now = Date.now();
      const timeDiff = now - loginTime;

      // If user logged in within the last 5 minutes, reset failure counter
      if (timeDiff < 5 * 60 * 1000) {
        // 5 minutes
        this.consecutiveFailures = 0;
      }
    }
  }

  /**
   * Reset failure counter (call when user logs in successfully)
   */
  public resetFailureCounter(): void {
    this.consecutiveFailures = 0;
  }
}
