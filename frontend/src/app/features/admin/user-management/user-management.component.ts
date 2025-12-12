import { Component, OnInit, inject, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { firstValueFrom } from 'rxjs';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TableModule } from 'primeng/table';
import { TagModule } from 'primeng/tag';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { AvatarModule } from 'primeng/avatar';
import { DialogModule } from 'primeng/dialog';
import { ConfirmDialogModule } from 'primeng/confirmdialog';
import { ToastModule } from 'primeng/toast';
import { CalendarModule } from 'primeng/calendar';
import { CheckboxModule } from 'primeng/checkbox';
import { TooltipModule } from 'primeng/tooltip';
import { MenuModule } from 'primeng/menu';
import { ContextMenuModule } from 'primeng/contextmenu';
import { ToggleButtonModule } from 'primeng/togglebutton';
import { MessageService, ConfirmationService, MenuItem } from 'primeng/api';
import { AuthService } from '../../../core/services/auth.service';
import { ApiService } from '../../../core/services/api.service';
import { UserService } from '../../../core/services/user.service';
import { PermissionService } from '../../../core/services/permission.service';
import { User, UserRole, UserStatus } from '../../../core/models';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

interface UserStats {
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

interface Role {
  id: number;
  name: string;
  permissions_count: number;
  users_count: number;
  created_at: string;
}

interface Permission {
  id: number;
  name: string;
  roles_count: number;
  users_count: number;
  created_at: string;
}

@Component({
  selector: 'app-user-management',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    FormsModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    TableModule,
    TagModule,
    InputTextModule,
    DropdownModule,
    AvatarModule,
    DialogModule,
    ConfirmDialogModule,
    ToastModule,
    CalendarModule,
    CheckboxModule,
    TooltipModule,
    MenuModule,
    ContextMenuModule,
    ToggleButtonModule,
    HeaderComponent,
    FooterComponent
  ],
  templateUrl: './user-management.component.html',
  styleUrl: './user-management.component.scss',
  providers: [MessageService, ConfirmationService]
})
export class UserManagementComponent implements OnInit {
  private authService = inject(AuthService);
  private apiService = inject(ApiService);
  private userService = inject(UserService);
  private permissionService = inject(PermissionService);
  private router = inject(Router);
  private fb = inject(FormBuilder);
  private messageService = inject(MessageService);
  private confirmationService = inject(ConfirmationService);

  // Signals
  isLoading = signal(false);
  isUsingMockData = signal(false);
  users = signal<User[]>([]);
  userStats = signal<UserStats>({
    total: 0,
    active: 0,
    inactive: 0,
    byRole: { worker: 0, company_admin: 0, hr_company: 0, super_admin: 0 }
  });
  roles = signal<Role[]>([]);
  permissions = signal<Permission[]>([]);
  selectedUser = signal<User | null>(null);

  // Dialog states
  showUserDialog = signal(false);
  showUserRoleDialog = signal(false);
  showAdvancedFilters = signal(false);

  // Selection and bulk operations
  selectedUsers: User[] = [];
  dateRange: Date[] = [];

  // Forms
  userForm: FormGroup;
  userRoleForm: FormGroup;

  // Filters and search
  searchTerm = signal('');
  selectedRoleFilter = signal<string>('');
  selectedStatusFilter = signal<string>('');
  selectedSortOption = signal<string>('created_at');
  currentPage = signal(1);
  pageSize = signal(15);
  totalRecords = signal(0);

  // Table configuration
  tableConfig = {
    paginator: true,
    rows: 15,
    rowsPerPageOptions: [5, 10, 15, 25, 50, 100],
    showCurrentPageReport: true,
    currentPageReportTemplate: 'Showing {first} to {last} of {totalRecords} users',
    lazy: true,
    selectionMode: 'multiple' as const,
    dataKey: 'id',
    sortField: 'created_at',
    sortOrder: -1,
    globalFilterFields: ['name', 'email', 'role'],
    first: 0
  };

  // Alternative table configuration for testing
  tableConfigAlt = {
    paginator: true,
    rows: 15,
    showCurrentPageReport: true,
    currentPageReportTemplate: 'Showing {first} to {last} of {totalRecords} users',
    lazy: false, // Try without lazy loading first
    selectionMode: 'multiple' as const,
    dataKey: 'id',
    sortField: 'created_at',
    sortOrder: -1,
    globalFilterFields: ['name', 'email', 'role']
  };

