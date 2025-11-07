import { Injectable, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, tap } from 'rxjs';
import { ApiService } from './api.service';
import { User, AuthResponse, LoginRequest, RegisterRequest, UserRole } from '../models';
import { environment } from '../../../environments/environment';

// Helper function for conditional logging
const log = (...args: any[]) => {
  if (!environment.production) {
    console.log(...args);
  }
};

@Injectable({
  providedIn: 'root'
})
export class AuthService {
  private apiService = inject(ApiService);
  private router = inject(Router);

  // Signals for reactive state management
  currentUser = signal<User | null>(null);
  isAuthenticated = signal<boolean>(false);
  isLoading = signal<boolean>(false);

  private readonly TOKEN_KEY = 'auth_token';
  private readonly USER_KEY = 'current_user';

  constructor() {
    this.loadUserFromStorage();
  }

  /**
   * Load user from localStorage on app initialization
   */
  private loadUserFromStorage(): void {
    const token = this.getToken();
    const userStr = localStorage.getItem(this.USER_KEY);
    
    log('AuthService: Loading user from storage. Token:', !!token, 'UserData:', !!userStr);
    
    if (token && userStr) {
      try {
        const storedData = JSON.parse(userStr);
        log('AuthService: Loaded data from storage:', storedData);
        
        // Handle both old format (full response with user property) and new format (user object)
        // If the stored data has a 'user' property, extract it
        const user = storedData.user || storedData;
        
        // Validate that user has required properties
        if (user && user.id && user.email && user.role) {
          log('AuthService: Setting user from storage:', user);
          this.currentUser.set(user);
          this.isAuthenticated.set(true);
        } else {
          console.warn('AuthService: Invalid user data in storage, clearing auth');
          this.clearAuth();
        }
      } catch (error) {
        console.error('AuthService: Error parsing user data from storage:', error);
        this.clearAuth();
        // Redirect to home page when user data is corrupted and gets cleared
        this.router.navigate(['/']);
      }
    }
  }

  /**
   * Login user
   */
  login(credentials: LoginRequest): Observable<AuthResponse> {
    this.isLoading.set(true);
    log('AuthService: Starting login with credentials:', credentials);
    
    return this.apiService.post<AuthResponse>('/auth/login', credentials).pipe(
      tap((response: any) => {
        log('AuthService: Login response received:', response);
        if (response.data && response.data.user && response.data.token) {
          log('AuthService: Setting auth for user:', response.data.user);
          this.setAuth(response.data.user, response.data.token);
          log('AuthService: Current user after setAuth:', this.currentUser());
          this.navigateToDashboard(response.data.user);
        } else {
          console.error('AuthService: Login failed - invalid response structure:', response);
        }
        this.isLoading.set(false);
      }),
      tap({
        error: (error) => {
          this.isLoading.set(false);
          console.error('AuthService: Login error:', error);
        }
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
      })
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
      })
    );
  }

  /**
   * Logout user
   */
  logout(): Observable<any> {
    // Clear auth data immediately (don't wait for API response)
    // This ensures user is logged out on frontend even if API fails
    this.clearAuth();
    
    // Call backend to invalidate token (best effort - don't block on failure)
    return this.apiService.post('/auth/logout', {}).pipe(
      tap({
        next: () => {
          log('AuthService: Logout successful - token invalidated on backend');
        },
        error: (error) => {
          // Even if backend logout fails, user is already logged out on frontend
          if (!environment.production) {
            console.warn('AuthService: Backend logout failed, but user is logged out on frontend:', error);
          }
        }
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
          localStorage.setItem(this.USER_KEY, JSON.stringify(user));
        }
      })
    );
  }

  /**
   * Set authentication data
   */
  private setAuth(user: User, token: string): void {
    log('AuthService: setAuth called with user:', user, 'token:', token);
    this.currentUser.set(user);
    this.isAuthenticated.set(true);
    localStorage.setItem(this.TOKEN_KEY, token);
    localStorage.setItem(this.USER_KEY, JSON.stringify(user));
    
    // Store login timestamp to help connectivity service reset failure counter
    localStorage.setItem('last_login_time', Date.now().toString());
    
    log('AuthService: Auth data set. Current user:', this.currentUser(), 'isAuthenticated:', this.isAuthenticated());
  }

  /**
   * Clear authentication data
   */
  public clearAuth(): void {
    this.currentUser.set(null);
    this.isAuthenticated.set(false);
    localStorage.removeItem(this.TOKEN_KEY);
    localStorage.removeItem(this.USER_KEY);
  }

  /**
   * Get stored token
   */
  getToken(): string | null {
    return localStorage.getItem(this.TOKEN_KEY);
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
    log('Navigating to dashboard for user role:', user.role);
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
        if (!environment.production) {
          console.warn('Unknown user role:', user.role);
        }
        this.router.navigate(['/']);
    }
  }

  /**
   * Initiate Google OAuth authentication
   * @param role User role for registration (defaults to 'worker')
   */
  loginWithGoogle(role: string = 'worker'): void {
    log('AuthService: Initiating Google OAuth with role:', role);
    // Redirect to backend Google OAuth endpoint
    // The backend will handle the OAuth flow and redirect back
    window.location.href = `${environment.apiUrl}/auth/google?role=${role}`;
  }

  /**
   * Register with Google OAuth
   * @param role User role for registration (defaults to 'worker')
   */
  registerWithGoogle(role: string = 'worker'): void {
    log('AuthService: Initiating Google OAuth registration with role:', role);
    // Redirect to backend Google OAuth endpoint
    // The backend will handle the OAuth flow and redirect back
    window.location.href = `${environment.apiUrl}/auth/google?role=${role}`;
  }

  requestPasswordReset(email: string): Observable<any> {
    return this.apiService.post('/auth/forgot-password/request', { email });
  }

  resetPasswordWithOtp(payload: { email: string; otp: string; password: string; password_confirmation: string }): Observable<any> {
    return this.apiService.post('/auth/forgot-password/reset', {
      email: payload.email,
      otp: payload.otp,
      password: payload.password,
      password_confirmation: payload.password_confirmation
    });
  }
}

