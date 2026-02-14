import { Injectable, inject, signal, Injector, PLATFORM_ID } from '@angular/core';
import { Router } from '@angular/router';
import { isPlatformBrowser } from '@angular/common';
import { Observable, tap, finalize, BehaviorSubject, throwError, of, timer, switchMap, catchError, map } from 'rxjs';
import { ApiService } from './api.service';
import { User, AuthResponse, LoginRequest, RegisterRequest, UserRole } from '../models';
import { environment } from '../../../environments/environment';

@Injectable({
  providedIn: 'root',
})
export class AuthService {
  private apiService = inject(ApiService);
  private router = inject(Router);
  private injector = inject(Injector);
  private platformId = inject(PLATFORM_ID);

  // Signals for reactive state management
  currentUser = signal<User | null>(null);
  isAuthenticated = signal<boolean>(false);
  isLoading = signal<boolean>(false);

  private readonly TOKEN_KEY = 'auth_token';
  private readonly USER_KEY = 'current_user';
  
  // Token refresh management
  private refreshTokenInProgress = false;
  private refreshTokenSubject = new BehaviorSubject<string | null>(null);
  private refreshTokenObservable: Observable<string> | null = null;
  private tokenRefreshTimer: any = null;
  private readonly TOKEN_REFRESH_THRESHOLD = 5 * 60 * 1000; // Refresh 5 minutes before expiry
  private readonly TOKEN_CHECK_INTERVAL = 60 * 1000; // Check every minute

  constructor() {
    this.loadUserFromStorage();
    this.startTokenRefreshMonitoring();
  }

  /**
   * Load user from localStorage on app initialization (SSR compatible)
   */
  private loadUserFromStorage(): void {
    if (!isPlatformBrowser(this.platformId)) {
      return;
    }
    const token = this.getToken();
    const userStr = localStorage.getItem(this.USER_KEY);

    if (token && userStr) {
      try {
        const storedData = JSON.parse(userStr);

        // Handle both old format (full response with user property) and new format (user object)
        // If the stored data has a 'user' property, extract it
        const user = storedData.user || storedData;

        // Validate that user has required properties
        if (user && user.id && user.email && user.role) {
          this.currentUser.set(user);
          this.isAuthenticated.set(true);
        } else {
          // Invalid user data - but don't clear auth
          // Try to refresh user data from server instead
          // console.warn('AuthService: Invalid user data in storage, will refresh from server');
          // Keep user logged in and let getCurrentUser() refresh the data
        }
      } catch (error) {
        // Error parsing user data - but don't clear auth
        // Try to refresh user data from server instead
        // console.error('AuthService: Error parsing user data from storage:', error);
        // Keep user logged in and let getCurrentUser() refresh the data
      }
    }
  }

  /**
   * Login user
   */
  login(credentials: LoginRequest): Observable<AuthResponse> {
    this.isLoading.set(true);

    return this.apiService.post<AuthResponse>('/auth/login', credentials).pipe(
      tap((response: any) => {
        if (response.data && response.data.user && response.data.token) {
          this.setAuth(response.data.user, response.data.token);
          this.navigateToDashboard(response.data.user);
        } else {
          // console.error('AuthService: Login failed - invalid response structure:', response);
        }
        this.isLoading.set(false);
      }),
      tap({
        error: (error) => {
          this.isLoading.set(false);
          // console.error('AuthService: Login error:', error);
        },
      })
    );
  }

  /**
   * Register new user
   */
  register(userData: RegisterRequest): Observable<AuthResponse> {
    this.isLoading.set(true);

    return this.apiService.post<AuthResponse>('/auth/register', userData).pipe(
      tap((response: any) => {
        if (response.success) {
          this.setAuth(response.data.user, response.data.token);
          this.navigateToDashboard(response.data.user);
        }
        this.isLoading.set(false);
      }),
      finalize(() => this.isLoading.set(false))
    );
  }

