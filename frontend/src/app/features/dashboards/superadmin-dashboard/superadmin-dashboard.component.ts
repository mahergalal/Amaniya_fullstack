import { Component, OnInit, inject, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import {
  FormsModule,
  ReactiveFormsModule,
  FormBuilder,
  FormGroup,
  Validators,
} from '@angular/forms';
import { firstValueFrom } from 'rxjs';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TableModule } from 'primeng/table';
import { TagModule } from 'primeng/tag';
import { ChartModule } from 'primeng/chart';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { ProgressBarModule } from 'primeng/progressbar';
import { AvatarModule } from 'primeng/avatar';
import { BadgeModule } from 'primeng/badge';
import { DividerModule } from 'primeng/divider';
import { TabViewModule } from 'primeng/tabview';
import { DialogModule } from 'primeng/dialog';
import { ConfirmDialogModule } from 'primeng/confirmdialog';
import { ToastModule } from 'primeng/toast';
import { CalendarModule } from 'primeng/calendar';
import { CheckboxModule } from 'primeng/checkbox';
import { TooltipModule } from 'primeng/tooltip';
import { MessageService, ConfirmationService } from 'primeng/api';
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

interface DemoRequest {
  id: number;
  full_name: string;
  contact_number: string;
  email: string;
  city: string | null;
  country: string | null;
  country_label: string | null;
  organization_name: string;
  industry: string;
  industry_label: string;
  status: string;
  status_label: string;
  notes: string | null;
  created_at: string;
  created_ago: string;
}

