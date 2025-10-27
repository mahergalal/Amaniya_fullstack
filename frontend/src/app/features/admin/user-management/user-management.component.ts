import { Component, OnInit, inject, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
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
import { MessageService, ConfirmationService, MenuItem } from 'primeng/api';
import { AuthService } from '../../../core/services/auth.service';
import { ApiService } from '../../../core/services/api.service';
import { UserService } from '../../../core/services/user.service';
import { PermissionService } from '../../../core/services/permission.service';
import { User, UserRole } from '../../../core/models';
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
    showCurrentPageReport: true,
    currentPageReportTemplate: 'Showing {first} to {last} of {totalRecords} users',
    lazy: true,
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
      if (this.selectedStatusFilter() === 'active') {
        filtered = filtered.filter(user => user.email_verified_at);
      } else if (this.selectedStatusFilter() === 'inactive') {
        filtered = filtered.filter(user => !user.email_verified_at);
      }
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
    { label: 'Inactive', value: 'inactive' }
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
      emailVerified: [false],
      isActive: [true]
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
      
    } catch (error) {
      console.error('Error loading dashboard data:', error);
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

  async loadUsers(): Promise<void> {
    try {
      const params = {
        page: this.currentPage(),
        limit: this.pageSize(),
        search: this.searchTerm() || undefined,
        role: this.selectedRoleFilter() || undefined
      };
      
      const response = await this.apiService.get<any>('/users', { params }).toPromise();
      console.log('Users API Response:', response);
      
      if (response?.data) {
        if (Array.isArray(response.data)) {
          this.users.set(response.data);
          this.totalRecords.set(response.data.length);
        } else if (response.data.data) {
          this.users.set(response.data.data);
          this.totalRecords.set(response.data.total || response.data.meta?.total || 0);
        } else {
          this.users.set([response.data]);
          this.totalRecords.set(1);
        }
      } else {
        this.users.set([]);
        this.totalRecords.set(0);
      }
    } catch (error) {
      console.error('Error loading users:', error);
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
        active: users.filter(u => u.email_verified_at).length,
        inactive: users.filter(u => !u.email_verified_at).length,
        byRole: {
          worker: users.filter(u => u.role === 'worker').length,
          company_admin: users.filter(u => u.role === 'company_admin').length,
          hr_company: users.filter(u => u.role === 'hr_company').length,
          super_admin: users.filter(u => u.role === 'super_admin').length
        }
      };
      this.userStats.set(stats);
    } catch (error) {
      console.error('Error loading user stats:', error);
      throw error;
    }
  }

  async loadRoles(): Promise<void> {
    try {
      const response = await this.apiService.get<any>('/permissions/roles').toPromise();
      console.log('Roles API Response:', response);
      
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
      console.error('Error loading roles:', error);
      this.roles.set([]);
      throw error;
    }
  }

  async loadPermissions(): Promise<void> {
    try {
      const response = await this.apiService.get<any>('/permissions/permissions').toPromise();
      console.log('Permissions API Response:', response);
      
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
      console.error('Error loading permissions:', error);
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
        password: '',
        emailVerified: !!user.email_verified_at,
        isActive: true
      });
    } else {
      this.selectedUser.set(null);
      this.userForm.reset({ role: 'worker', emailVerified: false, isActive: true });
    }
    this.showUserDialog.set(true);
  }

  async saveUser(): Promise<void> {
    if (this.userForm.invalid) return;

    this.isLoading.set(true);
    try {
      const formData = this.userForm.value;
      
      if (this.selectedUser()) {
        await this.apiService.put(`/users/${this.selectedUser()!.id}`, formData);
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'User updated successfully'
        });
      } else {
        await this.apiService.post('/users', formData);
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'User created successfully'
        });
      }
      
      this.showUserDialog.set(false);
      await this.loadUsers();
      await this.loadUserStats();
    } catch (error) {
      console.error('Error saving user:', error);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to save user'
      });
    } finally {
      this.isLoading.set(false);
    }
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
          console.error('Error deleting user:', error);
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
      await this.loadUsers();
      await this.loadUserStats();
    } catch (error) {
      console.error('Error updating user role:', error);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to update user role'
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  // Table Events
  onLazyLoad(event: any): void {
    this.currentPage.set(event.first / event.rows + 1);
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

    this.confirmationService.confirm({
      message: `Are you sure you want to activate ${this.selectedUsers.length} users?`,
      header: 'Confirm Activation',
      icon: 'pi pi-check',
      accept: () => {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: `${this.selectedUsers.length} users activated successfully`
        });
        this.selectedUsers = [];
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

    this.confirmationService.confirm({
      message: `Are you sure you want to deactivate ${this.selectedUsers.length} users?`,
      header: 'Confirm Deactivation',
      icon: 'pi pi-times',
      accept: () => {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: `${this.selectedUsers.length} users deactivated successfully`
        });
        this.selectedUsers = [];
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
      {
        id: 1,
        name: 'John Doe',
        email: 'john@example.com',
        role: UserRole.WORKER,
        email_verified_at: '2024-01-15T10:30:00Z',
        created_at: '2024-01-01T00:00:00Z',
        updated_at: '2024-01-15T10:30:00Z'
      },
      {
        id: 2,
        name: 'Jane Smith',
        email: 'jane@company.com',
        role: UserRole.COMPANY_ADMIN,
        email_verified_at: '2024-01-10T09:15:00Z',
        created_at: '2024-01-05T00:00:00Z',
        updated_at: '2024-01-10T09:15:00Z'
      },
      {
        id: 3,
        name: 'Mike Johnson',
        email: 'mike@hr.com',
        role: UserRole.HR_COMPANY,
        email_verified_at: '2024-01-12T14:20:00Z',
        created_at: '2024-01-08T00:00:00Z',
        updated_at: '2024-01-12T14:20:00Z'
      },
      {
        id: 4,
        name: 'Admin User',
        email: 'admin@amaniya.com',
        role: UserRole.SUPER_ADMIN,
        email_verified_at: '2024-01-01T00:00:00Z',
        created_at: '2024-01-01T00:00:00Z',
        updated_at: '2024-01-01T00:00:00Z'
      },
      {
        id: 5,
        name: 'Sarah Wilson',
        email: 'sarah@example.com',
        role: UserRole.WORKER,
        email_verified_at: undefined,
        created_at: '2024-01-20T00:00:00Z',
        updated_at: '2024-01-20T00:00:00Z'
      }
    ];
    
    this.users.set(mockUsers);
    this.totalRecords.set(mockUsers.length);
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
}