  /**
   * Multi-step registration for workers
   */
  multiStepRegister(userData: any): Observable<AuthResponse> {
    this.isLoading.set(true);

    return this.apiService.post<AuthResponse>('/auth/register/multi-step', userData).pipe(
      tap((response: any) => {
        // Backend returns { data: { user, token, token_type, expires_in }, message }
        if (response.data && response.data.user && response.data.token) {
          this.setAuth(response.data.user, response.data.token);
          this.navigateToDashboard(response.data.user);
        }
        this.isLoading.set(false);
      }),
      finalize(() => this.isLoading.set(false))
    );
  }

  /**
   * Check if an email is available for registration (not already taken).
   * Used for real-time validation on worker and company registration forms.
   */
  checkEmailAvailable(email: string): Observable<{ available: boolean }> {
    if (!email || !email.includes('@')) {
      return of({ available: true });
    }
    return this.apiService.get<{ available: boolean }>('/auth/check-email', { email }).pipe(
      map(res => ({ available: (res as any)?.data?.available ?? true }))
    );
  }

  /**
   * Logout user - clears session and all stored data
   */
  logout(): Observable<any> {
    // Call backend to invalidate token first (best effort)
    return this.apiService.post('/auth/logout', {}).pipe(
      tap({
        next: () => {},
        error: (error) => {
          // Continue with frontend logout even if backend fails
          // if (!environment.production) {
          //   console.warn('AuthService: Backend logout failed, continuing with frontend logout:', error);
          // }
        },
        finalize: () => {
          // Always clear auth data on frontend, regardless of backend response
          this.clearAuth();
        },
      })
    );
  }

  /**
   * Get current user profile
   */
  getCurrentUser(): Observable<any> {
    return this.apiService.get('/auth/me').pipe(
      tap((response: any) => {
        if (response.success && response.data) {
          // The /auth/me endpoint returns { user: {...}, profile_type: 'worker', ... }
          // Extract the user object from the response
          const user = response.data.user || response.data;
          this.currentUser.set(user);
          if (isPlatformBrowser(this.platformId)) {
            localStorage.setItem(this.USER_KEY, JSON.stringify(user));
          }
        }
      })
    );
  }

  /**
   * Set authentication data
   */
  private setAuth(user: User, token: string): void {
    this.currentUser.set(user);
    this.isAuthenticated.set(true);

    // Store auth data (SSR compatible)
    if (isPlatformBrowser(this.platformId)) {
      localStorage.setItem(this.TOKEN_KEY, token);
      localStorage.setItem(this.USER_KEY, JSON.stringify(user));
      // Store login timestamp to help connectivity service reset failure counter
      localStorage.setItem('last_login_time', Date.now().toString());
    }

    // Start inactivity monitoring after successful login
    this.startInactivityMonitoring();
  }

  /**
   * Start inactivity monitoring
   */
  private startInactivityMonitoring(): void {
    // Use setTimeout to avoid circular dependency issues during initialization
    setTimeout(() => {
      try {
        import('./inactivity.service').then(({ InactivityService }) => {
          const inactivityService = this.injector.get(InactivityService);
          inactivityService.startMonitoring();
        });
      } catch (error) {
        // console.error('AuthService: Failed to start inactivity monitoring:', error);
      }
    }, 0);
  }

  /**
   * Clear authentication data and session
   */
  public clearAuth(): void {
    // Clear signals
    this.currentUser.set(null);
    this.isAuthenticated.set(false);

    // Stop token refresh monitoring
    this.stopTokenRefreshMonitoring();

    // Stop inactivity monitoring first
    try {
      import('./inactivity.service').then(({ InactivityService }) => {
        const inactivityService = this.injector.get(InactivityService);
        inactivityService.stopMonitoring();
      });
    } catch (error) {
      // console.error('AuthService: Failed to stop inactivity monitoring:', error);
    }

    // Clear all authentication-related localStorage items (SSR compatible)
    if (isPlatformBrowser(this.platformId)) {
      localStorage.removeItem(this.TOKEN_KEY);
      localStorage.removeItem(this.USER_KEY);
      localStorage.removeItem('last_login_time');
      localStorage.removeItem('last_activity_time');

      // Clear any other session-related data
      // Note: We keep theme preference and other non-sensitive settings
      const itemsToRemove = [];
      for (let i = 0; i < localStorage.length; i++) {
        const key = localStorage.key(i);
        if (
          key &&
          (key.startsWith('auth_') ||
            key.startsWith('user_') ||
            key.startsWith('token_') ||
            key.startsWith('session_') ||
            key === 'current_user' ||
            key === 'last_activity_time' ||
            key === 'last_login_time')
        ) {
          itemsToRemove.push(key);
        }
      }

      // Remove collected items
      itemsToRemove.forEach((key) => localStorage.removeItem(key));
    }
  }

