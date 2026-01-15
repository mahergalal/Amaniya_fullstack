import { Component, OnInit, inject, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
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
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { InputNumberModule } from 'primeng/inputnumber';
import { DropdownModule } from 'primeng/dropdown';
import { DialogModule } from 'primeng/dialog';
import { ConfirmDialogModule } from 'primeng/confirmdialog';
import { ToastModule } from 'primeng/toast';
import { CheckboxModule } from 'primeng/checkbox';
import { InputSwitchModule } from 'primeng/inputswitch';
import { TabViewModule } from 'primeng/tabview';
import { TooltipModule } from 'primeng/tooltip';
import { MessageService, ConfirmationService } from 'primeng/api';
import { SubscriptionService } from '../../../core/services/subscription.service';
import { UserService } from '../../../core/services/user.service';
import { AuthService } from '../../../core/services/auth.service';
import { SystemSettingsService } from '../../../core/services/system-settings.service';
import {
  SubscriptionPlan,
  UserSubscription,
  SubscriptionStats,
  UserSubscriptionStats,
  CreateSubscriptionPlanRequest,
  UpdateSubscriptionPlanRequest,
  SubscriptionRequest,
  SubscriptionRequestStats,
} from '../../../core/models/subscription.model';
import { User } from '../../../core/models/user.model';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

@Component({
  selector: 'app-subscription-management',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    TableModule,
    TagModule,
    InputTextModule,
    InputTextareaModule,
    InputNumberModule,
    DropdownModule,
    DialogModule,
    ConfirmDialogModule,
    ToastModule,
    CheckboxModule,
    InputSwitchModule,
    TabViewModule,
    TooltipModule,
    HeaderComponent,
    FooterComponent,
  ],
  templateUrl: './subscription-management.component.html',
  styleUrl: './subscription-management.component.scss',
  providers: [MessageService, ConfirmationService],
})
export class SubscriptionManagementComponent implements OnInit {
  private subscriptionService = inject(SubscriptionService);
  private userService = inject(UserService);
  private authService = inject(AuthService);
  private systemSettingsService = inject(SystemSettingsService);
  private fb = inject(FormBuilder);
  private messageService = inject(MessageService);
  private confirmationService = inject(ConfirmationService);

  // Signals
  isLoading = signal(false);
  plans = signal<SubscriptionPlan[]>([]);
  userSubscriptions = signal<UserSubscription[]>([]);
  subscriptionRequests = signal<SubscriptionRequest[]>([]);
  users = signal<User[]>([]);
  planStats = signal<SubscriptionStats>({ total: 0, active: 0, inactive: 0 });
  userSubscriptionStats = signal<UserSubscriptionStats>({
    total: 0,
    active: 0,
    expired: 0,
    cancelled: 0,
  });
  subscriptionRequestStats = signal<SubscriptionRequestStats>({
    total: 0,
    pending: 0,
    approved: 0,
    rejected: 0,
  });
  selectedPlan = signal<SubscriptionPlan | null>(null);
  selectedUserSubscription = signal<UserSubscription | null>(null);
  selectedSubscriptionRequest = signal<SubscriptionRequest | null>(null);

  // Dialog states
  showPlanDialog = signal(false);
  showUserSubscriptionDialog = signal(false);
  showPlanStatsDialog = signal(false);
  showUserSubscriptionStatsDialog = signal(false);
  showRejectDialog = signal(false);
  rejectReason = signal('');

  // Forms
  planForm: FormGroup;
  userSubscriptionForm: FormGroup;

  // Worker subscription payment mode
  workerSubscriptionAsRequest = signal(true);
  isUpdatingWorkerSubscriptionPaymentMode = signal(false);

  // Computed values
  activePlans = computed(() => this.plans().filter((plan) => plan.is_active));
  inactivePlans = computed(() => this.plans().filter((plan) => !plan.is_active));
  activeUserSubscriptions = computed(() => this.userSubscriptions().filter((sub) => sub.is_active));
  expiredUserSubscriptions = computed(() =>
    this.userSubscriptions().filter((sub) => sub.is_expired)
  );

