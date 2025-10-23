import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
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

  constructor() {
    this.startServerHealthCheck();
    this.startNetworkMonitoring();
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
      timeout: 5000 // 5 second timeout
    }).pipe(
      tap(() => {
        // Server is online
        if (!this.serverOnlineSubject.value) {
          console.log('ConnectivityService: Server is back online');
          this.serverOnlineSubject.next(true);
          this.updateConnectivityStatus();
        }
      }),
      switchMap(() => of(true)), // Convert to boolean Observable
      catchError((error) => {
        // Server is offline or unreachable
        if (this.serverOnlineSubject.value) {
          console.warn('ConnectivityService: Server is offline or unreachable:', error);
          this.serverOnlineSubject.next(false);
          this.updateConnectivityStatus();
          this.handleServerOffline();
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
    
    // Show server offline notification
    this.showServerOfflineNotification();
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
}
