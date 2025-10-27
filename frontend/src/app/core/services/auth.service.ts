import { Injectable, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, tap } from 'rxjs';
import { ApiService } from './api.service';
import { User, AuthResponse, LoginRequest, RegisterRequest, UserRole } from '../models';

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
    
    console.log('AuthService: Loading user from storage. Token:', !!token, 'UserData:', !!userStr);
    
    if (token && userStr) {
      try {
        const user = JSON.parse(userStr);
        console.log('AuthService: Loaded user from storage:', user);
        this.currentUser.set(user);
        this.isAuthenticated.set(true);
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
    console.log('AuthService: Starting login with credentials:', credentials);
    
    return this.apiService.post<AuthResponse>('/auth/login', credentials).pipe(
      tap((response: any) => {
        console.log('AuthService: Login response received:', response);
        if (response.data && response.data.user && response.data.token) {
          console.log('AuthService: Setting auth for user:', response.data.user);
          this.setAuth(response.data.user, response.data.token);
          console.log('AuthService: Current user after setAuth:', this.currentUser());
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
          console.log('AuthService: Logout successful - token invalidated on backend');
        },
        error: (error) => {
          // Even if backend logout fails, user is already logged out on frontend
          console.warn('AuthService: Backend logout failed, but user is logged out on frontend:', error);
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
          this.currentUser.set(response.data);
          localStorage.setItem(this.USER_KEY, JSON.stringify(response.data));
        }
      })
    );
  }

  /**
   * Set authentication data
   */
  private setAuth(user: User, token: string): void {
    console.log('AuthService: setAuth called with user:', user, 'token:', token);
    this.currentUser.set(user);
    this.isAuthenticated.set(true);
    localStorage.setItem(this.TOKEN_KEY, token);
    localStorage.setItem(this.USER_KEY, JSON.stringify(user));
    
    // Store login timestamp to help connectivity service reset failure counter
    localStorage.setItem('last_login_time', Date.now().toString());
    
    console.log('AuthService: Auth data set. Current user:', this.currentUser(), 'isAuthenticated:', this.isAuthenticated());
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
    console.log('Navigating to dashboard for user role:', user.role);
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
        console.warn('Unknown user role:', user.role);
        this.router.navigate(['/']);
    }
  }
}

