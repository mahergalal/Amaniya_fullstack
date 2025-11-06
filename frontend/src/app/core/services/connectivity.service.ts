import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { BehaviorSubject, interval, Observable, of, fromEvent } from 'rxjs';
import { catchError, switchMap, tap, startWith } from 'rxjs/operators';
import { environment } from '../../../environments/environment';
import { AuthService } from './auth.service';

@Injectable({
  providedIn: 'root'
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
    lastChecked: null
  });

  public serverOnline$ = this.serverOnlineSubject.asObservable();
  public networkOnline$ = this.networkOnlineSubject.asObservable();
  public connectivityStatus$ = this.connectivityStatusSubject.asObservable();

  // Check interval (every 30 seconds)
  private readonly CHECK_INTERVAL = 30000;
  private checkInterval?: any;
  
  // Track consecutive failures to avoid false positives
  private consecutiveFailures = 0;
  private readonly MAX_FAILURES = 2; // Only logout after 2 consecutive failures

  constructor() {
    // Start network monitoring immediately
    this.startNetworkMonitoring();
    
    // Check if user recently logged in and reset failure counter
    this.checkRecentLogin();
    
    // Delay server health check to avoid false positives during page load
    setTimeout(() => {
      this.startServerHealthCheck();
    }, 2000); // 2 second delay
  }

  /**
   * Start network connectivity monitoring
   */
  private startNetworkMonitoring(): void {
    // Listen for online/offline events
    fromEvent(window, 'online').subscribe(() => {
      console.log('ConnectivityService: Network connection restored');
      this.networkOnlineSubject.next(true);
      this.updateConnectivityStatus();
      this.handleNetworkRestored();
    });

    fromEvent(window, 'offline').subscribe(() => {
      console.log('ConnectivityService: Network connection lost');
      this.networkOnlineSubject.next(false);
      this.updateConnectivityStatus();
      this.handleNetworkLost();
    });

    // Initial network status
    this.updateConnectivityStatus();
  }

  /**
   * Start periodic server health checks
   */
  private startServerHealthCheck(): void {
    // Initial check
    this.checkServerHealth().subscribe();

    // Set up interval for periodic checks
    this.checkInterval = setInterval(() => {
      this.checkServerHealth().subscribe();
    }, this.CHECK_INTERVAL);
  }

  /**
   * Check if server is online
   */
  private checkServerHealth(): Observable<boolean> {
    return this.http.get(`${this.apiUrl}/health`, { 
      timeout: 10000 // 10 second timeout
    }).pipe(
      tap(() => {
        // Server is online - reset failure counter
        this.consecutiveFailures = 0;
        
        if (!this.serverOnlineSubject.value) {
          console.log('ConnectivityService: Server is back online');
          this.serverOnlineSubject.next(true);
          this.updateConnectivityStatus();
        }
      }),
      switchMap(() => of(true)), // Convert to boolean Observable
      catchError((error) => {
        // Increment failure counter
        this.consecutiveFailures++;
        
        // Only log warnings if we're accumulating failures or if it's a significant change
        if (this.consecutiveFailures >= this.MAX_FAILURES || !this.serverOnlineSubject.value) {
          console.warn(`ConnectivityService: Server check failed (${this.consecutiveFailures}/${this.MAX_FAILURES})`);
        }
        
        // Only trigger logout after multiple consecutive failures
        if (this.consecutiveFailures >= this.MAX_FAILURES) {
          if (this.serverOnlineSubject.value) {
            console.warn('ConnectivityService: Server is offline after multiple failures - logging out user');
            this.serverOnlineSubject.next(false);
            this.updateConnectivityStatus();
            this.handleServerOffline();
          }
        }
        
        return of(false);
      })
    );
  }

  /**
   * Update connectivity status
   */
  private updateConnectivityStatus(): void {
    const status = {
      network: this.networkOnlineSubject.value,
      server: this.serverOnlineSubject.value,
      lastChecked: new Date()
    };
    this.connectivityStatusSubject.next(status);
  }

  /**
   * Handle network connection lost
   */
  private handleNetworkLost(): void {
    console.log('ConnectivityService: Network connection lost');
    this.showNetworkOfflineNotification();
  }

  /**
   * Handle network connection restored
   */
  private handleNetworkRestored(): void {
    console.log('ConnectivityService: Network connection restored');
    this.showNetworkOnlineNotification();
    
    // Check server health when network is restored
    this.checkServerHealth().subscribe();
  }

  /**
   * Handle server offline scenario
   */
  private handleServerOffline(): void {
    console.log('ConnectivityService: Handling server offline - clearing local storage');
    
    // Clear all authentication data
    this.authService.clearAuth();
    
    // Clear any other application-specific data from localStorage
    this.clearApplicationData();
    
    // Redirect to home page when user gets logged out automatically
    this.router.navigate(['/']);
    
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
      'settings' // Keep user settings that don't depend on server
    ];

    const allKeys = Object.keys(localStorage);
    allKeys.forEach(key => {
      if (!keysToKeep.includes(key)) {
        localStorage.removeItem(key);
      }
    });

    console.log('ConnectivityService: Application data cleared from localStorage');
  }

  /**
   * Show network offline notification to user
   */
  private showNetworkOfflineNotification(): void {
    console.log('ConnectivityService: Network connection lost. Please check your internet connection.');
    // This will be handled by the connectivity status component
  }

  /**
   * Show network online notification to user
   */
  private showNetworkOnlineNotification(): void {
    console.log('ConnectivityService: Network connection restored.');
    // This will be handled by the connectivity status component
  }

  /**
   * Show server offline notification to user
   */
  private showServerOfflineNotification(): void {
    console.log('ConnectivityService: Server is offline. User data has been cleared for security.');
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
      if (timeDiff < 5 * 60 * 1000) { // 5 minutes
        this.consecutiveFailures = 0;
        console.log('ConnectivityService: Failure counter reset due to recent login');
      }
    }
  }

  /**
   * Reset failure counter (call when user logs in successfully)
   */
  public resetFailureCounter(): void {
    this.consecutiveFailures = 0;
    console.log('ConnectivityService: Failure counter reset');
  }
}