  /**
   * Get stored token with expiration validation (SSR compatible)
   */
  getToken(): string | null {
    if (!isPlatformBrowser(this.platformId)) {
      return null;
    }
    const token = localStorage.getItem(this.TOKEN_KEY);

    if (!token) {
      return null;
    }

    // Validate token expiration
    try {
      const payload = JSON.parse(atob(token.split('.')[1]));

      // Check if token has expired
      if (payload.exp && payload.exp * 1000 < Date.now()) {
        // Token expired - always return token so refresh can be attempted
        // Don't clear auth - keep user logged in and let refresh handle it
        return token; // Return expired token so interceptor can attempt refresh
      }

      return token;
    } catch (error) {
      // Invalid token format - but don't clear auth
      // Return null but keep user logged in (refresh might fix it)
      // console.error('AuthService: Invalid token format');
      return null;
    }
  }

  /**
   * Get token expiration time in milliseconds
   */
  private getTokenExpirationTime(token: string): number | null {
    try {
      const payload = JSON.parse(atob(token.split('.')[1]));
      return payload.exp ? payload.exp * 1000 : null;
    } catch {
      return null;
    }
  }

  /**
   * Check if token is expired or about to expire
   */
  private isTokenExpiringSoon(token: string): boolean {
    const expirationTime = this.getTokenExpirationTime(token);
    if (!expirationTime) {
      return true; // Treat invalid token as expiring
    }
    const timeUntilExpiry = expirationTime - Date.now();
    return timeUntilExpiry < this.TOKEN_REFRESH_THRESHOLD;
  }

  /**
   * Refresh authentication token
   * Returns an observable that will emit the new token when refresh completes
   * If refresh is already in progress, returns the same observable to prevent concurrent refreshes
   */
  refreshToken(): Observable<string> {
    // If refresh is already in progress, return the existing observable
    if (this.refreshTokenInProgress && this.refreshTokenObservable) {
      return this.refreshTokenObservable;
    }

    this.refreshTokenInProgress = true;
    this.refreshTokenSubject.next(null);

    // Create the refresh observable
    this.refreshTokenObservable = this.apiService.post<{ token: string; token_type: string; expires_in: number }>('/auth/refresh', {}).pipe(
      switchMap((response: any) => {
        const newToken = response.data?.token || response.token;
        if (newToken) {
          // Update token in storage
          if (isPlatformBrowser(this.platformId)) {
            localStorage.setItem(this.TOKEN_KEY, newToken);
          }
          this.refreshTokenSubject.next(newToken);
          this.refreshTokenInProgress = false;
          this.refreshTokenObservable = null;
          
          // Restart monitoring with new token
          this.startTokenRefreshMonitoring();
          
          return of(newToken);
        } else {
          throw new Error('No token in refresh response');
        }
      }),
      catchError((error) => {
        this.refreshTokenInProgress = false;
        this.refreshTokenObservable = null;
        this.refreshTokenSubject.next(null);
        
        // If refresh fails, don't clear auth - keep user logged in
        // The error will be handled by the caller, but user stays authenticated
        // This allows retry on next request or inactivity timeout
        return throwError(() => error);
      })
    );

    return this.refreshTokenObservable;
  }