  // Plan options for dropdown
  planOptions = computed(() =>
    this.plans().map((plan) => ({
      label: plan.name,
      value: plan.id,
    }))
  );

  // User options for dropdown
  userOptions = computed(() =>
    this.users().map((user) => ({
      label: `${user.name} (${user.email})`,
      value: user.id,
    }))
  );

  constructor() {
    this.planForm = this.fb.group({
      name: ['', Validators.required],
      slug: ['', Validators.required],
      description: [''],
      price: [0, [Validators.required, Validators.min(0)]],
      duration_months: [1, [Validators.required, Validators.min(1)]],
      priority_order: [0, Validators.min(0)],
      is_active: [true],
      features: [[]],
    });

    this.userSubscriptionForm = this.fb.group({
      user_id: ['', Validators.required],
      subscription_plan_id: ['', Validators.required],
      starts_at: [''],
      expires_at: [''],
      status: ['active'],
      amount_paid: [0],
      payment_method: [''],
      transaction_id: [''],
    });
  }

  ngOnInit(): void {
    this.loadData();
  }

  async loadData(): Promise<void> {
    this.isLoading.set(true);
    try {
      await Promise.all([
        this.loadPlans(),
        this.loadUserSubscriptions(),
        this.loadSubscriptionRequests(),
        this.loadUsers(),
        this.loadPlanStats(),
        this.loadUserSubscriptionStats(),
        this.loadSubscriptionRequestStats(),
        this.loadWorkerSubscriptionPaymentMode(),
      ]);
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to load subscription data',
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  async loadPlans(): Promise<void> {
    try {
      // Fetch plans with pagination to get all plans
      let allPlans: SubscriptionPlan[] = [];
      let page = 1;
      let hasMore = true;
      const limit = 100; // Backend max is 100 per page

      while (hasMore) {
        const response = await firstValueFrom(this.subscriptionService.getAllPlans(page, limit));
        if (response.success && response.data) {
          const plans = response.data;
          allPlans = [...allPlans, ...plans];

          // Check if there are more pages
          const total = response.pagination?.total || 0;
          hasMore = allPlans.length < total;

          if (hasMore) {
            page++;
          }
        } else {
          hasMore = false;
        }
      }

      this.plans.set(allPlans);
    } catch (error) {
      throw error;
    }
  }

  async loadUserSubscriptions(): Promise<void> {
    try {
      // Fetch subscriptions with pagination to get all subscriptions
      let allSubscriptions: UserSubscription[] = [];
      let page = 1;
      let hasMore = true;
      const limit = 100; // Backend max is 100 per page

      while (hasMore) {
        const response = await firstValueFrom(
          this.subscriptionService.getAllUserSubscriptions(page, limit)
        );
        if (response.success && response.data) {
          const subscriptions = response.data;
          allSubscriptions = [...allSubscriptions, ...subscriptions];

          // Check if there are more pages
          const total = response.pagination?.total || 0;
          hasMore = allSubscriptions.length < total;

          if (hasMore) {
            page++;
          }
        } else {
          hasMore = false;
        }
      }

      this.userSubscriptions.set(allSubscriptions);
    } catch (error) {
      throw error;
    }
  }

  async loadUsers(): Promise<void> {
    try {
      // Fetch users with pagination to get all users
      let allUsers: User[] = [];
      let page = 1;
      let hasMore = true;
      const limit = 100; // Backend max is 100 per page
      let maxPages = 10; // Safety limit to prevent infinite loops

      while (hasMore && page <= maxPages) {
        const response = await firstValueFrom(this.userService.getUsers({ page, limit }));
        if (response?.data) {
          const users = response.data;
          allUsers = [...allUsers, ...users];

          // Check if there are more pages
          const total = response.pagination?.total || 0;
          hasMore = allUsers.length < total && total > 0;

          // If no pagination total, assume single page unless we got less than limit
          if (total === 0 && users.length < limit) {
            hasMore = false;
          }

          if (hasMore) {
            page++;
          }
        } else {
          hasMore = false;
        }
      }

      this.users.set(allUsers);
    } catch (error) {
      throw error;
    }
  }

  async loadPlanStats(): Promise<void> {
    try {
      const response = await firstValueFrom(this.subscriptionService.getPlanStats());
      if (response.success && response.data) {
        this.planStats.set(response.data);
      }
    } catch (error) {
      throw error;
    }
  }

  async loadUserSubscriptionStats(): Promise<void> {
    try {
      const response = await firstValueFrom(this.subscriptionService.getUserSubscriptionStats());
      if (response.success && response.data) {
        this.userSubscriptionStats.set(response.data);
      }
    } catch (error) {
      throw error;
    }
  }

  async loadSubscriptionRequests(): Promise<void> {
    try {
      const response = await firstValueFrom(
        this.subscriptionService.getAllSubscriptionRequests(1, 100)
      );
      if (response.success && response.data) {
        this.subscriptionRequests.set(response.data);
      }
    } catch (error) {
      //console.error('Error loading subscription requests:', error);
    }
  }

  async loadSubscriptionRequestStats(): Promise<void> {
    try {
      const response = await firstValueFrom(this.subscriptionService.getSubscriptionRequestStats());
      if (response.success && response.data) {
        this.subscriptionRequestStats.set(response.data);
      }
    } catch (error) {
      //console.error('Error loading subscription request stats:', error);
    }
  }

  async approveRequest(request: SubscriptionRequest): Promise<void> {
    this.confirmationService.confirm({
      message: `Are you sure you want to approve the subscription request from ${
        request.user?.name || request.user?.email
      }?`,
      header: 'Confirm Approval',
      icon: 'pi pi-check-circle',
      accept: async () => {
        this.isLoading.set(true);
        try {
          await firstValueFrom(this.subscriptionService.approveSubscriptionRequest(request.id));
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Subscription request approved successfully',
          });
          await this.loadSubscriptionRequests();
          await this.loadSubscriptionRequestStats();
          await this.loadUserSubscriptions();
        } catch (error: any) {
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: error.error?.message || 'Failed to approve subscription request',
          });
        } finally {
          this.isLoading.set(false);
        }
      },
    });
  }

  openRejectDialog(request: SubscriptionRequest): void {
    this.selectedSubscriptionRequest.set(request);
    this.rejectReason.set('');
    this.showRejectDialog.set(true);
  }

  async rejectRequest(): Promise<void> {
    const request = this.selectedSubscriptionRequest();
    if (!request) return;

    this.isLoading.set(true);
    try {
      await firstValueFrom(
        this.subscriptionService.rejectSubscriptionRequest(
          request.id,
          this.rejectReason() || undefined
        )
      );
      this.messageService.add({
        severity: 'success',
        summary: 'Success',
        detail: 'Subscription request rejected successfully',
      });
      this.showRejectDialog.set(false);
      this.selectedSubscriptionRequest.set(null);
      this.rejectReason.set('');
      await this.loadSubscriptionRequests();
      await this.loadSubscriptionRequestStats();
    } catch (error: any) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: error.error?.message || 'Failed to reject subscription request',
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  getRequestStatusSeverity(
    status: string
  ): 'success' | 'warning' | 'info' | 'danger' | 'secondary' | 'contrast' {
    switch (status) {
      case 'approved':
        return 'success';
      case 'rejected':
        return 'danger';
      case 'pending':
        return 'warning';
      default:
        return 'info';
    }
  }

  // Plan Management Methods
  openPlanDialog(plan?: SubscriptionPlan): void {
    if (plan) {
      this.selectedPlan.set(plan);
      this.planForm.patchValue({
        name: plan.name,
        slug: plan.slug,
        description: plan.description,
        price: plan.price,
        duration_months: plan.duration_months,
        priority_order: plan.priority_order,
        is_active: plan.is_active,
        features: plan.features,
      });
    } else {
      this.selectedPlan.set(null);
      this.planForm.reset({
        is_active: true,
        priority_order: 0,
        features: [],
      });
    }
    this.showPlanDialog.set(true);
  }

  async savePlan(): Promise<void> {
    if (this.planForm.invalid) return;

    this.isLoading.set(true);
    try {
      const formData = this.planForm.value;

      // Ensure proper data types for API
      const processedData = {
        ...formData,
        price: Number(formData.price),
        duration_months: Number(formData.duration_months),
        priority_order: Number(formData.priority_order),
      };

      if (this.selectedPlan()) {
        // Update existing plan
        await firstValueFrom(
          this.subscriptionService.updatePlan(this.selectedPlan()!.id, processedData)
        );
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Subscription plan updated successfully',
        });
      } else {
        // Create new plan
        await firstValueFrom(this.subscriptionService.createPlan(processedData));
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Subscription plan created successfully',
        });
      }

      this.showPlanDialog.set(false);
      await this.loadPlans();
      await this.loadPlanStats();
    } catch (error) {
      // console.error('Plan creation error:', error);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to save subscription plan',
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  async deletePlan(plan: SubscriptionPlan): Promise<void> {
    this.confirmationService.confirm({
      message: `Are you sure you want to delete the "${plan.name}" plan?`,
      header: 'Confirm Delete',
      icon: 'pi pi-exclamation-triangle',
      accept: async () => {
        this.isLoading.set(true);
        try {
          await firstValueFrom(this.subscriptionService.deletePlan(plan.id));
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Subscription plan deleted successfully',
          });
          await this.loadPlans();
          await this.loadPlanStats();
        } catch (error) {
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to delete subscription plan',
          });
        } finally {
          this.isLoading.set(false);
        }
      },
    });
  }

  async togglePlanStatus(plan: SubscriptionPlan): Promise<void> {
    this.isLoading.set(true);
    try {
      await firstValueFrom(this.subscriptionService.togglePlanStatus(plan.id));
      this.messageService.add({
        severity: 'success',
        summary: 'Success',
        detail: `Plan ${plan.is_active ? 'deactivated' : 'activated'} successfully`,
      });
      await this.loadPlans();
      await this.loadPlanStats();
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to toggle plan status',
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  // User Subscription Management Methods
  openUserSubscriptionDialog(subscription?: UserSubscription): void {
    if (subscription) {
      this.selectedUserSubscription.set(subscription);
      this.userSubscriptionForm.patchValue({
        user_id: subscription.user_id,
        subscription_plan_id: subscription.subscription_plan_id,
        starts_at: subscription.starts_at,
        expires_at: subscription.expires_at,
        status: subscription.status,
        amount_paid: subscription.amount_paid,
        payment_method: subscription.payment_method,
        transaction_id: subscription.transaction_id,
      });
    } else {
      this.selectedUserSubscription.set(null);
      this.userSubscriptionForm.reset({
        status: 'active',
      });
    }
    this.showUserSubscriptionDialog.set(true);
  }

  async saveUserSubscription(): Promise<void> {
    if (this.userSubscriptionForm.invalid) return;

    this.isLoading.set(true);
    try {
      const formData = this.userSubscriptionForm.value;

      // Ensure proper data types for API
      const processedData = {
        user_id: Number(formData.user_id),
        subscription_plan_id: Number(formData.subscription_plan_id),
        amount_paid: formData.amount_paid ? Number(formData.amount_paid) : 0,
        status: formData.status,
        payment_method: formData.payment_method,
        transaction_id: formData.transaction_id,
        // Remove starts_at and expires_at - let backend calculate based on plan duration
      };

      if (this.selectedUserSubscription()) {
        // Update existing subscription - use the same processed data without dates
        await firstValueFrom(
          this.subscriptionService.updateUserSubscription(
            this.selectedUserSubscription()!.id,
            processedData
          )
        );
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'User subscription updated successfully',
        });
      } else {
        // Create new subscription
        await firstValueFrom(this.subscriptionService.createUserSubscription(processedData));
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'User subscription created successfully',
        });
      }

      this.showUserSubscriptionDialog.set(false);
      await this.loadUserSubscriptions();
      await this.loadUserSubscriptionStats();
    } catch (error) {
      //console.error('Subscription creation error:', error);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to save user subscription',
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  async cancelUserSubscription(subscription: UserSubscription): Promise<void> {
    this.confirmationService.confirm({
      message: `Are you sure you want to cancel this subscription?`,
      header: 'Confirm Cancellation',
      icon: 'pi pi-exclamation-triangle',
      accept: async () => {
        this.isLoading.set(true);
        try {
          await firstValueFrom(this.subscriptionService.cancelUserSubscription(subscription.id));
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'User subscription cancelled successfully',
          });
          await this.loadUserSubscriptions();
          await this.loadUserSubscriptionStats();
        } catch (error) {
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to cancel user subscription',
          });
        } finally {
          this.isLoading.set(false);
        }
      },
    });
  }

  // Utility Methods
  getStatusSeverity(
    status: string
  ): 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast' | undefined {
    switch (status) {
      case 'active':
        return 'success';
      case 'expired':
        return 'warning';
      case 'cancelled':
        return 'danger';
      default:
        return 'secondary';
    }
  }

  getStatusDisplayName(status: string): string {
    switch (status) {
      case 'active':
        return 'Active';
      case 'expired':
        return 'Expired';
      case 'cancelled':
        return 'Cancelled';
      default:
        return status;
    }
  }

  formatDate(date: string): string {
    return new Date(date).toLocaleDateString();
  }

  formatCurrency(amount: number): string {
    if (!amount) return 'AED 0.00';
    return 'AED ' + new Intl.NumberFormat('en-US', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(amount);
  }

  // Dialog Methods
  openPlanStatsDialog(): void {
    this.showPlanStatsDialog.set(true);
  }

  openUserSubscriptionStatsDialog(): void {
    this.showUserSubscriptionStatsDialog.set(true);
  }

  // Utility Methods
  getFullName(): string {
    const user = this.authService.currentUser();
    return user ? `${user.name}` : 'Super Admin';
  }

  getActivePlanPercentage(): number {
    const stats = this.planStats();
    return stats.total > 0 ? Math.round((stats.active / stats.total) * 100) : 0;
  }

  getActiveSubscriptionPercentage(): number {
    const stats = this.userSubscriptionStats();
    return stats.total > 0 ? Math.round((stats.active / stats.total) * 100) : 0;
  }

  // Worker Subscription Payment Mode Methods
  async loadWorkerSubscriptionPaymentMode(): Promise<void> {
    try {
      const setting = await this.systemSettingsService
        .getWorkerSubscriptionPaymentMode()
        .toPromise();
      this.workerSubscriptionAsRequest.set(setting?.value ?? true);
    } catch (error) {
      // Default to true (as request mode)
      this.workerSubscriptionAsRequest.set(true);
    }
  }

  async toggleWorkerSubscriptionPaymentMode(): Promise<void> {
    const currentValue = this.workerSubscriptionAsRequest();
    const newValue = !currentValue;
    this.isUpdatingWorkerSubscriptionPaymentMode.set(true);

    try {
      await this.systemSettingsService.updateWorkerSubscriptionPaymentMode(newValue).toPromise();
      this.workerSubscriptionAsRequest.set(newValue);
      this.messageService.add({
        severity: 'success',
        summary: 'Success',
        detail: newValue
          ? 'Worker subscriptions now work as request (require admin approval)'
          : 'Worker subscriptions now work with automatic payment',
      });
    } catch (error) {
      // Revert to previous value on error
      this.workerSubscriptionAsRequest.set(currentValue);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to update subscription payment mode setting. Please try again.',
      });
    } finally {
      this.isUpdatingWorkerSubscriptionPaymentMode.set(false);
    }
  }
}