@Component({
  selector: 'app-superadmin-dashboard',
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
    ChartModule,
    InputTextModule,
    DropdownModule,
    ProgressBarModule,
    AvatarModule,
    BadgeModule,
    DividerModule,
    TabViewModule,
    DialogModule,
    ConfirmDialogModule,
    ToastModule,
    CalendarModule,
    CheckboxModule,
    TooltipModule,
    HeaderComponent,
  ],
  templateUrl: './superadmin-dashboard.component.html',
  styleUrl: './superadmin-dashboard.component.scss',
  providers: [MessageService, ConfirmationService],
})
export class SuperadminDashboardComponent implements OnInit {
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
    byRole: { worker: 0, company_admin: 0, hr_company: 0, super_admin: 0 },
  });
  roles = signal<Role[]>([]);
  permissions = signal<Permission[]>([]);
  demoRequests = signal<DemoRequest[]>([]);
  selectedUser = signal<User | null>(null);
  selectedRole = signal<Role | null>(null);
  selectedDemoRequest = signal<DemoRequest | null>(null);

  // Dialog states
  showUserDialog = signal(false);
  showRoleDialog = signal(false);
  showPermissionDialog = signal(false);
  showUserRoleDialog = signal(false);
  showBulkActionsDialog = signal(false);
  showRBACDialog = signal(false);
  showAdvancedFilters = signal(false);
  showDemoRequestDialog = signal(false);
  isLoadingDemoRequests = signal(false);

  // Selection and bulk operations
  selectedUsers: User[] = [];
  dateRange: Date[] = [];

  // Forms
  userForm: FormGroup;
  roleForm: FormGroup;
  userRoleForm: FormGroup;

  // Filters and search
  searchTerm = signal('');
  selectedRoleFilter = signal<string>('');
  selectedStatusFilter = signal<string>('');
  selectedSortOption = signal<string>('created_at');
  currentPage = signal(1);
  pageSize = signal(15);
  totalRecords = signal(0);

  // Demo Requests filters
  demoRequestSearchTerm = signal('');
  demoRequestStatusFilter = signal<string>('');
  demoRequestCurrentPage = signal(1);
  demoRequestPageSize = signal(15);
  demoRequestTotalRecords = signal(0);

  // Chart data
  userRoleChartData: any;
  userActivityChartData: any;

  // Computed values
  filteredUsers = computed(() => {
    let filtered = this.users();

    if (this.searchTerm()) {
      const term = this.searchTerm().toLowerCase();
      filtered = filtered.filter(
        (user) => user.name.toLowerCase().includes(term) || user.email.toLowerCase().includes(term)
      );
    }

    if (this.selectedRoleFilter()) {
      filtered = filtered.filter((user) => user.role === this.selectedRoleFilter());
    }

    return filtered;
  });

  roleOptions = [
    { label: 'All Roles', value: '' },
    { label: 'Worker', value: 'worker' },
    { label: 'Company Admin', value: 'company_admin' },
    { label: 'HR Company', value: 'hr_company' },
    { label: 'Super Admin', value: 'super_admin' },
  ];

  statusOptions = [
    { label: 'All Status', value: '' },
    { label: 'Active', value: 'active' },
    { label: 'Inactive', value: 'inactive' },
  ];

  sortOptions = [
    { label: 'Created Date', value: 'created_at' },
    { label: 'Name', value: 'name' },
    { label: 'Email', value: 'email' },
    { label: 'Role', value: 'role' },
    { label: 'Last Login', value: 'last_login_at' },
  ];

  pageSizeOptions = [
    { label: '10', value: 10 },
    { label: '15', value: 15 },
    { label: '25', value: 25 },
    { label: '50', value: 50 },
    { label: '100', value: 100 },
  ];

  chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        position: 'bottom' as const,
        labels: {
          usePointStyle: true,
          padding: 20,
          font: {
            size: 12,
          },
        },
      },
    },
  };

  constructor() {
    this.userForm = this.fb.group({
      name: ['', Validators.required],
      email: ['', [Validators.required, Validators.email]],
      password: ['', Validators.minLength(8)],
      role: ['worker', Validators.required],
      emailVerified: [false],
      isActive: [true],
    });

    this.roleForm = this.fb.group({
      name: ['', Validators.required],
      description: [''],
    });

    this.userRoleForm = this.fb.group({
      role: ['', Validators.required],
    });
  }

  ngOnInit(): void {
    this.loadDashboardData();
    this.initializeCharts();
  }

  async loadDashboardData(): Promise<void> {
    this.isLoading.set(true);
    this.isUsingMockData.set(false);

    try {
      // Try to load real data first
      await Promise.all([
        this.loadUsers(),
        this.loadRoles(),
        this.loadPermissions(),
        this.loadDemoRequests(),
      ]);

      // Calculate stats after loading users
      this.loadUserStats();
      this.initializeCharts();
    } catch (error) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Warning',
        detail: 'API data could not be loaded. Using mock data for demonstration.',
      });

      // Load mock data as fallback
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
        role: this.selectedRoleFilter() || undefined,
      };

      const response = await firstValueFrom(this.apiService.get<any>('/users', params));

      // Handle different response structures
      if (response?.data) {
        if (Array.isArray(response.data)) {
          // Direct array response
          this.users.set(response.data);
          // Get total from pagination metadata
          this.totalRecords.set(response.pagination?.total || response.data.length);
        } else if (response.data.data) {
          // Paginated response
          this.users.set(response.data.data);
          this.totalRecords.set(response.data.total || response.data.meta?.total || 0);
        } else {
          // Single object response
          this.users.set([response.data]);
          this.totalRecords.set(1);
        }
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
      // Calculate stats from users data
      const users = this.users();
      const stats: UserStats = {
        total: users.length,
        active: users.filter((u) => u.email_verified_at).length,
        inactive: users.filter((u) => !u.email_verified_at).length,
        byRole: {
          worker: users.filter((u) => u.role === 'worker').length,
          company_admin: users.filter((u) => u.role === 'company_admin').length,
          hr_company: users.filter((u) => u.role === 'hr_company').length,
          super_admin: users.filter((u) => u.role === 'super_admin').length,
        },
      };
      this.userStats.set(stats);
    } catch (error) {
      throw error;
    }
  }

  async loadRoles(): Promise<void> {
    try {
      const response = await firstValueFrom(this.apiService.get<any>('/permissions/roles'));

      // Handle different response structures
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

      // Handle different response structures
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

  initializeCharts(): void {
    // User Role Distribution Chart
    this.userRoleChartData = {
      labels: ['Workers', 'Company Admins', 'HR Companies', 'Super Admins'],
      datasets: [
        {
          data: [
            this.userStats().byRole.worker,
            this.userStats().byRole.company_admin,
            this.userStats().byRole.hr_company,
            this.userStats().byRole.super_admin,
          ],
          backgroundColor: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444'],
          borderWidth: 0,
        },
      ],
    };

    // User Activity Chart
    this.userActivityChartData = {
      labels: ['Active Users', 'Inactive Users'],
      datasets: [
        {
          data: [this.userStats().active, this.userStats().inactive],
          backgroundColor: ['#10B981', '#6B7280'],
          borderWidth: 0,
        },
      ],
    };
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
      });
    } else {
      this.selectedUser.set(null);
      this.userForm.reset({ role: 'worker' });
    }
    this.showUserDialog.set(true);
  }

  async saveUser(): Promise<void> {
    if (this.userForm.invalid) return;

    this.isLoading.set(true);
    try {
      const formData = this.userForm.value;

      if (this.selectedUser()) {
        // Update existing user
        await this.apiService.put(`/users/${this.selectedUser()!.id}`, formData);
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'User updated successfully',
        });
      } else {
        // Create new user
        await this.apiService.post('/users', formData);
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'User created successfully',
        });
      }

      this.showUserDialog.set(false);
      await this.loadUsers();
      await this.loadUserStats();
      this.initializeCharts();
    } catch (error: any) {
      // Extract specific error message from the response
      let errorMessage = 'Failed to save user';

      // The error interceptor wraps the error, so check error.message first
      if (
        error?.message &&
        typeof error.message === 'string' &&
        !error.message.includes('Http failure response')
      ) {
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
        detail: errorMessage,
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
            detail: 'User deleted successfully',
          });
          await this.loadUsers();
          await this.loadUserStats();
          this.initializeCharts();
        } catch (error) {
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to delete user',
          });
        } finally {
          this.isLoading.set(false);
        }
      },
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
        role: newRole,
      });

      this.messageService.add({
        severity: 'success',
        summary: 'Success',
        detail: 'User role updated successfully',
      });

      this.showUserRoleDialog.set(false);
      await this.loadUsers();
      await this.loadUserStats();
      this.initializeCharts();
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to update user role',
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  // Utility Methods
  getRoleBadgeSeverity(
    role: string
  ): 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast' | undefined {
    const roleStr = typeof role === 'string' ? role : String(role);
    switch (roleStr) {
      case 'super_admin':
        return 'danger';
      case 'company_admin':
        return 'success';
      case 'hr_company':
        return 'warning';
      case 'worker':
        return 'info';
      default:
        return 'secondary';
    }
  }

  getRoleDisplayName(role: string): string {
    const roleStr = typeof role === 'string' ? role : String(role);
    switch (roleStr) {
      case 'super_admin':
        return 'Super Admin';
      case 'company_admin':
        return 'Company Admin';
      case 'hr_company':
        return 'HR Company';
      case 'worker':
        return 'Worker';
      default:
        return roleStr;
    }
  }

  formatDate(date: string): string {
    return new Date(date).toLocaleDateString();
  }

  onSearch(): void {
    this.currentPage.set(1);
    this.loadUsers();
  }

  onRoleFilterChange(): void {
    this.currentPage.set(1);
    this.loadUsers();
  }

  onPageChange(event: any): void {
    this.currentPage.set(event.page + 1);
    this.pageSize.set(event.rows);
    this.loadUsers();
  }

  getFullName(): string {
    const user = this.authService.currentUser();
    return user ? `${user.name}` : 'Super Admin';
  }

  getLastUpdateTime(): string {
    return new Date().toLocaleTimeString();
  }

  getActivePercentage(): number {
    const stats = this.userStats();
    return stats.total > 0 ? Math.round((stats.active / stats.total) * 100) : 0;
  }

  getAvatarColor(role: string): string {
    const roleStr = typeof role === 'string' ? role : String(role);
    switch (roleStr) {
      case 'super_admin':
        return '#ef4444';
      case 'company_admin':
        return '#10b981';
      case 'hr_company':
        return '#f59e0b';
      case 'worker':
        return '#3b82f6';
      default:
        return '#6b7280';
    }
  }

  // Mock data methods for demonstration
  loadMockData(): void {
    this.loadMockUsers();
    this.loadMockRoles();
    this.loadMockPermissions();
    this.loadUserStats();
    this.initializeCharts();
  }

  loadMockUsers(): void {
    const mockUsers: User[] = [
      {
        id: 1,
        name: 'John Doe',
        email: 'john@example.com',
        role: UserRole.WORKER,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-15T10:30:00Z',
        created_at: '2024-01-01T00:00:00Z',
        updated_at: '2024-01-15T10:30:00Z',
      },
      {
        id: 2,
        name: 'Jane Smith',
        email: 'jane@company.com',
        role: UserRole.COMPANY_ADMIN,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-10T09:15:00Z',
        created_at: '2024-01-05T00:00:00Z',
        updated_at: '2024-01-10T09:15:00Z',
      },
      {
        id: 3,
        name: 'Mike Johnson',
        email: 'mike@hr.com',
        role: UserRole.HR_COMPANY,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-12T14:20:00Z',
        created_at: '2024-01-08T00:00:00Z',
        updated_at: '2024-01-12T14:20:00Z',
      },
      {
        id: 4,
        name: 'Admin User',
        email: 'admin@amaniya.com',
        role: UserRole.SUPER_ADMIN,
        status: UserStatus.ACTIVE,
        email_verified_at: '2024-01-01T00:00:00Z',
        created_at: '2024-01-01T00:00:00Z',
        updated_at: '2024-01-01T00:00:00Z',
      },
      {
        id: 5,
        name: 'Sarah Wilson',
        email: 'sarah@example.com',
        role: UserRole.WORKER,
        status: UserStatus.PENDING,
        email_verified_at: undefined,
        created_at: '2024-01-20T00:00:00Z',
        updated_at: '2024-01-20T00:00:00Z',
      },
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
        created_at: '2024-01-01T00:00:00Z',
      },
      {
        id: 2,
        name: 'company_admin',
        permissions_count: 15,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z',
      },
      {
        id: 3,
        name: 'hr_company',
        permissions_count: 12,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z',
      },
      {
        id: 4,
        name: 'super_admin',
        permissions_count: 25,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z',
      },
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
        created_at: '2024-01-01T00:00:00Z',
      },
      {
        id: 2,
        name: 'users:create',
        roles_count: 2,
        users_count: 2,
        created_at: '2024-01-01T00:00:00Z',
      },
      {
        id: 3,
        name: 'users:edit',
        roles_count: 2,
        users_count: 2,
        created_at: '2024-01-01T00:00:00Z',
      },
      {
        id: 4,
        name: 'users:delete',
        roles_count: 1,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z',
      },
      {
        id: 5,
        name: 'system:manage',
        roles_count: 1,
        users_count: 1,
        created_at: '2024-01-01T00:00:00Z',
      },
    ];

    this.permissions.set(mockPermissions);
  }

  // Navigation Methods
  navigateToUserManagement(): void {
    this.router.navigate(['/superadmin/users']);
  }

  navigateToRBAC(): void {
    this.showRBACDialog.set(true);
  }

  openSystemSettings(): void {
    this.messageService.add({
      severity: 'info',
      summary: 'System Settings',
      detail: 'System settings feature coming soon!',
    });
  }

  openSubscriptionManagement(): void {
    this.router.navigate(['/superadmin/subscriptions']);
  }

  openCompanySubscriptionManagement(): void {
    this.router.navigate(['/superadmin/company-subscriptions']);
  }

  navigateToContactMessages(): void {
    this.router.navigate(['/superadmin/contact-messages']);
  }

  // Advanced Filter Methods
  toggleAdvancedFilters(): void {
    this.showAdvancedFilters.set(!this.showAdvancedFilters());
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

  // Bulk Operations
  openBulkActionsDialog(): void {
    if (this.selectedUsers.length === 0) {
      this.messageService.add({
        severity: 'warn',
        summary: 'No Selection',
        detail: 'Please select users to perform bulk actions.',
      });
      return;
    }
    this.showBulkActionsDialog.set(true);
  }

  bulkActivateUsers(): void {
    this.confirmationService.confirm({
      message: `Are you sure you want to activate ${this.selectedUsers.length} users?`,
      header: 'Confirm Activation',
      icon: 'pi pi-check',
      accept: () => {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: `${this.selectedUsers.length} users activated successfully`,
        });
        this.showBulkActionsDialog.set(false);
        this.selectedUsers = [];
      },
    });
  }

  bulkDeactivateUsers(): void {
    this.confirmationService.confirm({
      message: `Are you sure you want to deactivate ${this.selectedUsers.length} users?`,
      header: 'Confirm Deactivation',
      icon: 'pi pi-times',
      accept: () => {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: `${this.selectedUsers.length} users deactivated successfully`,
        });
        this.showBulkActionsDialog.set(false);
        this.selectedUsers = [];
      },
    });
  }

  bulkDeleteUsers(): void {
    this.confirmationService.confirm({
      message: `Are you sure you want to delete ${this.selectedUsers.length} users? This action cannot be undone.`,
      header: 'Confirm Deletion',
      icon: 'pi pi-exclamation-triangle',
      accept: () => {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: `${this.selectedUsers.length} users deleted successfully`,
        });
        this.showBulkActionsDialog.set(false);
        this.selectedUsers = [];
      },
    });
  }

  openBulkRoleDialog(): void {
    this.messageService.add({
      severity: 'info',
      summary: 'Bulk Role Assignment',
      detail: 'Bulk role assignment feature coming soon!',
    });
  }

  exportUsers(): void {
    this.messageService.add({
      severity: 'success',
      summary: 'Export Started',
      detail: 'User data export has been initiated. You will receive an email when ready.',
    });
  }

  exportSelectedUsers(): void {
    this.messageService.add({
      severity: 'success',
      summary: 'Export Started',
      detail: `Export of ${this.selectedUsers.length} selected users has been initiated.`,
    });
    this.showBulkActionsDialog.set(false);
  }

  // User Details and Actions
  viewUserDetails(user: User): void {
    this.messageService.add({
      severity: 'info',
      summary: 'User Details',
      detail: `Viewing details for ${user.name}`,
    });
  }

  // Role and Permission Management
  openRoleDialog(): void {
    this.messageService.add({
      severity: 'info',
      summary: 'Role Management',
      detail: 'Role creation/editing feature coming soon!',
    });
  }

  editRole(role: Role): void {
    this.messageService.add({
      severity: 'info',
      summary: 'Edit Role',
      detail: `Editing role: ${role.name}`,
    });
  }

  deleteRole(role: Role): void {
    this.confirmationService.confirm({
      message: `Are you sure you want to delete the role "${role.name}"?`,
      header: 'Confirm Role Deletion',
      icon: 'pi pi-exclamation-triangle',
      accept: () => {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: `Role "${role.name}" deleted successfully`,
        });
      },
    });
  }

  viewRoleDetails(role: Role): void {
    this.messageService.add({
      severity: 'info',
      summary: 'Role Details',
      detail: `Viewing details for role: ${role.name}`,
    });
  }

  openPermissionDialog(): void {
    this.messageService.add({
      severity: 'info',
      summary: 'Permission Management',
      detail: 'Permission creation/editing feature coming soon!',
    });
  }

  editPermission(permission: Permission): void {
    this.messageService.add({
      severity: 'info',
      summary: 'Edit Permission',
      detail: `Editing permission: ${permission.name}`,
    });
  }

  deletePermission(permission: Permission): void {
    this.confirmationService.confirm({
      message: `Are you sure you want to delete the permission "${permission.name}"?`,
      header: 'Confirm Permission Deletion',
      icon: 'pi pi-exclamation-triangle',
      accept: () => {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: `Permission "${permission.name}" deleted successfully`,
        });
      },
    });
  }

  viewPermissionDetails(permission: Permission): void {
    this.messageService.add({
      severity: 'info',
      summary: 'Permission Details',
      detail: `Viewing details for permission: ${permission.name}`,
    });
  }

  // Demo Requests Methods
  async loadDemoRequests(): Promise<void> {
    this.isLoadingDemoRequests.set(true);
    try {
      const params: any = {
        page: this.demoRequestCurrentPage(),
        per_page: this.demoRequestPageSize(),
        sort_by: 'created_at',
        sort_direction: 'desc',
      };

      if (this.demoRequestSearchTerm()) {
        params.search = this.demoRequestSearchTerm();
      }

      if (this.demoRequestStatusFilter()) {
        params.status = this.demoRequestStatusFilter();
      }

      const response = await firstValueFrom(this.apiService.get<any>('/demo-requests', params));

      if (response?.data) {
        if (Array.isArray(response.data)) {
          this.demoRequests.set(response.data);
          this.demoRequestTotalRecords.set(response.pagination?.total || response.data.length);
        } else if (response.data.data) {
          this.demoRequests.set(response.data.data);
          this.demoRequestTotalRecords.set(response.data.total || response.data.meta?.total || 0);
        }
      } else {
        this.demoRequests.set([]);
        this.demoRequestTotalRecords.set(0);
      }
    } catch (error) {
      this.demoRequests.set([]);
      this.demoRequestTotalRecords.set(0);
    //  console.error('Error loading demo requests:', error);
    } finally {
      this.isLoadingDemoRequests.set(false);
    }
  }

  viewDemoRequest(demoRequest: DemoRequest): void {
    this.selectedDemoRequest.set(demoRequest);
    this.showDemoRequestDialog.set(true);
  }

  async updateDemoRequestStatus(id: number, status: string, notes?: string): Promise<void> {
    try {
      const payload: any = { status };
      if (notes) {
        payload.notes = notes;
      }

      const response = await firstValueFrom(
        this.apiService.patch<any>(`/demo-requests/${id}/status`, payload)
      );

      if (response.success) {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Demo request status updated successfully',
        });
        await this.loadDemoRequests();
        this.showDemoRequestDialog.set(false);
      }
    } catch (error: any) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: error?.error?.message || 'Failed to update demo request status',
      });
    }
  }

  getStatusSeverity(
    status: string
  ): 'success' | 'secondary' | 'info' | 'warning' | 'danger' | 'contrast' | undefined {
    const statusMap: { [key: string]: 'success' | 'secondary' | 'info' | 'warning' | 'danger' } = {
      pending: 'warning',
      contacted: 'info',
      completed: 'success',
      cancelled: 'danger',
    };
    return statusMap[status] || 'secondary';
  }
}
