import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';

export interface Role {
  id: number;
  name: string;
  permissions_count: number;
  users_count: number;
  created_at: string;
}

export interface Permission {
  id: number;
  name: string;
  roles_count: number;
  users_count: number;
  created_at: string;
}

export interface UserPermissions {
  user_id: number;
  user_name: string;
  roles: string[];
  permissions: string[];
  direct_permissions: string[];
  role_permissions: string[];
}

export interface AssignRoleRequest {
  role: string;
}

export interface SyncRolesRequest {
  roles: string[];
}

export interface GivePermissionRequest {
  permission: string;
}

export interface CheckPermissionRequest {
  permission: string;
}

@Injectable({
  providedIn: 'root'
})
export class PermissionService {
  private apiService = inject(ApiService);

  /**
   * Get all available roles
   */
  getRoles(): Observable<any> {
    return this.apiService.get('/permissions/roles');
  }

  /**
   * Get all available permissions
   */
  getPermissions(): Observable<any> {
    return this.apiService.get('/permissions/permissions');
  }

  /**
   * Get permissions for a specific role
   */
  getRolePermissions(roleName: string): Observable<any> {
    return this.apiService.get(`/permissions/roles/${roleName}/permissions`);
  }

  /**
   * Get users with a specific role
   */
  getUsersWithRole(roleName: string): Observable<any> {
    return this.apiService.get(`/permissions/roles/${roleName}/users`);
  }

  /**
   * Get user's roles and permissions
   */
  getUserPermissions(userId: number): Observable<any> {
    return this.apiService.get(`/permissions/users/${userId}/permissions`);
  }

  /**
   * Assign role to user
   */
  assignRole(userId: number, roleData: AssignRoleRequest): Observable<any> {
    return this.apiService.post(`/permissions/users/${userId}/roles`, roleData);
  }

  /**
   * Remove role from user
   */
  removeRole(userId: number, roleData: AssignRoleRequest): Observable<any> {
    return this.apiService.delete(`/permissions/users/${userId}/roles`, { body: roleData });
  }

  /**
   * Sync user roles (replace all existing roles)
   */
  syncRoles(userId: number, rolesData: SyncRolesRequest): Observable<any> {
    return this.apiService.put(`/permissions/users/${userId}/roles`, rolesData);
  }

  /**
   * Give permission directly to user
   */
  givePermission(userId: number, permissionData: GivePermissionRequest): Observable<any> {
    return this.apiService.post(`/permissions/users/${userId}/permissions`, permissionData);
  }

  /**
   * Revoke permission from user
   */
  revokePermission(userId: number, permissionData: GivePermissionRequest): Observable<any> {
    return this.apiService.delete(`/permissions/users/${userId}/permissions`, { body: permissionData });
  }

  /**
   * Check if user has specific permission
   */
  checkPermission(userId: number, permissionData: CheckPermissionRequest): Observable<any> {
    return this.apiService.post(`/permissions/users/${userId}/check`, permissionData);
  }

  /**
   * Initialize roles for all users
   */
  initializeUserRoles(): Observable<any> {
    return this.apiService.post('/permissions/initialize-roles', {});
  }
}