  /**
   * Start monitoring token expiration and refresh proactively
   */
  private startTokenRefreshMonitoring(): void {
    if (!isPlatformBrowser(this.platformId)) {
      return;
    }

    // Clear existing timer
    if (this.tokenRefreshTimer) {
      clearInterval(this.tokenRefreshTimer);
      this.tokenRefreshTimer = null;
    }

    // Only monitor if user is authenticated
    if (!this.isAuthenticated()) {
      return;
    }

    // Check token expiration periodically
    this.tokenRefreshTimer = setInterval(() => {
      if (!this.isAuthenticated()) {
        this.stopTokenRefreshMonitoring();
        return;
      }

      const token = this.getToken();
      if (!token) {
        this.stopTokenRefreshMonitoring();
        return;
      }

      // Check if token is expiring soon
      if (this.isTokenExpiringSoon(token)) {
        // Proactively refresh token before it expires
        this.refreshToken().subscribe({
          next: () => {
            // Token refreshed successfully
          },
          error: () => {
            // Refresh failed - will be handled by error interceptor
            this.stopTokenRefreshMonitoring();
          }
        });
      }
    }, this.TOKEN_CHECK_INTERVAL);
  }

  /**
   * Stop token refresh monitoring
   */
  private stopTokenRefreshMonitoring(): void {
    if (this.tokenRefreshTimer) {
      clearInterval(this.tokenRefreshTimer);
      this.tokenRefreshTimer = null;
    }
  }

  /**
   * Get observable for token refresh (used by interceptors)
   * Returns an observable that emits the new token when refresh completes
   */
  getRefreshTokenObservable(): Observable<string> {
    // If refresh is in progress, return the refresh observable
    if (this.refreshTokenInProgress && this.refreshTokenObservable) {
      return this.refreshTokenObservable;
    }
    
    // Otherwise, return the subject's observable filtered to only emit non-null tokens
    return this.refreshTokenSubject.asObservable().pipe(
      switchMap(token => token ? of(token) : throwError(() => new Error('Token refresh failed')))
    );
  }

  /**
   * Check if user has specific role
   */
  hasRole(role: string): boolean {
    const user = this.currentUser();
    return user ? user.role === role : false;
  }

  /**
   * Navigate to appropriate dashboard based on role
   */
  private navigateToDashboard(user: User): void {
    switch (user.role) {
      case UserRole.SUPER_ADMIN:
        this.router.navigate(['/superadmin/dashboard']);
        break;
      case UserRole.COMPANY_ADMIN:
      case UserRole.HR_COMPANY:
        this.router.navigate(['/company/dashboard']);
        break;
      case UserRole.WORKER:
        this.router.navigate(['/worker/dashboard']);
        break;
      default:
        // if (!environment.production) {
        //   console.warn('Unknown user role:', user.role);
        // }
        this.router.navigate(['/']);
    }
  }

  /**
   * Initiate Google OAuth authentication
   * @param role User role for registration (defaults to 'worker')
   */
  loginWithGoogle(role: string = 'worker'): void {
    // Redirect to backend Google OAuth endpoint
    // The backend will handle the OAuth flow and redirect back
    window.location.href = `${environment.apiUrl}/auth/google?role=${role}`;
  }

  /**
   * Register with Google OAuth
   * @param role User role for registration (defaults to 'worker')
   */
  registerWithGoogle(role: string = 'worker'): void {
    // Redirect to backend Google OAuth endpoint
    // The backend will handle the OAuth flow and redirect back
    window.location.href = `${environment.apiUrl}/auth/google?role=${role}`;
  }

  requestPasswordReset(email: string): Observable<any> {
    return this.apiService.post('/auth/forgot-password/request', { email });
  }

  resetPasswordWithOtp(payload: {
    email: string;
    otp: string;
    password: string;
    password_confirmation: string;
  }): Observable<any> {
    return this.apiService.post('/auth/forgot-password/reset', {
      email: payload.email,
      otp: payload.otp,
      password: payload.password,
      password_confirmation: payload.password_confirmation,
    });
  }
}