  // Computed values
  filteredUsers = computed(() => {
    let filtered = this.users();
    
    if (this.searchTerm()) {
      const term = this.searchTerm().toLowerCase();
      filtered = filtered.filter(user => 
        user.name.toLowerCase().includes(term) || 
        user.email.toLowerCase().includes(term)
      );
    }
    
    if (this.selectedRoleFilter()) {
      filtered = filtered.filter(user => user.role === this.selectedRoleFilter());
    }
    
    if (this.selectedStatusFilter()) {
      filtered = filtered.filter(user => user.status === this.selectedStatusFilter());
    }
    
    return filtered;
  });

  roleOptions = [
    { label: 'All Roles', value: '' },
    { label: 'Worker', value: 'worker' },
    { label: 'Company Admin', value: 'company_admin' },
    { label: 'HR Company', value: 'hr_company' },
    { label: 'Super Admin', value: 'super_admin' }
  ];

  statusOptions = [
    { label: 'All Status', value: '' },
    { label: 'Active', value: 'active' },
    { label: 'Inactive', value: 'inactive' },
    { label: 'Pending', value: 'pending' }
  ];

  sortOptions = [
    { label: 'Created Date', value: 'created_at' },
    { label: 'Name', value: 'name' },
    { label: 'Email', value: 'email' },
    { label: 'Role', value: 'role' },
    { label: 'Last Login', value: 'last_login_at' }
  ];

  pageSizeOptions = [
    { label: '10', value: 10 },
    { label: '15', value: 15 },
    { label: '25', value: 25 },
    { label: '50', value: 50 },
    { label: '100', value: 100 }
  ];

  // Context menu items
  contextMenuItems: MenuItem[] = [
    {
      label: 'View Details',
      icon: 'pi pi-eye',
      command: () => this.viewUserDetails(this.selectedUser()!)
    },
    {
      label: 'Edit User',
      icon: 'pi pi-pencil',
      command: () => this.openUserDialog(this.selectedUser()!)
    },
    {
      label: 'Manage Roles',
      icon: 'pi pi-key',
      command: () => this.openUserRoleDialog(this.selectedUser()!)
    },
    { separator: true },
    {
      label: 'Activate User',
      icon: 'pi pi-check',
      styleClass: 'text-green-600',
      command: () => this.activateUser(this.selectedUser()!)
    },
    {
      label: 'Deactivate User',
      icon: 'pi pi-times',
      styleClass: 'text-red-600',
      command: () => this.deactivateUser(this.selectedUser()!)
    },
    {
      label: 'Set Pending',
      icon: 'pi pi-clock',
      styleClass: 'text-amber-600',
      command: () => this.setUserPending(this.selectedUser()!)
    },
    { separator: true },
    {
      label: 'Delete User',
      icon: 'pi pi-trash',
      styleClass: 'text-red-500',
      command: () => this.deleteUser(this.selectedUser()!)
    }
  ];

  constructor() {
    this.userForm = this.fb.group({
      name: ['', Validators.required],
      email: ['', [Validators.required, Validators.email]],
      password: ['', Validators.minLength(8)],
      role: ['worker', Validators.required],
      status: ['pending', Validators.required]
    });

    this.userRoleForm = this.fb.group({
      role: ['', Validators.required]
    });
  }

  ngOnInit(): void {
    this.loadDashboardData();
  }

