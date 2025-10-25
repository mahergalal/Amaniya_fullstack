import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { User } from '../models';

export interface UserListParams {
  page?: number;
  limit?: number;
  search?: string;
  role?: string;
  sort_by?: string;
  sort_order?: 'asc' | 'desc';
}

export interface UserStats {
  total: number;
  active: number;
  inactive: number;
  byRole: {
    worker: number;
    company_admin: number;
    hr_company: number;
    super_admin: number;
  };
}

export interface CreateUserRequest {
  name: string;
  email: string;
  password: string;
  role: string;
}

export interface UpdateUserRequest {
  name?: string;
  email?: string;
  password?: string;
  role?: string;
}

@Injectable({
  providedIn: 'root'
})
export class UserService {
  private apiService = inject(ApiService);

  /**
   * Get paginated list of users
   */
  getUsers(params?: UserListParams): Observable<any> {
    return this.apiService.get('/users', { params });
  }

  /**
   * Get user by ID
   */
  getUser(id: number): Observable<any> {
    return this.apiService.get(`/users/${id}`);
  }

  /**
   * Create new user
   */
  createUser(userData: CreateUserRequest): Observable<any> {
    return this.apiService.post('/users', userData);
  }

  /**
   * Update user
   */
  updateUser(id: number, userData: UpdateUserRequest): Observable<any> {
    return this.apiService.put(`/users/${id}`, userData);
  }

  /**
   * Delete user
   */
  deleteUser(id: number): Observable<any> {
    return this.apiService.delete(`/users/${id}`);
  }

  /**
   * Get users by role
   */
  getUsersByRole(role: string): Observable<any> {
    return this.apiService.get(`/users/${role}s`);
  }

  /**
   * Get user statistics
   */
  getUserStats(): Observable<any> {
    return this.apiService.get('/users/stats');
  }

  /**
   * Get company admins
   */
  getCompanyAdmins(): Observable<any> {
    return this.apiService.get('/users/company-admins');
  }

  /**
   * Get workers
   */
  getWorkers(): Observable<any> {
    return this.apiService.get('/users/workers');
  }
}