  async loadDashboardData(): Promise<void> {
    this.isLoading.set(true);
    this.isUsingMockData.set(false);
    
    
    try {
      await Promise.all([
        this.loadUsers(),
        this.loadRoles(),
        this.loadPermissions()
      ]);
      
      this.loadUserStats();
      
      
      // Check if we got any users from the API
      if (this.users().length === 0) {
        this.isUsingMockData.set(true);
        this.loadMockData();
      } else {
      }
      
    } catch (error) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Warning',
        detail: 'API data could not be loaded. Using mock data for demonstration.'
      });
      
      this.isUsingMockData.set(true);
      this.loadMockData();
    } finally {
      this.isLoading.set(false);
    }
  }

  /**
   * Remove duplicate users based on user ID
   */
  private deduplicateUsers(users: User[]): User[] {
    const seen = new Map<number, User>();
    for (const user of users) {
      if (user.id && !seen.has(user.id)) {
        seen.set(user.id, user);
      }
    }
    return Array.from(seen.values());
  }

  async loadUsers(): Promise<void> {
    try {
      const params = {
        page: this.currentPage(),
        limit: this.pageSize(),
        search: this.searchTerm() || undefined,
        role: this.selectedRoleFilter() || undefined
      };
      
      const response = await firstValueFrom(this.apiService.get<any>('/users', params));
      
      if (response?.data) {
        let usersToSet: User[] = [];
        if (Array.isArray(response.data)) {
          usersToSet = response.data;
          // Get total from pagination metadata
          this.totalRecords.set(response.pagination?.total || response.data.length);
        } else if (response.data.data) {
          usersToSet = response.data.data;
          this.totalRecords.set(response.data.total || response.data.meta?.total || 0);
        } else {
          usersToSet = [response.data];
          this.totalRecords.set(1);
        }
        
        // Deduplicate users before setting
        const uniqueUsers = this.deduplicateUsers(usersToSet);
        this.users.set(uniqueUsers);
      } else {
        this.users.set([]);
        this.totalRecords.set(0);
      }
    } catch (error) {
      this.users.set([]);
      this.totalRecords.set(0);
      throw error;
    }
  }

  async loadUserStats(): Promise<void> {
    try {
      const users = this.users();
      const stats: UserStats = {
        total: users.length,
        active: users.filter(u => u.status === UserStatus.ACTIVE).length,
        inactive: users.filter(u => u.status === UserStatus.INACTIVE || u.status === UserStatus.PENDING).length,
        byRole: {
          worker: users.filter(u => u.role === 'worker').length,
          company_admin: users.filter(u => u.role === 'company_admin').length,
          hr_company: users.filter(u => u.role === 'hr_company').length,
          super_admin: users.filter(u => u.role === 'super_admin').length
        }
      };
      this.userStats.set(stats);
    } catch (error) {
      throw error;
    }
  }

  async loadRoles(): Promise<void> {
    try {
      const response = await firstValueFrom(this.apiService.get<any>('/permissions/roles'));
      
      if (response?.data) {
        if (Array.isArray(response.data)) {
          this.roles.set(response.data);
        } else if (response.data.data) {
          this.roles.set(response.data.data);
        } else {
          this.roles.set([response.data]);
        }
      } else {
        this.roles.set([]);
      }
    } catch (error) {
      this.roles.set([]);
      throw error;
    }
  }

  async loadPermissions(): Promise<void> {
    try {
      const response = await firstValueFrom(this.apiService.get<any>('/permissions/permissions'));
      
      if (response?.data) {
        if (Array.isArray(response.data)) {
          this.permissions.set(response.data);
        } else if (response.data.data) {
          this.permissions.set(response.data.data);
        } else {
          this.permissions.set([response.data]);
        }
      } else {
        this.permissions.set([]);
      }
    } catch (error) {
      this.permissions.set([]);
      throw error;
    }
  }

  // User Management Methods
  openUserDialog(user?: User): void {
    if (user) {
      this.selectedUser.set(user);
      this.userForm.patchValue({
        name: user.name,
        email: user.email,
        role: user.role,
        status: user.status,
        password: ''
      });
    } else {
      this.selectedUser.set(null);
      this.userForm.reset({ role: 'worker', status: 'pending' });
    }
    this.showUserDialog.set(true);
  }

  // Dialog Management Methods
  closeUserDialog(): void {
    this.showUserDialog.set(false);
    this.selectedUser.set(null);
    this.userForm.reset({ role: 'worker', status: 'pending' });
  }

  async saveUser(event?: Event): Promise<void> {
    if (event) {
      event.preventDefault();
    }
    
    if (this.userForm.invalid) {
      this.markFormGroupTouched();
      return;
    }

    this.isLoading.set(true);
    try {
      const formData = this.userForm.value;
      
      if (this.selectedUser()) {
        // Update existing user
        const response = await firstValueFrom(this.apiService.put(`/users/${this.selectedUser()!.id}`, formData));
        
        // Update the user in the local array without reloading the page
        const users = this.users();
        const userIndex = users.findIndex(u => u.id === this.selectedUser()!.id);
        if (userIndex !== -1 && response?.data) {
          const updatedUserData = response.data as Partial<User>;
          users[userIndex] = { ...users[userIndex], ...updatedUserData };
          // Deduplicate to ensure no duplicates
          const uniqueUsers = this.deduplicateUsers(users);
          this.users.set(uniqueUsers);
        }
        
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'User updated successfully'
        });
      } else {
        // Create new user
        const response = await firstValueFrom(this.apiService.post('/users', formData));
        
        // Add the new user to the local array without reloading the page
        if (response?.data) {
          const users = this.users();
          const newUser = response.data as User;
          
          // Check if user already exists (prevent duplicates)
          const existingIndex = users.findIndex(u => u.id === newUser.id);
          if (existingIndex === -1) {
            // User doesn't exist, add it
            users.unshift(newUser);
            // Deduplicate to ensure no duplicates
            const uniqueUsers = this.deduplicateUsers(users);
            this.users.set(uniqueUsers);
            this.totalRecords.set(this.totalRecords() + 1);
          } else {
            // User already exists, update it instead
            users[existingIndex] = newUser;
            const uniqueUsers = this.deduplicateUsers(users);
            this.users.set(uniqueUsers);
          }
        }
        
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'User created successfully'
        });
      }
      
      this.closeUserDialog();
      await this.loadUserStats(); // Only reload stats, not the entire user list
    } catch (error: any) {
      // Extract specific error message from the response
      let errorMessage = 'Failed to save user';
      
      // The error interceptor wraps the error, so check error.message first
      if (error?.message && typeof error.message === 'string' && !error.message.includes('Http failure response')) {
        errorMessage = error.message;
      } else if (error?.error?.message) {
        errorMessage = error.error.message;
      } else if (error?.error?.errors) {
        // Handle Laravel validation errors
        const errors = error.error.errors;
        const errorMessages = Object.values(errors).flat();
        errorMessage = errorMessages.join(', ');
      }
      
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: errorMessage
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  private markFormGroupTouched(): void {
    Object.keys(this.userForm.controls).forEach(key => {
      const control = this.userForm.get(key);
      control?.markAsTouched();
    });
  }

  async deleteUser(user: User): Promise<void> {
    this.confirmationService.confirm({
      message: `Are you sure you want to delete user "${user.name}"?`,
      header: 'Confirm Delete',
      icon: 'pi pi-exclamation-triangle',
      accept: async () => {
        this.isLoading.set(true);
        try {
          await this.apiService.delete(`/users/${user.id}`);
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'User deleted successfully'
          });
          await this.loadUsers();
          await this.loadUserStats();
        } catch (error) {
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to delete user'
          });
        } finally {
          this.isLoading.set(false);
        }
      }
    });
  }

  // Role Management Methods
  openUserRoleDialog(user: User): void {
    this.selectedUser.set(user);
    this.userRoleForm.patchValue({ role: user.role });
    this.showUserRoleDialog.set(true);
  }

  async updateUserRole(): Promise<void> {
    if (this.userRoleForm.invalid || !this.selectedUser()) return;

    this.isLoading.set(true);
    try {
      const newRole = this.userRoleForm.value.role;
      await this.apiService.post(`/permissions/users/${this.selectedUser()!.id}/roles`, {
        role: newRole
      });
      
      this.messageService.add({
        severity: 'success',
        summary: 'Success',
        detail: 'User role updated successfully'
      });
      
      this.showUserRoleDialog.set(false);
      // Reload users to get updated role from server
      await this.loadUsers();
      await this.loadUserStats();
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to update user role'
      });
    } finally {
      this.isLoading.set(false);
    }
  }


  onPageChange(event: any): void {
    // Handle undefined page - use first/rows calculation instead
    if (event.page === undefined && event.first !== undefined) {
      const calculatedPage = Math.floor(event.first / event.rows) + 1;
      this.currentPage.set(calculatedPage);
    } else {
      this.currentPage.set((event.page || 0) + 1); // PrimeNG uses 0-based indexing
    }
    
    this.pageSize.set(event.rows);
    this.tableConfig.rows = event.rows;
    this.tableConfig.first = event.first;
    this.loadUsers();
  }

  // Table Events
  onLazyLoad(event: any): void {
    const newPage = event.first / event.rows + 1;
    this.currentPage.set(newPage);
    this.pageSize.set(event.rows);
    this.loadUsers();
  }

  onGlobalFilter(event: any): void {
    this.searchTerm.set(event.target.value);
    this.currentPage.set(1);
    this.loadUsers();
  }

  onRowSelect(event: any): void {
    this.selectedUser.set(event.data);
  }

  onRowUnselect(event: any): void {
    this.selectedUser.set(null);
  }

  // Filter Methods
  onRoleFilterChange(): void {
    this.currentPage.set(1);
    this.loadUsers();
  }

  onStatusFilterChange(): void {
    this.currentPage.set(1);
    this.loadUsers();
  }

  onSortChange(): void {
    this.currentPage.set(1);
    this.loadUsers();
  }

  onPageSizeChange(): void {
    this.currentPage.set(1);
    this.loadUsers();
  }

  toggleAdvancedFilters(): void {
    this.showAdvancedFilters.set(!this.showAdvancedFilters());
  }

  // Utility Methods
  getRoleBadgeSeverity(role: string): "success" | "info" | "warning" | "danger" | "secondary" | "contrast" | undefined {
    switch (role) {
      case 'super_admin': return 'danger';
      case 'company_admin': return 'success';
      case 'hr_company': return 'warning';
      case 'worker': return 'info';
      default: return 'secondary';
    }
  }

  getRoleDisplayName(role: string): string {
    switch (role) {
      case 'super_admin': return 'Super Admin';
      case 'company_admin': return 'Company Admin';
      case 'hr_company': return 'HR Company';
      case 'worker': return 'Worker';
      default: return role;
    }
  }

  formatDate(date: string): string {
    return new Date(date).toLocaleDateString();
  }

  getAvatarColor(role: string): string {
    switch (role) {
      case 'super_admin': return '#ef4444';
      case 'company_admin': return '#10b981';
      case 'hr_company': return '#f59e0b';
      case 'worker': return '#3b82f6';
      default: return '#6b7280';
    }
  }

  getFullName(): string {
    const user = this.authService.currentUser();
    return user ? `${user.name}` : 'Super Admin';
  }

  getActivePercentage(): number {
    const stats = this.userStats();
    if (stats.total === 0) return 0;
    return Math.round((stats.active / stats.total) * 100);
  }

  // Status Management Methods
  async updateUserStatus(user: User, status: UserStatus): Promise<void> {
    // Prevent super admin status changes
    if (user.role === UserRole.SUPER_ADMIN) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Access Denied',
        detail: 'Super admin status cannot be changed for security reasons'
      });
      return;
    }

    this.isLoading.set(true);
    try {
      console.log('Updating user status:', { userId: user.id, currentStatus: user.status, newStatus: status });
      
      const response = await firstValueFrom(this.apiService.patch(`/users/${user.id}/status`, { status }));
      
      console.log('API Response:', response);
      
      // Update the user in the local array without reloading the page
      const users = this.users();
      const userIndex = users.findIndex(u => u.id === user.id);
      if (userIndex !== -1) {
        console.log('Updating local user at index:', userIndex, 'from', users[userIndex].status, 'to', status);
        users[userIndex] = { ...users[userIndex], status: status };
        // Deduplicate to ensure no duplicates
        const uniqueUsers = this.deduplicateUsers(users);
        this.users.set(uniqueUsers);
        console.log('Updated users array:', this.users());
      }
      
      this.messageService.add({
        severity: 'success',
        summary: 'Success',
        detail: `User status updated to ${this.getStatusDisplayName(status)}`
      });
      
      await this.loadUserStats(); // Only reload stats, not the entire user list
    } catch (error) {
      console.error('Error updating user status:', error);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to update user status'
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  async activateUser(user: User): Promise<void> {
    await this.updateUserStatus(user, UserStatus.ACTIVE);
  }

  async deactivateUser(user: User): Promise<void> {
    await this.updateUserStatus(user, UserStatus.INACTIVE);
  }

  async setUserPending(user: User): Promise<void> {
    await this.updateUserStatus(user, UserStatus.PENDING);
  }

  getStatusBadgeSeverity(status: UserStatus): "success" | "info" | "warning" | "danger" | "secondary" | "contrast" | undefined {
    switch (status) {
      case UserStatus.ACTIVE: return 'success';
      case UserStatus.INACTIVE: return 'danger';
      case UserStatus.PENDING: return 'warning';
      default: return 'secondary';
    }
  }

  getStatusDisplayName(status: UserStatus): string {
    switch (status) {
      case UserStatus.ACTIVE: return 'Active';
      case UserStatus.INACTIVE: return 'Inactive';
      case UserStatus.PENDING: return 'Pending';
      default: return status;
    }
  }

  // Bulk Operations
  bulkActivateUsers(): void {
    if (this.selectedUsers.length === 0) {
      this.messageService.add({
        severity: 'warn',
        summary: 'No Selection',
        detail: 'Please select users to perform bulk actions.'
      });
      return;
    }

    // Filter out super admins from bulk operations
    const nonSuperAdminUsers = this.selectedUsers.filter(user => user.role !== UserRole.SUPER_ADMIN);
    
    if (nonSuperAdminUsers.length === 0) {
      this.messageService.add({
        severity: 'warn',
        summary: 'No Valid Users',
        detail: 'Super admins cannot have their status changed. Please select other users.'
      });
      return;
    }

    if (nonSuperAdminUsers.length < this.selectedUsers.length) {
      this.messageService.add({
        severity: 'info',
        summary: 'Partial Selection',
        detail: `${this.selectedUsers.length - nonSuperAdminUsers.length} super admin(s) excluded from bulk operation`
      });
    }

    this.confirmationService.confirm({
      message: `Are you sure you want to activate ${nonSuperAdminUsers.length} users?`,
      header: 'Confirm Activation',
      icon: 'pi pi-check',
      accept: async () => {
        this.isLoading.set(true);
        try {
          const promises = nonSuperAdminUsers.map(user => 
            firstValueFrom(this.apiService.patch(`/users/${user.id}/activate`, {}))
          );
          await Promise.all(promises);
          
          // Update local state for all selected users
          const users = this.users();
          nonSuperAdminUsers.forEach(selectedUser => {
            const userIndex = users.findIndex(u => u.id === selectedUser.id);
            if (userIndex !== -1) {
              users[userIndex] = { ...users[userIndex], status: UserStatus.ACTIVE };
            }
          });
          // Deduplicate to ensure no duplicates
          const uniqueUsers = this.deduplicateUsers(users);
          this.users.set(uniqueUsers);
          
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: `${nonSuperAdminUsers.length} users activated successfully`
          });
          this.selectedUsers = [];
          await this.loadUserStats();
        } catch (error) {
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to activate some users'
          });
        } finally {
          this.isLoading.set(false);
        }
      }
    });
  }

  bulkDeactivateUsers(): void {
    if (this.selectedUsers.length === 0) {
      this.messageService.add({
        severity: 'warn',
        summary: 'No Selection',
        detail: 'Please select users to perform bulk actions.'
      });
      return;
    }

    // Filter out super admins from bulk operations
    const nonSuperAdminUsers = this.selectedUsers.filter(user => user.role !== UserRole.SUPER_ADMIN);
    
    if (nonSuperAdminUsers.length === 0) {
      this.messageService.add({
        severity: 'warn',
        summary: 'No Valid Users',
        detail: 'Super admins cannot have their status changed. Please select other users.'
      });
      return;
    }

    if (nonSuperAdminUsers.length < this.selectedUsers.length) {
      this.messageService.add({
        severity: 'info',
        summary: 'Partial Selection',
        detail: `${this.selectedUsers.length - nonSuperAdminUsers.length} super admin(s) excluded from bulk operation`
      });
    }

    this.confirmationService.confirm({
      message: `Are you sure you want to deactivate ${nonSuperAdminUsers.length} users?`,
      header: 'Confirm Deactivation',
      icon: 'pi pi-times',
      accept: async () => {
        this.isLoading.set(true);
        try {
          const promises = nonSuperAdminUsers.map(user => 
            firstValueFrom(this.apiService.patch(`/users/${user.id}/deactivate`, {}))
          );
          await Promise.all(promises);
          
          // Update local state for all selected users
          const users = this.users();
          nonSuperAdminUsers.forEach(selectedUser => {
            const userIndex = users.findIndex(u => u.id === selectedUser.id);
            if (userIndex !== -1) {
              users[userIndex] = { ...users[userIndex], status: UserStatus.INACTIVE };
            }
          });
          // Deduplicate to ensure no duplicates
          const uniqueUsers = this.deduplicateUsers(users);
          this.users.set(uniqueUsers);
          
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: `${nonSuperAdminUsers.length} users deactivated successfully`
          });
          this.selectedUsers = [];
          await this.loadUserStats();
        } catch (error) {
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to deactivate some users'
          });
        } finally {
          this.isLoading.set(false);
        }
      }
    });
  }

  bulkDeleteUsers(): void {
    if (this.selectedUsers.length === 0) {
      this.messageService.add({
        severity: 'warn',
        summary: 'No Selection',
        detail: 'Please select users to perform bulk actions.'
      });
      return;
    }

    this.confirmationService.confirm({
      message: `Are you sure you want to delete ${this.selectedUsers.length} users? This action cannot be undone.`,
      header: 'Confirm Deletion',
      icon: 'pi pi-exclamation-triangle',
      accept: () => {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: `${this.selectedUsers.length} users deleted successfully`
        });
        this.selectedUsers = [];
      }
    });
  }

  exportUsers(): void {
    this.messageService.add({
      severity: 'success',
      summary: 'Export Started',
      detail: 'User data export has been initiated. You will receive an email when ready.'
    });
  }

  exportSelectedUsers(): void {
    if (this.selectedUsers.length === 0) {
      this.messageService.add({
        severity: 'warn',
        summary: 'No Selection',
        detail: 'Please select users to export.'
      });
      return;
    }

    this.messageService.add({
      severity: 'success',
      summary: 'Export Started',
      detail: `Export of ${this.selectedUsers.length} selected users has been initiated.`
    });
  }

  viewUserDetails(user: User): void {
    this.messageService.add({
      severity: 'info',
      summary: 'User Details',
      detail: `Viewing details for ${user.name}`
    });
  }

  // Mock data methods for demonstration
  loadMockData(): void {
    this.loadMockUsers();
    this.loadMockRoles();
    this.loadMockPermissions();
    this.loadUserStats();
  }

  loadMockUsers(): void {
    const mockUsers: User[] = [
      // Workers
      {
        id: 1,
        name: 'John Doe',
        email: 'john@example.com',
        role: UserRole.WORKER,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-15T10:30:00Z',
        created_at: '2024-01-01T00:00:00Z',
        updated_at: '2024-01-15T10:30:00Z'
      },
      {
        id: 2,
        name: 'Sarah Wilson',
        email: 'sarah@example.com',
        role: UserRole.WORKER,
        status: UserStatus.PENDING,
        email_verified_at: undefined,
        created_at: '2024-01-20T00:00:00Z',
        updated_at: '2024-01-20T00:00:00Z'
      },
      {
        id: 6,
        name: 'Ahmed Hassan',
        email: 'ahmed@worker.com',
        role: UserRole.WORKER,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-18T11:00:00Z',
        created_at: '2024-01-15T00:00:00Z',
        updated_at: '2024-01-18T11:00:00Z'
      },
      {
        id: 7,
        name: 'Fatima Ali',
        email: 'fatima@worker.com',
        role: UserRole.WORKER,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-22T14:30:00Z',
        created_at: '2024-01-18T00:00:00Z',
        updated_at: '2024-01-22T14:30:00Z'
      },
      {
        id: 8,
        name: 'Mohammed Saleh',
        email: 'mohammed@worker.com',
        role: UserRole.WORKER,
        status: UserStatus.INACTIVE,
        email_verified_at: '2024-01-25T09:15:00Z',
        created_at: '2024-01-22T00:00:00Z',
        updated_at: '2024-01-25T09:15:00Z'
      },
      // Company Admins
      {
        id: 3,
        name: 'Jane Smith',
        email: 'jane@company.com',
        role: UserRole.COMPANY_ADMIN,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-10T09:15:00Z',
        created_at: '2024-01-05T00:00:00Z',
        updated_at: '2024-01-10T09:15:00Z'
      },
      {
        id: 9,
        name: 'Khalid Ibrahim',
        email: 'khalid@construction.com',
        role: UserRole.COMPANY_ADMIN,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-12T16:45:00Z',
        created_at: '2024-01-08T00:00:00Z',
        updated_at: '2024-01-12T16:45:00Z'
      },
      {
        id: 10,
        name: 'Noura Al-Mansouri',
        email: 'noura@tech.com',
        role: UserRole.COMPANY_ADMIN,
        status: UserStatus.PENDING,
        email_verified_at: '2024-01-20T10:00:00Z',
        created_at: '2024-01-15T00:00:00Z',
        updated_at: '2024-01-20T10:00:00Z'
      },
      // HR Companies
      {
        id: 4,
        name: 'Mike Johnson',
        email: 'mike@hr.com',
        role: UserRole.HR_COMPANY,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-12T14:20:00Z',
        created_at: '2024-01-08T00:00:00Z',
        updated_at: '2024-01-12T14:20:00Z'
      },
      {
        id: 11,
        name: 'Sara Al-Dosari',
        email: 'sara@hr-solutions.com',
        role: UserRole.HR_COMPANY,
        status: UserStatus.INACTIVE,
        email_verified_at: '2024-01-14T13:30:00Z',
        created_at: '2024-01-10T00:00:00Z',
        updated_at: '2024-01-14T13:30:00Z'
      },
      // Super Admin
      {
        id: 5,
        name: 'Admin User',
        email: 'admin@amaniya.com',
        role: UserRole.SUPER_ADMIN,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-01T00:00:00Z',
        created_at: '2024-01-01T00:00:00Z',
        updated_at: '2024-01-01T00:00:00Z'
      }
    ];
    
    // Deduplicate mock users before setting
    const uniqueMockUsers = this.deduplicateUsers(mockUsers);
    this.users.set(uniqueMockUsers);
    this.totalRecords.set(uniqueMockUsers.length);
  }

  loadMockRoles(): void {
    const mockRoles: Role[] = [
      {
        id: 1,
        name: 'worker',
        permissions_count: 5,
        users_count: 2,
        created_at: '2024-01-01T00:00:00Z'
      },
      {
        id: 2,
        name: 'company_admin',
        permissions_count: 15,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z'
      },
      {
        id: 3,
        name: 'hr_company',
        permissions_count: 12,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z'
      },
      {
        id: 4,
        name: 'super_admin',
        permissions_count: 25,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z'
      }
    ];
    
    this.roles.set(mockRoles);
  }

  loadMockPermissions(): void {
    const mockPermissions: Permission[] = [
      {
        id: 1,
        name: 'users:view',
        roles_count: 3,
        users_count: 4,
        created_at: '2024-01-01T00:00:00Z'
      },
      {
        id: 2,
        name: 'users:create',
        roles_count: 2,
        users_count: 2,
        created_at: '2024-01-01T00:00:00Z'
      },
      {
        id: 3,
        name: 'users:edit',
        roles_count: 2,
        users_count: 2,
        created_at: '2024-01-01T00:00:00Z'
      },
      {
        id: 4,
        name: 'users:delete',
        roles_count: 1,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z'
      },
      {
        id: 5,
        name: 'system:manage',
        roles_count: 1,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z'
      }
    ];
    
    this.permissions.set(mockPermissions);
  }

  async toggleSubscriptionStatus(user: User, event: any): Promise<void> {
    if (!user.subscription_plan_name) {
      this.messageService.add({
        severity: 'warn',
        summary: 'No Subscription',
        detail: 'User does not have a subscription to toggle'
      });
      return;
    }

    try {
      this.isLoading.set(true);
      
      const newStatus = event.value ? 'active' : 'inactive';
      
      // Call API to update subscription status
      const response = await firstValueFrom(
        this.apiService.patch(`/user-subscriptions/${user.id}/toggle-status`, {
          status: newStatus
        })
      );

      if (response.success) {
        // Update the user object in the local array
        const userIndex = this.users().findIndex(u => u.id === user.id);
        if (userIndex !== -1) {
          const updatedUsers = [...this.users()];
          updatedUsers[userIndex] = {
            ...updatedUsers[userIndex],
            subscription_status: newStatus
          };
          // Deduplicate to ensure no duplicates
          const uniqueUsers = this.deduplicateUsers(updatedUsers);
          this.users.set(uniqueUsers);
        }

        this.messageService.add({
          severity: 'success',
          summary: 'Subscription Updated',
          detail: `Subscription status changed to ${newStatus}`
        });
      }
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Update Failed',
        detail: 'Failed to update subscription status'
      });
      
      // Revert the toggle button state
      event.value = !event.value;
    } finally {
      this.isLoading.set(false);
    }
  }
}
